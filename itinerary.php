<?php
/**
 * Itinerary API Endpoint
 * Supports: add_item, update_item, delete_item, move_item, add_day, regenerate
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
$action = $payload['action'] ?? '';
$tripId = (int) ($payload['trip_id'] ?? 0);

$trip = authorize_trip_access($tripId, $userId, true);
if (!$trip) {
    json_response(['ok' => false, 'error' => 'Unauthorised or trip not found. Organiser access required.'], 403);
}

if ($action === 'add_item') {
    $dayId = (int) ($payload['day_id'] ?? 0);
    $dChk = $pdo->prepare('SELECT day_id FROM itinerary_days WHERE day_id = ? AND trip_id = ? LIMIT 1');
    $dChk->execute([$dayId, $tripId]);
    if (!$dChk->fetch()) {
        json_response(['ok' => false, 'error' => 'Invalid itinerary day.'], 400);
    }

    $activity = sanitize_text($payload['activity_name'] ?? '', 180);
    $place = sanitize_text($payload['place'] ?? '', 180);
    $time = sanitize_text($payload['time'] ?? '10:00:00', 10);
    $endTime = sanitize_text($payload['end_time'] ?? '', 10);
    $duration = max(15, min(720, (int) ($payload['estimated_duration_mins'] ?? 90)));
    $category = sanitize_text($payload['category'] ?? 'Sightseeing', 60);
    $cost = max(0, (float) ($payload['estimated_cost'] ?? 0));
    $notes = sanitize_text($payload['notes'] ?? '', 500);

    if ($activity === '' || $place === '') {
        json_response(['ok' => false, 'error' => 'Activity name and place are required.'], 400);
    }

    $maxSortStmt = $pdo->prepare('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM itinerary_items WHERE day_id = ?');
    $maxSortStmt->execute([$dayId]);
    $nextSort = (int) $maxSortStmt->fetchColumn();

    $ins = $pdo->prepare(
        'INSERT INTO itinerary_items (day_id, activity_name, place, time, end_time, estimated_duration_mins, category, estimated_cost, notes, sort_order, is_estimated)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)'
    );
    $ins->execute([
        $dayId, $activity, $place, $time, $endTime !== '' ? $endTime : null,
        $duration, $category, $cost, $notes !== '' ? $notes : null, $nextSort
    ]);
    log_activity($userId, 'itinerary_item_added', 'trip', $tripId, 'Added "' . $activity . '" to itinerary');
    json_response(['ok' => true, 'item_id' => (int) $pdo->lastInsertId()]);
}

if ($action === 'update_item') {
    $itemId = (int) ($payload['item_id'] ?? 0);
    $chk = $pdo->prepare(
        'SELECT ii.item_id FROM itinerary_items ii
         INNER JOIN itinerary_days iday ON iday.day_id = ii.day_id
         WHERE ii.item_id = ? AND iday.trip_id = ? LIMIT 1'
    );
    $chk->execute([$itemId, $tripId]);
    if (!$chk->fetch()) {
        json_response(['ok' => false, 'error' => 'Itinerary item not found.'], 404);
    }

    $activity = sanitize_text($payload['activity_name'] ?? '', 180);
    $place = sanitize_text($payload['place'] ?? '', 180);
    $time = sanitize_text($payload['time'] ?? '10:00:00', 10);
    $endTime = sanitize_text($payload['end_time'] ?? '', 10);
    $duration = max(15, min(720, (int) ($payload['estimated_duration_mins'] ?? 90)));
    $category = sanitize_text($payload['category'] ?? 'Sightseeing', 60);
    $cost = max(0, (float) ($payload['estimated_cost'] ?? 0));
    $notes = sanitize_text($payload['notes'] ?? '', 500);

    if ($activity === '' || $place === '') {
        json_response(['ok' => false, 'error' => 'Activity name and place are required.'], 400);
    }

    $upd = $pdo->prepare(
        'UPDATE itinerary_items SET activity_name = ?, place = ?, time = ?, end_time = ?, estimated_duration_mins = ?, category = ?, estimated_cost = ?, notes = ? WHERE item_id = ?'
    );
    $upd->execute([$activity, $place, $time, $endTime !== '' ? $endTime : null, $duration, $category, $cost, $notes !== '' ? $notes : null, $itemId]);
    json_response(['ok' => true]);
}

if ($action === 'delete_item') {
    $itemId = (int) ($payload['item_id'] ?? 0);
    $del = $pdo->prepare(
        'DELETE ii FROM itinerary_items ii
         INNER JOIN itinerary_days iday ON iday.day_id = ii.day_id
         WHERE ii.item_id = ? AND iday.trip_id = ?'
    );
    $del->execute([$itemId, $tripId]);
    json_response(['ok' => true]);
}

if ($action === 'move_item') {
    $itemId = (int) ($payload['item_id'] ?? 0);
    $direction = ($payload['direction'] ?? 'up') === 'down' ? 'down' : 'up';

    $curStmt = $pdo->prepare(
        'SELECT ii.item_id, ii.day_id, ii.sort_order FROM itinerary_items ii
         INNER JOIN itinerary_days iday ON iday.day_id = ii.day_id
         WHERE ii.item_id = ? AND iday.trip_id = ? LIMIT 1'
    );
    $curStmt->execute([$itemId, $tripId]);
    $cur = $curStmt->fetch();
    if (!$cur) {
        json_response(['ok' => false, 'error' => 'Item not found.'], 404);
    }

    $op = $direction === 'up' ? '<' : '>';
    $ord = $direction === 'up' ? 'DESC' : 'ASC';
    $swapStmt = $pdo->prepare(
        "SELECT item_id, sort_order FROM itinerary_items WHERE day_id = ? AND sort_order {$op} ? ORDER BY sort_order {$ord}, item_id {$ord} LIMIT 1"
    );
    $swapStmt->execute([(int) $cur['day_id'], (int) $cur['sort_order']]);
    $swap = $swapStmt->fetch();
    if ($swap) {
        $pdo->prepare('UPDATE itinerary_items SET sort_order = ? WHERE item_id = ?')->execute([(int) $swap['sort_order'], (int) $cur['item_id']]);
        $pdo->prepare('UPDATE itinerary_items SET sort_order = ? WHERE item_id = ?')->execute([(int) $cur['sort_order'], (int) $swap['item_id']]);
    }
    json_response(['ok' => true]);
}

if ($action === 'add_day') {
    $lastStmt = $pdo->prepare('SELECT COALESCE(MAX(day_number), 0) AS max_day, MAX(date) AS max_date FROM itinerary_days WHERE trip_id = ?');
    $lastStmt->execute([$tripId]);
    $last = $lastStmt->fetch();
    $nextNum = (int) ($last['max_day'] ?? 0) + 1;
    $nextDate = !empty($last['max_date'])
        ? date('Y-m-d', strtotime($last['max_date'] . ' +1 day'))
        : $trip['start_date'];

    $pdo->prepare('INSERT INTO itinerary_days (trip_id, day_number, date, title, summary) VALUES (?, ?, ?, ?, ?)')
        ->execute([$tripId, $nextNum, $nextDate, 'Day ' . $nextNum . ' – Custom Exploration', 'Added custom itinerary day']);
    $pdo->prepare('UPDATE trips SET total_days = GREATEST(total_days, ?) WHERE trip_id = ?')->execute([$nextNum, $tripId]);
    json_response(['ok' => true, 'day_number' => $nextNum]);
}

if ($action === 'regenerate') {
    $prefStmt = $pdo->prepare('SELECT interests_json FROM trip_preferences WHERE trip_id = ? LIMIT 1');
    $prefStmt->execute([$tripId]);
    $pref = $prefStmt->fetch();
    $interests = $pref ? (json_decode((string) $pref['interests_json'], true) ?: []) : [];

    $orchestrator = new TravelGenieOrchestrator();
    $orchestrator->regenerateItinerary($pdo, $trip, $interests);
    log_activity($userId, 'itinerary_regenerated', 'trip', $tripId, 'Regenerated itinerary for "' . $trip['title'] . '"');
    json_response(['ok' => true]);
}

json_response(['ok' => false, 'error' => 'Unsupported action.'], 400);
