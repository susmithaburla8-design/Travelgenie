<?php
/**
 * PAGE 14: Administrator Dashboard (Strictly Protected via require_admin())
 */

require_once __DIR__ . '/../includes/auth.php';
$admin = require_admin();
$adminId = (int) $admin['user_id'];
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle_user_status') {
        $targetId = (int) ($_POST['user_id'] ?? 0);
        if ($targetId !== $adminId) {
            $newStatus = ($_POST['status'] ?? 'active') === 'suspended' ? 'suspended' : 'active';
            $pdo->prepare('UPDATE users SET status = ? WHERE user_id = ?')->execute([$newStatus, $targetId]);
            log_activity($adminId, 'admin_user_status', 'user', $targetId, 'Set user #' . $targetId . ' status to ' . $newStatus);
            set_flash('success', 'User status updated.');
        }
        redirect(base_url('admin/dashboard.php#users'));
    }

    if ($action === 'add_destination') {
        $name = sanitize_text($_POST['name'] ?? '', 150);
        $country = sanitize_text($_POST['country'] ?? '', 100);
        $category = sanitize_text($_POST['category'] ?? 'Culture', 80);
        $tags = sanitize_text($_POST['tags'] ?? 'Culture,Food', 255);
        $short = sanitize_text($_POST['short_description'] ?? '', 320);
        $overview = sanitize_text($_POST['overview'] ?? '', 2000);
        $days = max(1, (int) ($_POST['suggested_duration_days'] ?? 4));
        $cost = max(0, (float) ($_POST['estimated_daily_cost_inr'] ?? 4500));
        $image = sanitize_text($_POST['image_url'] ?? 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?auto=format&fit=crop&w=1000&q=80', 500);

        if ($name !== '' && $country !== '' && $short !== '') {
            $pdo->prepare(
                'INSERT INTO destinations (name, country, category, tags, short_description, overview, suggested_duration_days, estimated_daily_cost_inr, image_url, is_featured, is_sample)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 0)'
            )->execute([$name, $country, $category, $tags, $short, $overview ?: $short, $days, $cost, $image]);
            log_activity($adminId, 'admin_dest_added', 'destination', (int) $pdo->lastInsertId(), 'Added destination "' . $name . '"');
            set_flash('success', 'Destination added to catalog.');
        }
        redirect(base_url('admin/dashboard.php#destinations'));
    }

    if ($action === 'delete_destination') {
        $destId = (int) ($_POST['destination_id'] ?? 0);
        $pdo->prepare('DELETE FROM destinations WHERE destination_id = ?')->execute([$destId]);
        set_flash('info', 'Destination removed.');
        redirect(base_url('admin/dashboard.php#destinations'));
    }

    if ($action === 'add_attraction') {
        $destId = (int) ($_POST['destination_id'] ?? 0);
        $name = sanitize_text($_POST['name'] ?? '', 160);
        $cat = sanitize_text($_POST['category'] ?? 'Sightseeing', 80);
        $desc = sanitize_text($_POST['description'] ?? '', 500);
        $mins = max(15, (int) ($_POST['estimated_duration_mins'] ?? 120));
        $cost = max(0, (float) ($_POST['estimated_cost_inr'] ?? 500));
        $slot = in_array($_POST['best_time_slot'] ?? '', ['Morning', 'Afternoon', 'Evening'], true) ? $_POST['best_time_slot'] : 'Morning';

        if ($destId > 0 && $name !== '') {
            $pdo->prepare(
                'INSERT INTO attractions (destination_id, name, category, description, estimated_duration_mins, estimated_cost_inr, best_time_slot)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([$destId, $name, $cat, $desc ?: $name, $mins, $cost, $slot]);
            set_flash('success', 'Attraction added.');
        }
        redirect(base_url('admin/dashboard.php#destinations'));
    }

    if ($action === 'update_report') {
        $reportId = (int) ($_POST['report_id'] ?? 0);
        $status = in_array($_POST['status'] ?? '', ['open', 'reviewed', 'resolved', 'dismissed'], true) ? $_POST['status'] : 'reviewed';
        $notes = sanitize_text($_POST['admin_notes'] ?? '', 500);
        $pdo->prepare('UPDATE reported_content SET status = ?, admin_notes = ? WHERE report_id = ?')->execute([$status, $notes, $reportId]);
        set_flash('success', 'Report status updated.');
        redirect(base_url('admin/dashboard.php#reports'));
    }

    if ($action === 'update_settings') {
        $platformName = sanitize_text($_POST['platform_name'] ?? 'TravelGenie', 100);
        $defaultCurr = strtoupper(sanitize_text($_POST['default_currency'] ?? 'INR', 10));
        $upd = $pdo->prepare('INSERT INTO app_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
        $upd->execute(['platform_name', $platformName]);
        $upd->execute(['default_currency', $defaultCurr]);
        set_flash('success', 'Application settings updated.');
        redirect(base_url('admin/dashboard.php#settings'));
    }
}

// Statistics
$stats = [
    'users' => (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'trips' => (int) $pdo->query('SELECT COUNT(*) FROM trips')->fetchColumn(),
    'destinations' => (int) $pdo->query('SELECT COUNT(*) FROM destinations')->fetchColumn(),
    'attractions' => (int) $pdo->query('SELECT COUNT(*) FROM attractions')->fetchColumn(),
    'open_reports' => (int) $pdo->query('SELECT COUNT(*) FROM reported_content WHERE status = "open"')->fetchColumn(),
];

// Data lists (strictly excluding password hashes / reset tokens)
$users = $pdo->query('SELECT user_id, name, email, role, status, preferred_currency, created_at FROM users ORDER BY created_at DESC LIMIT 50')->fetchAll();
$destinations = $pdo->query('SELECT * FROM destinations ORDER BY destination_id DESC')->fetchAll();
$trips = $pdo->query(
    'SELECT t.trip_id, t.title, t.destination, t.country, t.start_date, t.end_date, t.status, t.is_group_trip, u.name AS owner_name
     FROM trips t INNER JOIN users u ON u.user_id = t.user_id ORDER BY t.created_at DESC LIMIT 40'
)->fetchAll();
$reports = $pdo->query(
    'SELECT rc.*, u.name AS reporter_name FROM reported_content rc LEFT JOIN users u ON u.user_id = rc.reporter_user_id ORDER BY rc.created_at DESC LIMIT 30'
)->fetchAll();
$logs = $pdo->query(
    'SELECT l.*, u.name AS user_name FROM user_activity_logs l LEFT JOIN users u ON u.user_id = l.user_id ORDER BY l.created_at DESC LIMIT 25'
)->fetchAll();
$settingsRows = $pdo->query('SELECT setting_key, setting_value FROM app_settings')->fetchAll(PDO::FETCH_KEY_PAIR);

$pageTitle = 'Admin Console — TravelGenie';
$activeMenu = 'admin';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="tg-workspace-shell">
  <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

  <main class="tg-workspace-main">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
      <div>
        <span class="badge bg-danger-subtle text-danger rounded-pill px-3 mb-1">Admin Only</span>
        <h2 class="mb-0">TravelGenie Administration Console</h2>
      </div>
      <span class="small text-muted">Signed in as <?= e($admin['name']) ?></span>
    </div>

    <!-- KPI Row -->
    <div class="row g-3 mb-4">
      <div class="col-6 col-lg">
        <div class="tg-card p-3">
          <div class="small text-muted">Registered Users</div>
          <div class="fs-3 fw-bold text-tg-navy"><?= $stats['users'] ?></div>
        </div>
      </div>
      <div class="col-6 col-lg">
        <div class="tg-card p-3">
          <div class="small text-muted">Trips Planned</div>
          <div class="fs-3 fw-bold text-tg-ocean"><?= $stats['trips'] ?></div>
        </div>
      </div>
      <div class="col-6 col-lg">
        <div class="tg-card p-3">
          <div class="small text-muted">Destinations</div>
          <div class="fs-3 fw-bold text-tg-teal"><?= $stats['destinations'] ?></div>
        </div>
      </div>
      <div class="col-6 col-lg">
        <div class="tg-card p-3">
          <div class="small text-muted">Attractions</div>
          <div class="fs-3 fw-bold text-tg-navy"><?= $stats['attractions'] ?></div>
        </div>
      </div>
      <div class="col-12 col-lg">
        <div class="tg-card p-3">
          <div class="small text-muted">Open Reports</div>
          <div class="fs-3 fw-bold <?= $stats['open_reports'] > 0 ? 'text-danger' : 'text-success' ?>"><?= $stats['open_reports'] ?></div>
        </div>
      </div>
    </div>

    <!-- Tabs -->
    <ul class="nav nav-pills gap-2 mb-4" role="tablist">
      <li class="nav-item"><button class="nav-link active rounded-pill" data-bs-toggle="pill" data-bs-target="#tabUsers" type="button">Users</button></li>
      <li class="nav-item"><button class="nav-link rounded-pill" data-bs-toggle="pill" data-bs-target="#tabDests" type="button">Destinations &amp; Attractions</button></li>
      <li class="nav-item"><button class="nav-link rounded-pill" data-bs-toggle="pill" data-bs-target="#tabTrips" type="button">Trips</button></li>
      <li class="nav-item"><button class="nav-link rounded-pill" data-bs-toggle="pill" data-bs-target="#tabReports" type="button">Reported Content</button></li>
      <li class="nav-item"><button class="nav-link rounded-pill" data-bs-toggle="pill" data-bs-target="#tabSettings" type="button">Settings &amp; Logs</button></li>
    </ul>

    <div class="tab-content">
      <!-- Users Tab -->
      <div class="tab-pane fade show active" id="tabUsers">
        <div class="tg-card p-4">
          <h5 class="mb-3">Registered Users</h5>
          <div class="table-responsive">
            <table class="table align-middle small mb-0">
              <thead class="table-light">
                <tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th><th class="text-end">Action</th></tr>
              </thead>
              <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                  <td>#<?= (int) $u['user_id'] ?></td>
                  <td class="fw-semibold"><?= e($u['name']) ?></td>
                  <td><?= e($u['email']) ?></td>
                  <td><span class="badge bg-light text-dark border rounded-pill"><?= e($u['role']) ?></span></td>
                  <td><span class="badge rounded-pill <?= $u['status'] === 'active' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?>"><?= e($u['status']) ?></span></td>
                  <td><?= e(date('Y-m-d', strtotime($u['created_at']))) ?></td>
                  <td class="text-end">
                    <?php if ((int) $u['user_id'] !== $adminId): ?>
                    <form method="POST" action="<?= e(base_url('admin/dashboard.php')) ?>" class="d-inline">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="toggle_user_status">
                      <input type="hidden" name="user_id" value="<?= (int) $u['user_id'] ?>">
                      <input type="hidden" name="status" value="<?= $u['status'] === 'active' ? 'suspended' : 'active' ?>">
                      <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill">
                        <?= $u['status'] === 'active' ? 'Suspend' : 'Activate' ?>
                      </button>
                    </form>
                    <?php endif; ?>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Destinations & Attractions Tab -->
      <div class="tab-pane fade" id="tabDests">
        <div class="row g-4">
          <div class="col-lg-5">
            <div class="tg-card p-4 mb-4">
              <h5 class="mb-3">Add Destination</h5>
              <form method="POST" action="<?= e(base_url('admin/dashboard.php')) ?>" class="d-flex flex-column gap-2">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_destination">
                <input type="text" class="form-control form-control-sm rounded-3" name="name" placeholder="Destination Name *" required>
                <input type="text" class="form-control form-control-sm rounded-3" name="country" placeholder="Country *" required>
                <div class="row g-2">
                  <div class="col-6"><input type="text" class="form-control form-control-sm rounded-3" name="category" placeholder="Category (e.g. Beaches)"></div>
                  <div class="col-6"><input type="number" class="form-control form-control-sm rounded-3" name="estimated_daily_cost_inr" placeholder="Est. Daily INR" value="4500"></div>
                </div>
                <input type="text" class="form-control form-control-sm rounded-3" name="tags" placeholder="Tags (comma-separated)">
                <input type="text" class="form-control form-control-sm rounded-3" name="short_description" placeholder="Short description *" required>
                <textarea class="form-control form-control-sm rounded-3" name="overview" rows="2" placeholder="Overview..."></textarea>
                <button type="submit" class="btn btn-sm btn-tg-primary rounded-pill mt-1">Add Destination</button>
              </form>
            </div>

            <div class="tg-card p-4">
              <h5 class="mb-3">Add Attraction</h5>
              <form method="POST" action="<?= e(base_url('admin/dashboard.php')) ?>" class="d-flex flex-column gap-2">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_attraction">
                <select name="destination_id" class="form-select form-select-sm rounded-3" required>
                  <?php foreach ($destinations as $d): ?>
                    <option value="<?= (int) $d['destination_id'] ?>"><?= e($d['name']) ?> (<?= e($d['country']) ?>)</option>
                  <?php endforeach; ?>
                </select>
                <input type="text" class="form-control form-control-sm rounded-3" name="name" placeholder="Attraction Name *" required>
                <div class="row g-2">
                  <div class="col-6"><input type="text" class="form-control form-control-sm rounded-3" name="category" placeholder="Category" value="Sightseeing"></div>
                  <div class="col-6">
                    <select name="best_time_slot" class="form-select form-select-sm rounded-3">
                      <option>Morning</option><option>Afternoon</option><option>Evening</option>
                    </select>
                  </div>
                </div>
                <input type="number" class="form-control form-control-sm rounded-3" name="estimated_cost_inr" placeholder="Est. Cost INR" value="500">
                <textarea class="form-control form-control-sm rounded-3" name="description" rows="2" placeholder="Description"></textarea>
                <button type="submit" class="btn btn-sm btn-tg-navy rounded-pill mt-1">Add Attraction</button>
              </form>
            </div>
          </div>

          <div class="col-lg-7">
            <div class="tg-card p-4">
              <h5 class="mb-3">Catalog Destinations (<?= count($destinations) ?>)</h5>
              <div class="table-responsive">
                <table class="table align-middle small mb-0">
                  <thead class="table-light"><tr><th>Name</th><th>Country</th><th>Category</th><th>Daily Est.</th><th class="text-end">Action</th></tr></thead>
                  <tbody>
                    <?php foreach ($destinations as $d): ?>
                    <tr>
                      <td class="fw-semibold"><?= e($d['name']) ?></td>
                      <td><?= e($d['country']) ?></td>
                      <td><?= e($d['category']) ?></td>
                      <td><?= e(format_currency((float) $d['estimated_daily_cost_inr'], 'INR')) ?></td>
                      <td class="text-end">
                        <form method="POST" action="<?= e(base_url('admin/dashboard.php')) ?>" class="d-inline">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="delete_destination">
                          <input type="hidden" name="destination_id" value="<?= (int) $d['destination_id'] ?>">
                          <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill" data-confirm="Delete this destination and its attractions?">Delete</button>
                        </form>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Trips Tab -->
      <div class="tab-pane fade" id="tabTrips">
        <div class="tg-card p-4">
          <h5 class="mb-3">Platform Trips Overview</h5>
          <div class="table-responsive">
            <table class="table align-middle small mb-0">
              <thead class="table-light"><tr><th>Title</th><th>Destination</th><th>Owner</th><th>Dates</th><th>Status</th><th>Group</th></tr></thead>
              <tbody>
                <?php foreach ($trips as $tr): ?>
                <tr>
                  <td class="fw-semibold"><?= e($tr['title']) ?></td>
                  <td><?= e($tr['destination']) ?>, <?= e($tr['country']) ?></td>
                  <td><?= e($tr['owner_name']) ?></td>
                  <td><?= e($tr['start_date']) ?> → <?= e($tr['end_date']) ?></td>
                  <td><span class="badge bg-light text-dark border rounded-pill"><?= e($tr['status']) ?></span></td>
                  <td><?= (int) $tr['is_group_trip'] === 1 ? 'Yes' : 'Solo' ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Reports Tab -->
      <div class="tab-pane fade" id="tabReports">
        <div class="tg-card p-4">
          <h5 class="mb-3">Reported Content Queue</h5>
          <?php if (empty($reports)): ?>
            <p class="small text-muted mb-0">No reported items in the queue.</p>
          <?php else: ?>
            <?php foreach ($reports as $rep): ?>
            <div class="p-3 rounded-4 border mb-2 small">
              <div class="d-flex justify-content-between">
                <strong><?= e($rep['entity_type']) ?> #<?= (int) $rep['entity_id'] ?> — <?= e($rep['reason']) ?></strong>
                <span class="badge bg-warning-subtle text-dark rounded-pill"><?= e($rep['status']) ?></span>
              </div>
              <p class="text-muted mb-2"><?= e($rep['details']) ?></p>
              <form method="POST" action="<?= e(base_url('admin/dashboard.php')) ?>" class="d-flex gap-2">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_report">
                <input type="hidden" name="report_id" value="<?= (int) $rep['report_id'] ?>">
                <select name="status" class="form-select form-select-sm rounded-pill" style="width:auto;">
                  <?php foreach (['open', 'reviewed', 'resolved', 'dismissed'] as $rs): ?>
                    <option value="<?= e($rs) ?>" <?= $rep['status'] === $rs ? 'selected' : '' ?>><?= e(ucfirst($rs)) ?></option>
                  <?php endforeach; ?>
                </select>
                <input type="text" name="admin_notes" class="form-control form-control-sm rounded-pill" value="<?= e($rep['admin_notes'] ?? '') ?>" placeholder="Admin resolution note...">
                <button type="submit" class="btn btn-sm btn-tg-primary rounded-pill px-3">Save</button>
              </form>
            </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <!-- Settings & Activity Logs Tab -->
      <div class="tab-pane fade" id="tabSettings">
        <div class="row g-4">
          <div class="col-lg-4">
            <div class="tg-card p-4">
              <h5 class="mb-3">Application Settings</h5>
              <form method="POST" action="<?= e(base_url('admin/dashboard.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_settings">
                <div class="mb-3">
                  <label class="form-label small fw-semibold">Platform Name</label>
                  <input type="text" class="form-control rounded-3" name="platform_name" value="<?= e($settingsRows['platform_name'] ?? 'TravelGenie') ?>">
                </div>
                <div class="mb-3">
                  <label class="form-label small fw-semibold">Default Currency</label>
                  <select class="form-select rounded-3" name="default_currency">
                    <?php foreach (supported_currencies() as $code => $info): ?>
                      <option value="<?= e($code) ?>" <?= ($settingsRows['default_currency'] ?? 'INR') === $code ? 'selected' : '' ?>><?= e($code) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <button type="submit" class="btn btn-tg-primary rounded-pill w-100">Save Settings</button>
              </form>
            </div>
          </div>
          <div class="col-lg-8">
            <div class="tg-card p-4">
              <h5 class="mb-3">Recent Activity Reports</h5>
              <div class="table-responsive">
                <table class="table table-sm small mb-0">
                  <thead class="table-light"><tr><th>Time</th><th>User</th><th>Action</th><th>Details</th></tr></thead>
                  <tbody>
                    <?php foreach ($logs as $lg): ?>
                    <tr>
                      <td class="text-muted"><?= e($lg['created_at']) ?></td>
                      <td><?= e($lg['user_name'] ?: 'System') ?></td>
                      <td><code><?= e($lg['action_type']) ?></code></td>
                      <td><?= e($lg['description']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
