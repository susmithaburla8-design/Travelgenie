<?php
/**
 * PAGE 12: My Trips Management
 */

require_once __DIR__ . '/../includes/auth.php';
$user = require_login();
$userId = (int) $user['user_id'];
$pdo = db();

$statusFilter = sanitize_text($_GET['status'] ?? '', 20);
$searchQuery = sanitize_text($_GET['q'] ?? '', 120);

$sql = 'SELECT DISTINCT t.*, b.total AS budget_total, b.currency AS budget_currency,
               CASE WHEN t.user_id = ? THEN "owner" ELSE gm.role END AS access_role
        FROM trips t
        LEFT JOIN group_members gm ON gm.trip_id = t.trip_id AND gm.user_id = ?
        LEFT JOIN budgets b ON b.trip_id = t.trip_id
        WHERE (t.user_id = ? OR gm.user_id = ?)';
$params = [$userId, $userId, $userId, $userId];

if (in_array($statusFilter, ['Draft', 'Upcoming', 'Ongoing', 'Completed'], true)) {
    $sql .= ' AND t.status = ?';
    $params[] = $statusFilter;
}
if ($searchQuery !== '') {
    $sql .= ' AND (t.title LIKE ? OR t.destination LIKE ? OR t.country LIKE ?)';
    $like = '%' . $searchQuery . '%';
    array_push($params, $like, $like, $like);
}
$sql .= ' ORDER BY t.start_date DESC, t.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$trips = $stmt->fetchAll();

$pageTitle = 'My Trips — TravelGenie';
$activeMenu = 'trips';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="tg-workspace-shell">
  <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

  <main class="tg-workspace-main">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
      <div>
        <h2 class="mb-1">My Trips</h2>
        <p class="small text-muted mb-0">Manage your drafts, upcoming adventures, ongoing journeys, and completed memories.</p>
      </div>
      <a href="<?= e(base_url('trips/create.php')) ?>" class="btn btn-tg-primary rounded-pill px-4">
        <i class="bi bi-plus-circle me-1"></i> Create New Trip
      </a>
    </div>

    <!-- Filters -->
    <div class="tg-card p-3 mb-4">
      <form method="GET" action="<?= e(base_url('trips/index.php')) ?>" class="row g-2 align-items-center">
        <div class="col-md-5">
          <input type="text" class="form-control rounded-pill" name="q" value="<?= e($searchQuery) ?>" placeholder="Search by title, city, or country...">
        </div>
        <div class="col-md-4">
          <select name="status" class="form-select rounded-pill">
            <option value="">All Statuses</option>
            <?php foreach (['Draft', 'Upcoming', 'Ongoing', 'Completed'] as $st): ?>
              <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
          <button type="submit" class="btn btn-tg-navy rounded-pill flex-grow-1">Filter</button>
          <a href="<?= e(base_url('trips/index.php')) ?>" class="btn btn-light rounded-pill">Reset</a>
        </div>
      </form>
    </div>

    <?php if (empty($trips)): ?>
      <div class="tg-card p-5 text-center">
        <i class="bi bi-suitcase2 fs-1 text-muted opacity-50 d-block mb-2"></i>
        <h5>No Trips Found</h5>
        <p class="small text-muted mb-3">Adjust your filters or create a brand-new smart travel plan.</p>
        <a href="<?= e(base_url('trips/create.php')) ?>" class="btn btn-tg-primary rounded-pill px-4">Start Planning</a>
      </div>
    <?php else: ?>
      <div class="row g-4">
        <?php foreach ($trips as $trip):
          $isOwnerOrOrg = in_array($trip['access_role'], ['owner', 'organiser'], true);
        ?>
        <div class="col-md-6 col-xl-4">
          <div class="tg-card tg-card-hover p-4 h-100 d-flex flex-column justify-content-between">
            <div>
              <div class="d-flex justify-content-between align-items-start mb-2 gap-2">
                <span class="badge rounded-pill <?= $trip['status'] === 'Completed' ? 'bg-secondary-subtle text-dark' : ($trip['status'] === 'Draft' ? 'bg-warning-subtle text-dark' : 'bg-success-subtle text-success') ?>">
                  <?= e($trip['status']) ?>
                </span>
                <?php if ((int) $trip['is_group_trip'] === 1): ?>
                  <span class="badge bg-info-subtle text-dark rounded-pill"><i class="bi bi-people me-1"></i>Group (<?= e(ucfirst($trip['access_role'])) ?>)</span>
                <?php endif; ?>
              </div>

              <h5 class="mb-1"><?= e($trip['title']) ?></h5>
              <div class="small text-muted mb-3">
                <i class="bi bi-geo-alt text-tg-ocean me-1"></i><?= e($trip['destination']) ?>, <?= e($trip['country']) ?>
              </div>

              <div class="p-3 rounded-4 bg-light small mb-3 d-flex flex-column gap-1">
                <div><i class="bi bi-calendar-event me-2 text-muted"></i><?= e($trip['start_date']) ?> → <?= e($trip['end_date']) ?> (<?= (int) $trip['total_days'] ?>d)</div>
                <div><i class="bi bi-people me-2 text-muted"></i><?= (int) $trip['travellers_count'] ?> Travellers &bull; <?= e($trip['travel_style']) ?></div>
                <div><i class="bi bi-wallet2 me-2 text-muted"></i>Budget: <strong><?= e(format_currency((float) ($trip['budget_total'] ?? 0), $trip['budget_currency'] ?? 'INR')) ?></strong></div>
              </div>
            </div>

            <div class="d-flex flex-wrap gap-2 pt-2 border-top">
              <a href="<?= e(base_url('itinerary/view.php?trip_id=' . (int) $trip['trip_id'])) ?>" class="btn btn-sm btn-tg-primary rounded-pill px-3 flex-grow-1">
                View Plan
              </a>
              <?php if ($isOwnerOrOrg): ?>
                <a href="<?= e(base_url('trips/edit.php?trip_id=' . (int) $trip['trip_id'])) ?>" class="btn btn-sm btn-outline-secondary rounded-pill" title="Edit Trip">
                  <i class="bi bi-pencil"></i>
                </a>
                <form method="POST" action="<?= e(base_url('trips/duplicate.php')) ?>" class="d-inline">
                  <?= csrf_field() ?>
                  <input type="hidden" name="trip_id" value="<?= (int) $trip['trip_id'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill" title="Duplicate Trip">
                    <i class="bi bi-copy"></i>
                  </button>
                </form>
                <a href="<?= e(base_url('group/workspace.php?trip_id=' . (int) $trip['trip_id'])) ?>" class="btn btn-sm btn-outline-secondary rounded-pill" title="Share / Group">
                  <i class="bi bi-share"></i>
                </a>
                <?php if ($trip['access_role'] === 'owner'): ?>
                <form method="POST" action="<?= e(base_url('trips/delete.php')) ?>" class="d-inline">
                  <?= csrf_field() ?>
                  <input type="hidden" name="trip_id" value="<?= (int) $trip['trip_id'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill" data-confirm="Delete this trip and all its itinerary & budget records?" title="Delete Trip">
                    <i class="bi bi-trash"></i>
                  </button>
                </form>
                <?php endif; ?>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
