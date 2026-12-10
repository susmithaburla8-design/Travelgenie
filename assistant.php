<?php
/**
 * AI Assistant API Endpoint
 * Actions: send_prompt, clear_history, save_message, create_trip_from_plan
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../agents/orchestrator.php';

$user = require_login();
$userId = (int) $user['user_id'];
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

require_valid_csrf();
$payload = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$action = $payload['action'] ?? 'send_prompt';
$orchestrator = new TravelGenieOrchestrator();

if ($action === 'send_prompt') {
    if (!check_rate_limit('ai_chat_' . $userId, 25, 300)) {
        json_response(['ok' => false, 'error' => 'Rate limit reached. Please wait a minute before sending more requests.'], 429);
    }

    $prompt = sanitize_text($payload['prompt'] ?? '', 1200);
    $tripId = !empty($payload['trip_id']) ? (int) $payload['trip_id'] : null;

    if ($prompt === '') {
        json_response(['ok' => false, 'error' => 'Please enter a travel question or request.'], 400);
    }

    $result = $orchestrator->handleAssistantPrompt($pdo, $userId, $prompt, $tripId);

    // Save user prompt and assistant response in MySQL
    $ins = $pdo->prepare(
        'INSERT INTO ai_conversations (user_id, trip_id, sender, mode, message_text, structured_payload)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $ins->execute([$userId, $tripId, 'user', $result['mode'], $prompt, null]);
    $ins->execute([
        $userId,
        $tripId,
        'assistant',
        $result['mode'],
        $result['reply_text'],
        $result['structured'] ? json_encode($result['structured']) : null,
    ]);
    $assistantMsgId = (int) $pdo->lastInsertId();

    json_response([
        'ok' => true,
        'message_id' => $assistantMsgId,
        'mode' => $result['mode'],
        'mode_label' => $result['mode_label'],
        'reply_text' => $result['reply_text'],
        'structured' => $result['structured'],
    ]);
}

if ($action === 'clear_history') {
    $pdo->prepare('DELETE FROM ai_conversations WHERE user_id = ?')->execute([$userId]);
    json_response(['ok' => true, 'message' => 'Conversation history cleared.']);
}

if ($action === 'save_message') {
    $msgId = (int) ($payload['message_id'] ?? 0);
    $stmt = $pdo->prepare('UPDATE ai_conversations SET is_saved = 1 WHERE message_id = ? AND user_id = ?');
    $stmt->execute([$msgId, $userId]);
    json_response(['ok' => true, 'message' => 'Recommendation saved to your history.']);
}

if ($action === 'create_trip_from_plan') {
    $msgId = (int) ($payload['message_id'] ?? 0);
    $stmt = $pdo->prepare('SELECT structured_payload FROM ai_conversations WHERE message_id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$msgId, $userId]);
    $row = $stmt->fetch();
    $structured = $row ? json_decode((string) $row['structured_payload'], true) : null;
    if (!$structured || empty($structured['context'])) {
        json_response(['ok' => false, 'error' => 'No structured itinerary context found on that message.'], 400);
    }

    $ctx = $structured['context'];
    $created = $orchestrator->createSmartTrip($pdo, $userId, [
        'title' => $ctx['title'] ?? ($ctx['destination'] . ' Smart Trip'),
        'destination' => $ctx['destination'],
        'country' => $ctx['country'] ?: 'India',
        'start_date' => $ctx['start_date'],
        'end_date' => $ctx['end_date'],
        'adults_count' => $ctx['travellers_count'] ?? 2,
        'children_count' => 0,
        'interests' => $ctx['interests'] ?? ['Culture', 'Food'],
        'travel_style' => $ctx['travel_style'] ?? 'Standard',
        'travel_pace' => $ctx['travel_pace'] ?? 'Balanced',
        'budget_amount' => $ctx['budget_amount'] ?? 0,
        'budget_mode' => $ctx['budget_mode'] ?? 'total',
        'currency' => $ctx['currency'] ?? 'INR',
        'is_group_trip' => ($ctx['travellers_count'] ?? 1) > 1 ? 1 : 0,
    ]);
    log_activity($userId, 'trip_created_from_ai', 'trip', (int) $created['trip_id'], 'Saved AI assistant plan as a trip');
    json_response([
        'ok' => true,
        'trip_id' => $created['trip_id'],
        'redirect_url' => base_url('itinerary/view.php?trip_id=' . $created['trip_id']),
    ]);
}

json_response(['ok' => false, 'error' => 'Unsupported action.'], 400);
