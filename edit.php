<?php
/**
 * Edit Existing Trip (Authorised Owner / Organiser)
 */

require_once __DIR__ . '/../includes/auth.php';
$user = require_login();
$userId = (int) $user['user_id'];
$tripId = (int) ($_GET['trip_id'] ?? $_POST['trip_id'] ?? 0);

$trip = authorize_trip_access($tripId, $userId, true);
if (!$trip) {
    set_flash('danger', 'Trip not found or you do not have permission to edit it.');
    redirect(base_url('trips/index.php'));
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $title = sanitize_text($_POST['title'] ?? '', 180);
    $country = sanitize_text($_POST['country'] ?? '', 100);
    $state = sanitize_text($_POST['state_region'] ?? '', 120);
    $dest = sanitize_text($_POST['destination'] ?? '', 180);
    $startDate = sanitize_text($_POST['start_date'] ?? '', 20);
    $endDate = sanitize_text($_POST['end_date'] ?? '', 20);
    $adults = max(1, min(30, (int) ($_POST['adults_count'] ?? 1)));
    $children = max(0, min(20, (int) ($_POST['children_count'] ?? 0)));
    $style = in_array($_POST['travel_style'] ?? '', ['Budget', 'Standard', 'Premium', 'Luxury'], true) ? $_POST['travel_style'] : 'Standard';
    $pace = in_array($_POST['travel_pace'] ?? '', ['Relaxed', 'Balanced', 'Fast-paced'], true) ? $_POST['travel_pace'] : 'Balanced';
    $status = in_array($_POST['status'] ?? '', ['Draft', 'Upcoming', 'Ongoing', 'Completed'], true) ? $_POST['status'] : 'Upcoming';
    $notes = sanitize_text($_POST['notes'] ?? '', 500);

    $sDt = DateTimeImmutable::createFromFormat('Y-m-d', $startDate);
    $eDt = DateTimeImmutable::createFromFormat('Y-m-d', $endDate);

    if ($title === '' || $country === '' || $dest === '') {
        $errors[] = 'Title, Country, and Destination are required.';
    } elseif (!$sDt || !$eDt || $eDt < $sDt) {
        $errors[] = 'End date must be on or after start date.';
    } else {
        $totalDays = (int) $sDt->diff($eDt)->days + 1;
        if ($totalDays > 30) {
            $errors[] = 'Duration cannot exceed 30 days.';
        } else {
            $stmt = db()->prepare(
                'UPDATE trips SET title = ?, country = ?, state_region = ?, destination = ?, start_date = ?, end_date = ?, total_days = ?, adults_count = ?, children_count = ?, travellers_count = ?, travel_style = ?, travel_pace = ?, status = ?, notes = ? WHERE trip_id = ?'
            );
            $stmt->execute([
                $title, $country, $state !== '' ? $state : null, $dest,
                $sDt->format('Y-m-d'), $eDt->format('Y-m-d'), $totalDays,
                $adults, $children, $adults + $children,
                $style, $pace, $status, $notes !== '' ? $notes : null, $tripId
            ]);
            log_activity($userId, 'trip_updated', 'trip', $tripId, 'Updated trip "' . $title . '"');
            set_flash('success', 'Trip details updated.');
            redirect(base_url('itinerary/view.php?trip_id=' . $tripId));
        }
    }
}

$pageTitle = 'Edit Trip — TravelGenie';
$activeMenu = 'trips';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="tg-workspace-shell">
  <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
  <main class="tg-workspace-main">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <div>
        <h2 class="mb-1">Edit Trip</h2>
        <p class="small text-muted mb-0"><?= e($trip['title']) ?></p>
      </div>
      <a href="<?= e(base_url('trips/index.php')) ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">Back to My Trips</a>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger rounded-4 border-0 small">
        <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="tg-card p-4">
      <form method="POST" action="<?= e(base_url('trips/edit.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="trip_id" value="<?= $tripId ?>">

        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Trip Title</label>
            <input type="text" class="form-control rounded-3" name="title" value="<?= e($trip['title']) ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Status</label>
            <select class="form-select rounded-3" name="status">
              <?php foreach (['Draft', 'Upcoming', 'Ongoing', 'Completed'] as $st): ?>
                <option value="<?= e($st) ?>" <?= $trip['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-semibold">Destination City</label>
            <input type="text" class="form-control rounded-3" name="destination" value="<?= e($trip['destination']) ?>" required>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-semibold">State / Region</label>
            <input type="text" class="form-control rounded-3" name="state_region" value="<?= e($trip['state_region'] ?? '') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-semibold">Country</label>
            <input type="text" class="form-control rounded-3" name="country" value="<?= e($trip['country']) ?>" required>
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-semibold">Start Date</label>
            <input type="date" class="form-control rounded-3" name="start_date" value="<?= e($trip['start_date']) ?>" required>
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-semibold">End Date</label>
            <input type="date" class="form-control rounded-3" name="end_date" value="<?= e($trip['end_date']) ?>" required>
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-semibold">Adults</label>
            <input type="number" class="form-control rounded-3" name="adults_count" min="1" value="<?= (int) $trip['adults_count'] ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-semibold">Children</label>
            <input type="number" class="form-control rounded-3" name="children_count" min="0" value="<?= (int) $trip['children_count'] ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Travel Style</label>
            <select class="form-select rounded-3" name="travel_style">
              <?php foreach (['Budget', 'Standard', 'Premium', 'Luxury'] as $st): ?>
                <option value="<?= e($st) ?>" <?= $trip['travel_style'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Travel Pace</label>
            <select class="form-select rounded-3" name="travel_pace">
              <?php foreach (['Relaxed', 'Balanced', 'Fast-paced'] as $pc): ?>
                <option value="<?= e($pc) ?>" <?= $trip['travel_pace'] === $pc ? 'selected' : '' ?>><?= e($pc) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label small fw-semibold">Notes</label>
            <textarea class="form-control rounded-3" name="notes" rows="3"><?= e($trip['notes'] ?? '') ?></textarea>
          </div>
        </div>

        <div class="mt-4 d-flex gap-2">
          <button type="submit" class="btn btn-tg-primary rounded-pill px-4">Save Changes</button>
          <a href="<?= e(base_url('itinerary/view.php?trip_id=' . $tripId)) ?>" class="btn btn-light rounded-pill px-4">Cancel</a>
        </div>
      </form>
    </div>
  </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
