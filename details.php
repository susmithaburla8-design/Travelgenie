<?php
/**
 * PAGE 9B: Destination Details Page
 */

require_once __DIR__ . '/../includes/auth.php';
$user = current_user();
$pdo = db();
$destId = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM destinations WHERE destination_id = ? LIMIT 1');
$stmt->execute([$destId]);
$dest = $stmt->fetch();

if (!$dest) {
    set_flash('warning', 'Destination not found.');
    redirect(base_url('destinations/index.php'));
}

$aStmt = $pdo->prepare('SELECT * FROM attractions WHERE destination_id = ? ORDER BY attraction_id ASC');
$aStmt->execute([$destId]);
$attractions = $aStmt->fetchAll();

$isSaved = false;
if ($user) {
    $sChk = $pdo->prepare('SELECT saved_id FROM saved_destinations WHERE user_id = ? AND destination_id = ? LIMIT 1');
    $sChk->execute([(int) $user['user_id'], $destId]);
    $isSaved = (bool) $sChk->fetch();
}

$gallery = json_decode((string) ($dest['gallery_json'] ?? '[]'), true);
if (!is_array($gallery) || empty($gallery)) {
    $gallery = [$dest['image_url']];
}
$tags = array_filter(array_map('trim', explode(',', (string) $dest['tags'])));

$pageTitle = $dest['name'] . ' — TravelGenie Destinations';
$useLeaflet = true;
$showPublicFooter = !$user;
$activeMenu = 'explore';
require_once __DIR__ . '/../includes/header.php';
if (!$user) {
    require_once __DIR__ . '/../includes/navbar.php';
}
?>

<?php if ($user): ?>
<div class="tg-workspace-shell">
  <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
  <main class="tg-workspace-main">
<?php else: ?>
<main class="py-5">
  <div class="container">
<?php endif; ?>

    <div class="mb-3 d-flex justify-content-between align-items-center">
      <a href="<?= e(base_url('destinations/index.php')) ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
        <i class="bi bi-arrow-left me-1"></i> All Destinations
      </a>
      <?php if ((int) $dest['is_sample'] === 1): ?>
        <span class="badge bg-warning-subtle text-dark rounded-pill px-3 py-2">Sample Curated Data &bull; Indicative Costs</span>
      <?php endif; ?>
    </div>

    <!-- Hero Banner Card -->
    <div class="tg-card overflow-hidden mb-4">
      <div class="row g-0">
        <div class="col-lg-6">
          <img src="<?= e($gallery[0]) ?>" alt="<?= e($dest['name']) ?>" class="w-100 h-100 object-fit-cover" style="min-height: 320px;">
        </div>
        <div class="col-lg-6 p-4 p-lg-5 d-flex flex-column justify-content-between">
          <div>
            <div class="d-flex flex-wrap gap-2 mb-2">
              <span class="tg-section-badge"><?= e($dest['category']) ?></span>
              <span class="badge bg-light text-dark border rounded-pill px-3 py-2"><?= e($dest['country']) ?></span>
            </div>
            <h2 class="mb-2"><?= e($dest['name']) ?></h2>
            <p class="text-muted small mb-4"><?= e($dest['overview']) ?></p>

            <div class="row g-3 mb-4">
              <div class="col-6 col-sm-4">
                <div class="p-3 rounded-4 bg-light">
                  <span class="d-block text-muted" style="font-size:0.75rem;">Suggested Stay</span>
                  <strong><?= (int) $dest['suggested_duration_days'] ?> Days</strong>
                </div>
              </div>
              <div class="col-6 col-sm-4">
                <div class="p-3 rounded-4 bg-light">
                  <span class="d-block text-muted" style="font-size:0.75rem;">Est. Daily Spend</span>
                  <strong class="text-tg-ocean"><?= e(format_currency((float) $dest['estimated_daily_cost_inr'], 'INR')) ?></strong>
                </div>
              </div>
              <div class="col-12 col-sm-4">
                <div class="p-3 rounded-4 bg-light">
                  <span class="d-block text-muted" style="font-size:0.75rem;">Best Season</span>
                  <strong class="small"><?= e($dest['best_time_to_visit'] ?: 'Year-round') ?></strong>
                </div>
              </div>
            </div>
          </div>

          <div class="d-flex flex-wrap gap-2">
            <a href="<?= e(base_url('trips/create.php?destination=' . urlencode($dest['name']))) ?>" class="btn btn-tg-primary rounded-pill px-4">
              <i class="bi bi-stars me-1"></i> Plan Trip to <?= e($dest['name']) ?>
            </a>
            <?php if ($user): ?>
            <button type="button" class="btn btn-outline-danger rounded-pill px-3" id="detailSaveBtn" data-dest-id="<?= $destId ?>">
              <i class="bi <?= $isSaved ? 'bi-heart-fill' : 'bi-heart' ?> me-1"></i>
              <span><?= $isSaved ? 'Saved' : 'Save to Favourites' ?></span>
            </button>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

    <div class="row g-4">
      <div class="col-lg-7">
        <div class="tg-card p-4 mb-4">
          <h4 class="mb-3">Popular Attractions &amp; Things to Do</h4>
          <?php if (empty($attractions)): ?>
            <p class="small text-muted mb-0">Attractions can be customised inside the Smart Trip Builder.</p>
          <?php else: ?>
            <div class="d-flex flex-column gap-3">
              <?php foreach ($attractions as $attr): ?>
              <div class="p-3 rounded-4 border bg-white">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                  <h6 class="mb-0"><?= e($attr['name']) ?></h6>
                  <span class="badge bg-info-subtle text-dark rounded-pill"><?= e($attr['best_time_slot']) ?></span>
                </div>
                <p class="small text-muted mb-2"><?= e($attr['description']) ?></p>
                <div class="d-flex flex-wrap gap-3 small text-muted">
                  <span><i class="bi bi-tag me-1"></i><?= e($attr['category']) ?></span>
                  <span><i class="bi bi-clock me-1"></i>~<?= (int) $attr['estimated_duration_mins'] ?> mins</span>
                  <span><i class="bi bi-cash me-1"></i>Est. <?= e(format_currency((float) $attr['estimated_cost_inr'], 'INR')) ?></span>
                </div>
              </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <div class="tg-card p-4">
          <h5 class="mb-2">Local Experiences &amp; Insights</h5>
          <p class="small text-muted mb-3"><?= e($dest['local_insights'] ?: 'Explore local markets, regional cuisine, and neighbourhood walks.') ?></p>
          <div class="d-flex flex-wrap gap-2">
            <?php foreach ($tags as $tg): ?>
              <span class="badge bg-light text-tg-navy border rounded-pill px-3 py-2"><?= e($tg) ?></span>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="tg-card p-3">
          <h5 class="px-2 pt-2 mb-1">Location Overview</h5>
          <p class="small text-muted px-2 mb-2">Non-live coordinate preview for <?= e($dest['name']) ?></p>
          <div id="destDetailMap" class="tg-map-box" style="height: 360px;"></div>
        </div>
      </div>
    </div>

<?php if ($user): ?>
  </main>
</div>
<?php else: ?>
  </div>
</main>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const saveBtn = document.getElementById('detailSaveBtn');
  if (saveBtn) {
    saveBtn.addEventListener('click', async () => {
      try {
        const res = await TravelGenie.apiFetch('api/destinations.php', {
          method: 'POST',
          body: JSON.stringify({ action: 'toggle_save', destination_id: <?= $destId ?> })
        });
        saveBtn.querySelector('i').className = res.saved ? 'bi bi-heart-fill me-1' : 'bi bi-heart me-1';
        saveBtn.querySelector('span').textContent = res.saved ? 'Saved' : 'Save to Favourites';
        TravelGenie.toast(res.message, 'success');
      } catch (err) {
        TravelGenie.toast(err.message, 'danger');
      }
    });
  }

  if (typeof L !== 'undefined' && document.getElementById('destDetailMap')) {
    const lat = <?= json_encode((float) ($dest['latitude'] ?? 20.5937)) ?>;
    const lng = <?= json_encode((float) ($dest['longitude'] ?? 78.9629)) ?>;
    const map = L.map('destDetailMap').setView([lat, lng], 11);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);
    L.marker([lat, lng]).addTo(map).bindPopup('<strong><?= e($dest['name']) ?></strong>').openPopup();
    <?php foreach ($attractions as $attr): if ($attr['latitude'] && $attr['longitude']): ?>
    L.circleMarker([<?= (float) $attr['latitude'] ?>, <?= (float) $attr['longitude'] ?>], {
      radius: 7, color: '#16A6A1', fillColor: '#1769AA', fillOpacity: 0.85
    }).addTo(map).bindPopup('<strong><?= e($attr['name']) ?></strong><br><small><?= e($attr['category']) ?></small>');
    <?php endif; endforeach; ?>
  }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
