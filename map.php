<?php
/**
 * PAGE 10: Interactive Map & Route Planning Module
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../agents/route_agent.php';

$user = require_login();
$userId = (int) $user['user_id'];
$pdo = db();

$tripsStmt = $pdo->prepare(
    'SELECT DISTINCT t.trip_id, t.title, t.destination, t.country
     FROM trips t
     LEFT JOIN group_members gm ON gm.trip_id = t.trip_id AND gm.user_id = ?
     WHERE t.user_id = ? OR gm.user_id = ?
     ORDER BY t.start_date ASC, t.created_at DESC'
);
$tripsStmt->execute([$userId, $userId, $userId]);
$userTrips = $tripsStmt->fetchAll();

if (empty($userTrips)) {
    set_flash('info', 'Create a trip first to explore its itinerary stops on the route map.');
    redirect(base_url('trips/create.php'));
}

$tripId = (int) ($_GET['trip_id'] ?? $userTrips[0]['trip_id']);
$trip = authorize_trip_access($tripId, $userId);
if (!$trip) {
    $tripId = (int) $userTrips[0]['trip_id'];
    $trip = authorize_trip_access($tripId, $userId);
}

// Fetch days & items
$daysStmt = $pdo->prepare('SELECT * FROM itinerary_days WHERE trip_id = ? ORDER BY day_number ASC');
$daysStmt->execute([$tripId]);
$days = $daysStmt->fetchAll();

$daysWithItems = [];
$itemStmt = $pdo->prepare('SELECT * FROM itinerary_items WHERE day_id = ? ORDER BY sort_order ASC, time ASC');
foreach ($days as $day) {
    $itemStmt->execute([(int) $day['day_id']]);
    $day['items'] = $itemStmt->fetchAll();
    $daysWithItems[] = $day;
}

// Destination base coordinates & nearby attractions
$baseLat = 20.5937;
$baseLng = 78.9629;
$nearbyAttractions = [];
if (!empty($trip['destination_id'])) {
    $dStmt = $pdo->prepare('SELECT latitude, longitude FROM destinations WHERE destination_id = ? LIMIT 1');
    $dStmt->execute([(int) $trip['destination_id']]);
    if ($dRow = $dStmt->fetch()) {
        $baseLat = (float) ($dRow['latitude'] ?? $baseLat);
        $baseLng = (float) ($dRow['longitude'] ?? $baseLng);
    }
    $aStmt = $pdo->prepare('SELECT * FROM attractions WHERE destination_id = ? ORDER BY attraction_id ASC');
    $aStmt->execute([(int) $trip['destination_id']]);
    $nearbyAttractions = $aStmt->fetchAll();
}

$routeAgent = new RouteAgent();
$routePlan = $routeAgent->buildRouteSequence($daysWithItems, ['base_lat' => $baseLat, 'base_lng' => $baseLng]);

$pageTitle = 'Interactive Route Map — TravelGenie';
$activeMenu = 'maps';
$useLeaflet = true;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="tg-workspace-shell">
  <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

  <main class="tg-workspace-main">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
      <div>
        <h2 class="mb-1">Interactive Map &amp; Route Explorer</h2>
        <p class="small text-muted mb-0">Explore ordered itinerary stops and nearby destination attractions.</p>
      </div>
      <div class="d-flex gap-2">
        <select class="form-select form-select-sm rounded-pill px-3" id="mapTripSwitcher" style="width:auto;">
          <?php foreach ($userTrips as $ut): ?>
            <option value="<?= (int) $ut['trip_id'] ?>" <?= (int) $ut['trip_id'] === $tripId ? 'selected' : '' ?>>
              <?= e($ut['title']) ?> (<?= e($ut['destination']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
        <a href="<?= e(base_url('itinerary/view.php?trip_id=' . $tripId)) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">Open Timeline</a>
      </div>
    </div>

    <div class="alert alert-light border rounded-4 small mb-4 d-flex align-items-center gap-2">
      <i class="bi bi-signpost-split text-tg-teal fs-5"></i>
      <div>
        <strong>Route Agent Notice:</strong> <?= e($routePlan['disclaimer']) ?>
      </div>
    </div>

    <div class="row g-4">
      <div class="col-lg-8">
        <div class="tg-card p-3">
          <div id="tripRouteMap" class="tg-map-box" style="height: 500px;"></div>
        </div>
      </div>

      <div class="col-lg-4">
        <div class="tg-card p-4 mb-4">
          <h5 class="mb-3">Ordered Route Stops (<?= (int) $routePlan['stop_count'] ?>)</h5>
          <?php if (empty($routePlan['stops'])): ?>
            <p class="small text-muted mb-0">No stops found in this itinerary yet.</p>
          <?php else: ?>
            <div class="d-flex flex-column gap-2" style="max-height: 290px; overflow-y: auto;">
              <?php foreach ($routePlan['stops'] as $stop): ?>
              <button type="button" class="btn btn-light border text-start rounded-4 p-2 tg-stop-focus"
                      data-lat="<?= e($stop['latitude']) ?>" data-lng="<?= e($stop['longitude']) ?>">
                <div class="d-flex justify-content-between align-items-center">
                  <span class="badge bg-tg-navy text-white rounded-pill">Stop <?= (int) $stop['sequence'] ?> &bull; Day <?= (int) $stop['day_number'] ?></span>
                  <small class="text-muted"><?= e(substr($stop['time'], 0, 5)) ?></small>
                </div>
                <div class="fw-semibold small mt-1"><?= e($stop['activity_name']) ?></div>
                <div class="text-muted" style="font-size:0.75rem;"><?= e($stop['place']) ?></div>
              </button>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <div class="tg-card p-4">
          <h6 class="mb-2">Nearby Curated Attractions</h6>
          <?php if (empty($nearbyAttractions)): ?>
            <p class="small text-muted mb-0">Add custom coordinates or pick a seeded destination to view nearby attractions.</p>
          <?php else: ?>
            <ul class="list-unstyled small mb-0 d-flex flex-column gap-2">
              <?php foreach ($nearbyAttractions as $na): ?>
              <li class="p-2 rounded-3 bg-light">
                <div class="fw-semibold"><?= e($na['name']) ?></div>
                <div class="text-muted" style="font-size:0.76rem;"><?= e($na['category']) ?> &bull; <?= e($na['best_time_slot']) ?></div>
              </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  document.getElementById('mapTripSwitcher')?.addEventListener('change', (e) => {
    window.location.href = '<?= e(base_url('trips/map.php')) ?>?trip_id=' + e.target.value;
  });

  if (typeof L !== 'undefined') {
    const stops = <?= json_encode($routePlan['stops']) ?>;
    const center = stops.length > 0 ? [stops[0].latitude, stops[0].longitude] : [<?= (float) $baseLat ?>, <?= (float) $baseLng ?>];
    const map = L.map('tripRouteMap').setView(center, 11);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    const coords = [];
    stops.forEach((s) => {
      coords.push([s.latitude, s.longitude]);
      L.marker([s.latitude, s.longitude]).addTo(map)
        .bindPopup('<strong>#' + s.sequence + ' (Day ' + s.day_number + ') ' + s.activity_name + '</strong><br><small>' + s.place + '</small>');
    });

    if (coords.length > 1) {
      const poly = L.polyline(coords, { color: '#1769AA', weight: 4, dashArray: '6, 8' }).addTo(map);
      map.fitBounds(poly.getBounds().pad(0.2));
    }

    document.querySelectorAll('.tg-stop-focus').forEach((btn) => {
      btn.addEventListener('click', () => {
        const lat = parseFloat(btn.dataset.lat);
        const lng = parseFloat(btn.dataset.lng);
        map.setView([lat, lng], 14, { animate: true });
      });
    });
  }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
