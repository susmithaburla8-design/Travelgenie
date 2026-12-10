<?php
/**
 * Duplicate Trip (POST + CSRF + Ownership Check)
 */

require_once __DIR__ . '/../includes/auth.php';
$user = require_login();
$userId = (int) $user['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(base_url('trips/index.php'));
}

require_valid_csrf();
$tripId = (int) ($_POST['trip_id'] ?? 0);
$trip = authorize_trip_access($tripId, $userId);
if (!$trip) {
    set_flash('danger', 'Trip not found or access denied.');
    redirect(base_url('trips/index.php'));
}

$pdo = db();
$pdo->beginTransaction();
try {
    $insTrip = $pdo->prepare(
        'INSERT INTO trips (user_id, destination_id, title, country, state_region, destination, additional_destinations, start_date, end_date, total_days, adults_count, children_count, travellers_count, travel_style, travel_pace, status, is_group_trip, notes, ai_summary)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "Draft", 0, ?, ?)'
    );
    $insTrip->execute([
        $userId, $trip['destination_id'], $trip['title'] . ' (Copy)', $trip['country'], $trip['state_region'],
        $trip['destination'], $trip['additional_destinations'], $trip['start_date'], $trip['end_date'],
        $trip['total_days'], $trip['adults_count'], $trip['children_count'], $trip['travellers_count'],
        $trip['travel_style'], $trip['travel_pace'], $trip['notes'], $trip['ai_summary']
    ]);
    $newTripId = (int) $pdo->lastInsertId();

    // Clone days & items
    $daysStmt = $pdo->prepare('SELECT * FROM itinerary_days WHERE trip_id = ? ORDER BY day_number ASC');
    $daysStmt->execute([$tripId]);
    $days = $daysStmt->fetchAll();

    $insDay = $pdo->prepare('INSERT INTO itinerary_days (trip_id, day_number, date, title, summary) VALUES (?, ?, ?, ?, ?)');
    $itemsStmt = $pdo->prepare('SELECT * FROM itinerary_items WHERE day_id = ? ORDER BY sort_order ASC');
    $insItem = $pdo->prepare('INSERT INTO itinerary_items (day_id, activity_name, place, time, end_time, estimated_duration_mins, category, estimated_cost, latitude, longitude, notes, sort_order, is_estimated) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');

    foreach ($days as $day) {
        $insDay->execute([$newTripId, $day['day_number'], $day['date'], $day['title'], $day['summary']]);
        $newDayId = (int) $pdo->lastInsertId();
        $itemsStmt->execute([(int) $day['day_id']]);
        foreach ($itemsStmt->fetchAll() as $it) {
            $insItem->execute([
                $newDayId, $it['activity_name'], $it['place'], $it['time'], $it['end_time'],
                $it['estimated_duration_mins'], $it['category'], $it['estimated_cost'],
                $it['latitude'], $it['longitude'], $it['notes'], $it['sort_order'], $it['is_estimated']
            ]);
        }
    }

    // Clone budget
    $bStmt = $pdo->prepare('SELECT * FROM budgets WHERE trip_id = ? LIMIT 1');
    $bStmt->execute([$tripId]);
    if ($b = $bStmt->fetch()) {
        $pdo->prepare('INSERT INTO budgets (trip_id, total, per_person_budget, currency, allocation_json) VALUES (?, ?, ?, ?, ?)')
            ->execute([$newTripId, $b['total'], $b['per_person_budget'], $b['currency'], $b['allocation_json']]);
    }

    $pdo->commit();
    log_activity($userId, 'trip_duplicated', 'trip', $newTripId, 'Duplicated trip "' . $trip['title'] . '"');
    set_flash('success', 'Trip duplicated into Drafts.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('danger', 'Failed to duplicate trip.');
}

redirect(base_url('trips/index.php'));
