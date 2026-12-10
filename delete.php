<?php
/**
 * Delete Trip (Owner Only, POST + CSRF)
 */

require_once __DIR__ . '/../includes/auth.php';
$user = require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(base_url('trips/index.php'));
}

require_valid_csrf();
$tripId = (int) ($_POST['trip_id'] ?? 0);
$userId = (int) $user['user_id'];

$stmt = db()->prepare('SELECT trip_id, title, user_id FROM trips WHERE trip_id = ? LIMIT 1');
$stmt->execute([$tripId]);
$trip = $stmt->fetch();

if (!$trip || (int) $trip['user_id'] !== $userId) {
    set_flash('danger', 'Unauthorised action. Only the trip owner can delete a trip.');
    redirect(base_url('trips/index.php'));
}

db()->prepare('DELETE FROM trips WHERE trip_id = ? AND user_id = ?')->execute([$tripId, $userId]);
log_activity($userId, 'trip_deleted', 'trip', $tripId, 'Deleted trip "' . $trip['title'] . '"');
set_flash('success', 'Trip and its associated itinerary & budget records have been deleted.');
redirect(base_url('trips/index.php'));
