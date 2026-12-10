<?php
/**
 * PAGE 7: Smart Itinerary Generator & Interactive Day-Wise Timeline
 */

require_once __DIR__ . '/../includes/auth.php';
$user = require_login();
$userId = (int) $user['user_id'];
$pdo = db();

$tripId = (int) ($_GET['trip_id'] ?? 0);
if ($tripId <= 0) {
    $latestStmt = $pdo->prepare('SELECT trip_id FROM trips WHERE user_id = ? ORDER BY start_date ASC, created_at DESC LIMIT 1');
    $latestStmt->execute([$userId]);
    $tripId = (int) ($latestStmt->fetchColumn() ?: 0);
}

$trip = $tripId > 0 ? authorize_trip_access($tripId, $userId) : null;
if (!$trip) {
    set_flash('info', 'Select or create a trip to view its smart itinerary.');
    redirect(base_url('trips/create.php'));
}

$canEdit = in_array($trip['user_access_role'], ['owner', 'organiser'], true);

// Budget currency
$bStmt = $pdo->prepare('SELECT currency FROM budgets WHERE trip_id = ? LIMIT 1');
$bStmt->execute([$tripId]);
$currency = $bStmt->fetchColumn() ?: 'INR';

// Days & items
$daysStmt = $pdo->prepare('SELECT * FROM itinerary_days WHERE trip_id = ? ORDER BY day_number ASC');
$daysStmt->execute([$tripId]);
$days = $daysStmt->fetchAll();

$itemsByDay = [];
$itemStmt = $pdo->prepare('SELECT * FROM itinerary_items WHERE day_id = ? ORDER BY sort_order ASC, time ASC, item_id ASC');
foreach ($days as $day) {
    $itemStmt->execute([(int) $day['day_id']]);
    $itemsByDay[(int) $day['day_id']] = $itemStmt->fetchAll();
}

$pageTitle = $trip['title'] . ' — Smart Itinerary';
$activeMenu = 'trips';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="tg-workspace-shell">
  <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

  <main class="tg-workspace-main">
    <!-- Top Trip Header -->
    <div class="tg-card p-4 mb-4">
      <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div>
          <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
            <span class="badge bg-primary-subtle text-primary rounded-pill px-3"><?= e($trip['status']) ?></span>
            <span class="badge bg-warning-subtle text-dark rounded-pill px-3">Illustrative / Editable Plan</span>
            <span class="badge bg-light text-dark border rounded-pill px-3"><?= e($trip['travel_pace']) ?> Pace</span>
          </div>
          <h2 class="mb-1"><?= e($trip['title']) ?></h2>
          <p class="small text-muted mb-0">
            <i class="bi bi-geo-alt me-1"></i><?= e($trip['destination']) ?>, <?= e($trip['country']) ?>
            &bull; <?= e($trip['start_date']) ?> to <?= e($trip['end_date']) ?> (<?= count($days) ?> Days)
            &bull; <?= (int) $trip['travellers_count'] ?> Travellers
          </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
          <a href="<?= e(base_url('budget/index.php?trip_id=' . $tripId)) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
            <i class="bi bi-wallet2 me-1"></i> Budget Planner
          </a>
          <a href="<?= e(base_url('trips/map.php?trip_id=' . $tripId)) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
            <i class="bi bi-map me-1"></i> Route Map
          </a>
          <a href="<?= e(base_url('group/workspace.php?trip_id=' . $tripId)) ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
            <i class="bi bi-people me-1"></i> Group
          </a>
          <?php if ($canEdit): ?>
            <button type="button" class="btn btn-sm btn-tg-navy rounded-pill px-3" id="addDayBtn">
              <i class="bi bi-calendar-plus me-1"></i> Add Day
            </button>
            <button type="button" class="btn btn-sm btn-tg-gold rounded-pill px-3" id="regenBtn">
              <i class="bi bi-arrow-repeat me-1"></i> Regenerate Suggestions
            </button>
          <?php endif; ?>
        </div>
      </div>

      <?php if (!empty($trip['ai_summary'])): ?>
      <div class="mt-3 p-3 rounded-4 bg-light small text-muted">
        <i class="bi bi-stars text-tg-teal me-1"></i> <?= e($trip['ai_summary']) ?>
      </div>
      <?php endif; ?>
    </div>

    <!-- Day Selector Pills -->
    <ul class="nav nav-pills gap-2 mb-4" id="dayTabs" role="tablist">
      <?php foreach ($days as $idx => $day): ?>
      <li class="nav-item" role="presentation">
        <button class="nav-link rounded-pill px-4 <?= $idx === 0 ? 'active' : 'bg-white border text-dark' ?>"
                id="tab-day-<?= (int) $day['day_id'] ?>"
                data-bs-toggle="pill"
                data-bs-target="#pane-day-<?= (int) $day['day_id'] ?>"
                type="button" role="tab">
          Day <?= (int) $day['day_number'] ?> &bull; <?= e(date('M d', strtotime($day['date']))) ?>
        </button>
      </li>
      <?php endforeach; ?>
    </ul>

    <!-- Day Panes -->
    <div class="tab-content">
      <?php foreach ($days as $idx => $day):
        $dayItems = $itemsByDay[(int) $day['day_id']] ?? [];
      ?>
      <div class="tab-pane fade <?= $idx === 0 ? 'show active' : '' ?>" id="pane-day-<?= (int) $day['day_id'] ?>" role="tabpanel">
        <div class="tg-card p-4">
          <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2 pb-3 border-bottom">
            <div>
              <h4 class="mb-0">Day <?= (int) $day['day_number'] ?> – <?= e($day['title']) ?></h4>
              <span class="small text-muted"><?= e(date('l, F j, Y', strtotime($day['date']))) ?></span>
            </div>
            <?php if ($canEdit): ?>
            <button type="button" class="btn btn-sm btn-tg-primary rounded-pill px-3 tg-add-item-btn" data-day-id="<?= (int) $day['day_id'] ?>">
              <i class="bi bi-plus-lg me-1"></i> Add Activity
            </button>
            <?php endif; ?>
          </div>

          <?php if (empty($dayItems)): ?>
            <div class="text-center py-4 text-muted">
              <p class="small mb-2">No activities scheduled for this day yet.</p>
              <?php if ($canEdit): ?>
              <button type="button" class="btn btn-sm btn-outline-primary rounded-pill tg-add-item-btn" data-day-id="<?= (int) $day['day_id'] ?>">Add First Activity</button>
              <?php endif; ?>
            </div>
          <?php else: ?>
            <div class="tg-timeline">
              <?php foreach ($dayItems as $item): ?>
              <div class="tg-timeline-item">
                <span class="tg-timeline-dot"></span>
                <div class="p-3 rounded-4 border bg-white shadow-sm">
                  <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                    <div>
                      <span class="badge bg-info-subtle text-dark rounded-pill me-1">
                        <?= e(substr($item['time'], 0, 5)) ?><?= !empty($item['end_time']) ? ' – ' . e(substr($item['end_time'], 0, 5)) : '' ?>
                      </span>
                      <span class="badge bg-light text-tg-ocean border rounded-pill"><?= e($item['category']) ?></span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                      <span class="small fw-semibold text-tg-navy">
                        Est. <?= e(format_currency((float) $item['estimated_cost'], $currency)) ?>
                      </span>
                      <?php if ($canEdit): ?>
                        <div class="btn-group btn-group-sm">
                          <button type="button" class="btn btn-light tg-move-btn" data-item-id="<?= (int) $item['item_id'] ?>" data-dir="up" title="Move Up"><i class="bi bi-arrow-up"></i></button>
                          <button type="button" class="btn btn-light tg-move-btn" data-item-id="<?= (int) $item['item_id'] ?>" data-dir="down" title="Move Down"><i class="bi bi-arrow-down"></i></button>
                          <button type="button" class="btn btn-light tg-edit-item-btn"
                                  data-item='<?= e(json_encode($item)) ?>' title="Edit"><i class="bi bi-pencil"></i></button>
                          <button type="button" class="btn btn-light text-danger tg-del-item-btn" data-item-id="<?= (int) $item['item_id'] ?>" title="Delete"><i class="bi bi-trash"></i></button>
                        </div>
                      <?php endif; ?>
                    </div>
                  </div>
                  <h6 class="mb-1"><?= e($item['activity_name']) ?></h6>
                  <div class="small text-muted mb-1">
                    <i class="bi bi-geo-alt me-1 text-tg-teal"></i><?= e($item['place']) ?>
                    &bull; <i class="bi bi-clock ms-1 me-1"></i><?= (int) $item['estimated_duration_mins'] ?> mins
                  </div>
                  <?php if (!empty($item['notes'])): ?>
                    <p class="small text-muted mb-0 mt-2 pt-2 border-top"><?= e($item['notes']) ?></p>
                  <?php endif; ?>
                </div>
              </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </main>
</div>

<!-- Add / Edit Activity Modal -->
<div class="modal fade" id="itemModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content rounded-4 border-0 shadow-lg">
      <div class="modal-header border-bottom">
        <h5 class="modal-title" id="itemModalTitle">Add Activity</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="itemModalForm">
        <div class="modal-body">
          <input type="hidden" id="modalAction" value="add_item">
          <input type="hidden" id="modalDayId" value="">
          <input type="hidden" id="modalItemId" value="">

          <div class="mb-3">
            <label class="form-label small fw-semibold">Activity Name *</label>
            <input type="text" class="form-control rounded-3" id="mActivityName" required>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Place / Venue *</label>
            <input type="text" class="form-control rounded-3" id="mPlace" required>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label small fw-semibold">Start Time</label>
              <input type="time" class="form-control rounded-3" id="mTime" value="10:00" required>
            </div>
            <div class="col-6">
              <label class="form-label small fw-semibold">End Time</label>
              <input type="time" class="form-control rounded-3" id="mEndTime" value="12:00">
            </div>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-4">
              <label class="form-label small fw-semibold">Duration (mins)</label>
              <input type="number" class="form-control rounded-3" id="mDuration" value="120" min="15" max="720">
            </div>
            <div class="col-4">
              <label class="form-label small fw-semibold">Category</label>
              <select class="form-select rounded-3" id="mCategory">
                <option>Sightseeing</option>
                <option>Adventure</option>
                <option>Food &amp; Dining</option>
                <option>Culture &amp; Heritage</option>
                <option>Relaxation</option>
                <option>Shopping</option>
                <option>Arrival &amp; Transit</option>
              </select>
            </div>
            <div class="col-4">
              <label class="form-label small fw-semibold">Est. Cost (<?= e($currency) ?>)</label>
              <input type="number" class="form-control rounded-3" id="mCost" value="0" min="0" step="10">
            </div>
          </div>
          <div class="mb-0">
            <label class="form-label small fw-semibold">Notes</label>
            <textarea class="form-control rounded-3" id="mNotes" rows="2"></textarea>
          </div>
        </div>
        <div class="modal-footer border-top">
          <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-tg-primary rounded-pill px-4">Save Activity</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const tripId = <?= $tripId ?>;
  const modalEl = document.getElementById('itemModal');
  const modal = modalEl && typeof bootstrap !== 'undefined' ? new bootstrap.Modal(modalEl) : null;

  document.querySelectorAll('.tg-add-item-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.getElementById('itemModalTitle').textContent = 'Add Itinerary Activity';
      document.getElementById('modalAction').value = 'add_item';
      document.getElementById('modalDayId').value = btn.dataset.dayId;
      document.getElementById('modalItemId').value = '';
      document.getElementById('mActivityName').value = '';
      document.getElementById('mPlace').value = '';
      document.getElementById('mTime').value = '10:00';
      document.getElementById('mEndTime').value = '12:00';
      document.getElementById('mDuration').value = '120';
      document.getElementById('mCost').value = '0';
      document.getElementById('mNotes').value = '';
      modal && modal.show();
    });
  });

  document.querySelectorAll('.tg-edit-item-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      const item = JSON.parse(btn.dataset.item);
      document.getElementById('itemModalTitle').textContent = 'Edit Activity';
      document.getElementById('modalAction').value = 'update_item';
      document.getElementById('modalItemId').value = item.item_id;
      document.getElementById('mActivityName').value = item.activity_name || '';
      document.getElementById('mPlace').value = item.place || '';
      document.getElementById('mTime').value = (item.time || '10:00:00').slice(0, 5);
      document.getElementById('mEndTime').value = item.end_time ? item.end_time.slice(0, 5) : '';
      document.getElementById('mDuration').value = item.estimated_duration_mins || 90;
      document.getElementById('mCategory').value = item.category || 'Sightseeing';
      document.getElementById('mCost').value = item.estimated_cost || 0;
      document.getElementById('mNotes').value = item.notes || '';
      modal && modal.show();
    });
  });

  document.getElementById('itemModalForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const action = document.getElementById('modalAction').value;
    const body = {
      action,
      trip_id: tripId,
      day_id: parseInt(document.getElementById('modalDayId').value || '0', 10),
      item_id: parseInt(document.getElementById('modalItemId').value || '0', 10),
      activity_name: document.getElementById('mActivityName').value.trim(),
      place: document.getElementById('mPlace').value.trim(),
      time: document.getElementById('mTime').value + ':00',
      end_time: document.getElementById('mEndTime').value ? document.getElementById('mEndTime').value + ':00' : '',
      estimated_duration_mins: parseInt(document.getElementById('mDuration').value || '90', 10),
      category: document.getElementById('mCategory').value,
      estimated_cost: parseFloat(document.getElementById('mCost').value || '0'),
      notes: document.getElementById('mNotes').value.trim()
    };
    try {
      await TravelGenie.apiFetch('api/itinerary.php', { method: 'POST', body: JSON.stringify(body) });
      location.reload();
    } catch (err) {
      TravelGenie.toast(err.message, 'danger');
    }
  });

  document.querySelectorAll('.tg-del-item-btn').forEach((btn) => {
    btn.addEventListener('click', async () => {
      if (!confirm('Remove this activity from your itinerary?')) return;
      try {
        await TravelGenie.apiFetch('api/itinerary.php', {
          method: 'POST',
          body: JSON.stringify({ action: 'delete_item', trip_id: tripId, item_id: parseInt(btn.dataset.itemId, 10) })
        });
        location.reload();
      } catch (err) {
        TravelGenie.toast(err.message, 'danger');
      }
    });
  });

  document.querySelectorAll('.tg-move-btn').forEach((btn) => {
    btn.addEventListener('click', async () => {
      try {
        await TravelGenie.apiFetch('api/itinerary.php', {
          method: 'POST',
          body: JSON.stringify({
            action: 'move_item',
            trip_id: tripId,
            item_id: parseInt(btn.dataset.itemId, 10),
            direction: btn.dataset.dir
          })
        });
        location.reload();
      } catch (err) {
        TravelGenie.toast(err.message, 'danger');
      }
    });
  });

  document.getElementById('addDayBtn')?.addEventListener('click', async () => {
    try {
      await TravelGenie.apiFetch('api/itinerary.php', {
        method: 'POST',
        body: JSON.stringify({ action: 'add_day', trip_id: tripId })
      });
      location.reload();
    } catch (err) {
      TravelGenie.toast(err.message, 'danger');
    }
  });

  document.getElementById('regenBtn')?.addEventListener('click', async () => {
    if (!confirm('Regenerate suggested itinerary days and activities for this trip? Existing day items will be replaced.')) return;
    try {
      await TravelGenie.apiFetch('api/itinerary.php', {
        method: 'POST',
        body: JSON.stringify({ action: 'regenerate', trip_id: tripId })
      });
      location.reload();
    } catch (err) {
      TravelGenie.toast(err.message, 'danger');
    }
  });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
