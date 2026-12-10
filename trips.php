<?php
/**
 * Trips JSON API Endpoint (GET list/detail, POST status update)
 */

require_once __DIR__ . '/../includes/auth.php';
$user = require_login();
$userId = (int) $user['user_id'];
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $tripId = (int) ($_GET['trip_id'] ?? 0);
    if ($tripId > 0) {
        $trip = authorize_trip_access($tripId, $userId);
        if (!$trip) {
            json_response(['ok' => false, 'error' => 'Unauthorised or trip not found.'], 403);
        }
        json_response(['ok' => true, 'trip' => $trip]);
    }

    $stmt = $pdo->prepare(
        'SELECT DISTINCT t.*, b.total AS budget_total, b.currency AS budget_currency
         FROM trips t
         LEFT JOIN group_members gm ON gm.trip_id = t.trip_id AND gm.user_id = ?
         LEFT JOIN budgets b ON b.trip_id = t.trip_id
         WHERE t.user_id = ? OR gm.user_id = ?
         ORDER BY t.start_date DESC'
    );
    $stmt->execute([$userId, $userId, $userId]);
    json_response(['ok' => true, 'trips' => $stmt->fetchAll()]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $payload = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $tripId = (int) ($payload['trip_id'] ?? 0);
    $action = $payload['action'] ?? '';

    $trip = authorize_trip_access($tripId, $userId, true);
    if (!$trip) {
        json_response(['ok' => false, 'error' => 'Organiser access required.'], 403);
    }

    if ($action === 'update_status') {
        $status = in_array($payload['status'] ?? '', ['Draft', 'Upcoming', 'Ongoing', 'Completed'], true)
            ? $payload['status'] : 'Upcoming';
        $pdo->prepare('UPDATE trips SET status = ? WHERE trip_id = ?')->execute([$status, $tripId]);
        log_activity($userId, 'trip_status_updated', 'trip', $tripId, 'Changed trip status to ' . $status);
        json_response(['ok' => true, 'status' => $status]);
    }
}

json_response(['ok' => false, 'error' => 'Unsupported request.'], 400);
