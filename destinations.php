<?php
/**
 * Destinations API: Search & Save/Unsave Favourites
 */

require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = require_login();
    require_valid_csrf();
    $payload = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $action = $payload['action'] ?? '';
    $destId = (int) ($payload['destination_id'] ?? 0);

    if ($action === 'toggle_save' && $destId > 0) {
        $pdo = db();
        $chk = $pdo->prepare('SELECT saved_id FROM saved_destinations WHERE user_id = ? AND destination_id = ? LIMIT 1');
        $chk->execute([(int) $user['user_id'], $destId]);
        if ($row = $chk->fetch()) {
            $pdo->prepare('DELETE FROM saved_destinations WHERE saved_id = ?')->execute([(int) $row['saved_id']]);
            json_response(['ok' => true, 'saved' => false, 'message' => 'Removed from saved destinations.']);
        } else {
            $pdo->prepare('INSERT INTO saved_destinations (user_id, destination_id) VALUES (?, ?)')->execute([(int) $user['user_id'], $destId]);
            log_activity((int) $user['user_id'], 'destination_saved', 'destination', $destId, 'Saved destination ID #' . $destId);
            json_response(['ok' => true, 'saved' => true, 'message' => 'Saved to your favourites!']);
        }
    }

    json_response(['ok' => false, 'error' => 'Invalid destination action.'], 400);
}

// GET search
$q = sanitize_text($_GET['q'] ?? '', 120);
$category = sanitize_text($_GET['category'] ?? '', 60);
$sql = 'SELECT * FROM destinations WHERE 1=1';
$params = [];

if ($q !== '') {
    $sql .= ' AND (name LIKE ? OR country LIKE ? OR state_region LIKE ? OR tags LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}
if ($category !== '') {
    $sql .= ' AND category = ?';
    $params[] = $category;
}
$sql .= ' ORDER BY is_featured DESC, name ASC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
json_response(['ok' => true, 'destinations' => $stmt->fetchAll()]);
