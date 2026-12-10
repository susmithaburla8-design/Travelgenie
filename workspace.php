<?php
/**
 * PAGE 11: Group Trip Collaboration Workspace
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../agents/group_agent.php';

$user = require_login();
$userId = (int) $user['user_id'];
$userEmail = strtolower((string) $user['email']);
$pdo = db();

// Handle POST actions (invitations, roles, member preferences)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'respond_invitation') {
        $invId = (int) ($_POST['invitation_id'] ?? 0);
        $decision = ($_POST['decision'] ?? '') === 'accept' ? 'accepted' : 'declined';

        $invStmt = $pdo->prepare(
            'SELECT * FROM group_invitations
             WHERE invitation_id = ? AND status = "pending" AND (invited_user_id = ? OR LOWER(invitee_email) = ?) LIMIT 1'
        );
        $invStmt->execute([$invId, $userId, $userEmail]);
        $inv = $invStmt->fetch();

        if ($inv) {
            $pdo->beginTransaction();
            try {
                $pdo->prepare('UPDATE group_invitations SET status = ?, invited_user_id = ?, responded_at = NOW() WHERE invitation_id = ?')
                    ->execute([$decision, $userId, $invId]);

                if ($decision === 'accepted') {
                    $pdo->prepare('INSERT INTO group_members (trip_id, user_id, role) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE role = VALUES(role)')
                        ->execute([(int) $inv['trip_id'], $userId, $inv['role']]);
                    $pdo->prepare('UPDATE trips SET is_group_trip = 1 WHERE trip_id = ?')->execute([(int) $inv['trip_id']]);
                    log_activity($userId, 'group_invite_accepted', 'trip', (int) $inv['trip_id'], 'Joined group trip via invitation');
                }
                $pdo->commit();
                set_flash('success', $decision === 'accepted' ? 'You have joined the group trip!' : 'Invitation declined.');
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                set_flash('danger', 'Could not update invitation.');
            }
        }
        redirect(base_url('group/workspace.php'));
    }

    $tripId = (int) ($_POST['trip_id'] ?? 0);
    $tripAuth = authorize_trip_access($tripId, $userId);
    if (!$tripAuth) {
        set_flash('danger', 'Unauthorised group trip access.');
        redirect(base_url('group/workspace.php'));
    }
    $isOrganiser = in_array($tripAuth['user_access_role'], ['owner', 'organiser'], true);

    if ($action === 'send_invite' && $isOrganiser) {
        $inviteEmail = strtolower(sanitize_text($_POST['invitee_email'] ?? '', 190));
        $role = ($_POST['role'] ?? 'member') === 'organiser' ? 'organiser' : 'member';
        $msg = sanitize_text($_POST['message'] ?? '', 300);

        if (!filter_var($inviteEmail, FILTER_VALIDATE_EMAIL)) {
            set_flash('danger', 'Please enter a valid companion email address.');
        } elseif ($inviteEmail === $userEmail) {
            set_flash('warning', 'You are already part of this trip.');
        } else {
            // Ensure trip is flagged as group trip and owner is in group_members
            $pdo->prepare('UPDATE trips SET is_group_trip = 1 WHERE trip_id = ?')->execute([$tripId]);
            $pdo->prepare('INSERT IGNORE INTO group_members (trip_id, user_id, role) VALUES (?, ?, "organiser")')
                ->execute([$tripId, (int) $tripAuth['user_id']]);

            $uFind = $pdo->prepare('SELECT user_id FROM users WHERE LOWER(email) = ? LIMIT 1');
            $uFind->execute([$inviteEmail]);
            $invitedUserId = $uFind->fetchColumn() ?: null;

            $token = bin2hex(random_bytes(16));
            $pdo->prepare(
                'INSERT INTO group_invitations (trip_id, invited_by_user_id, invited_user_id, invitee_email, role, status, invite_token, message)
                 VALUES (?, ?, ?, ?, ?, "pending", ?, ?)'
            )->execute([$tripId, $userId, $invitedUserId, $inviteEmail, $role, $token, $msg !== '' ? $msg : null]);

            log_activity($userId, 'group_invite_sent', 'trip', $tripId, 'Invited ' . $inviteEmail . ' as ' . $role);
            set_flash('success', 'Invitation recorded for ' . $inviteEmail . '.');
        }
        redirect(base_url('group/workspace.php?trip_id=' . $tripId));
    }

    if ($action === 'update_member_role' && $isOrganiser) {
        $targetUserId = (int) ($_POST['member_user_id'] ?? 0);
        $newRole = ($_POST['role'] ?? 'member') === 'organiser' ? 'organiser' : 'member';
        if ($targetUserId !== (int) $tripAuth['user_id']) {
            $pdo->prepare('UPDATE group_members SET role = ? WHERE trip_id = ? AND user_id = ?')
                ->execute([$newRole, $tripId, $targetUserId]);
            set_flash('success', 'Member role updated.');
        }
        redirect(base_url('group/workspace.php?trip_id=' . $tripId));
    }

    if ($action === 'remove_member' && $isOrganiser) {
        $targetUserId = (int) ($_POST['member_user_id'] ?? 0);
        if ($targetUserId !== (int) $tripAuth['user_id']) {
            $pdo->prepare('DELETE FROM group_members WHERE trip_id = ? AND user_id = ?')->execute([$tripId, $targetUserId]);
            set_flash('info', 'Member removed from group.');
        }
        redirect(base_url('group/workspace.php?trip_id=' . $tripId));
    }

    if ($action === 'revoke_invite' && $isOrganiser) {
        $invId = (int) ($_POST['invitation_id'] ?? 0);
        $pdo->prepare('UPDATE group_invitations SET status = "revoked" WHERE invitation_id = ? AND trip_id = ?')->execute([$invId, $tripId]);
        set_flash('info', 'Invitation revoked.');
        redirect(base_url('group/workspace.php?trip_id=' . $tripId));
    }

    if ($action === 'save_my_preferences') {
        $selected = array_values(array_intersect(all_travel_interests(), $_POST['interests'] ?? []));
        $pace = in_array($_POST['preferred_pace'] ?? '', ['Relaxed', 'Balanced', 'Fast-paced'], true) ? $_POST['preferred_pace'] : 'Balanced';
        $notes = sanitize_text($_POST['dietary_or_access_notes'] ?? '', 255);

        $pdo->prepare(
            'INSERT INTO trip_preferences (trip_id, user_id, interests_json, preferred_pace, dietary_or_access_notes)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE interests_json = VALUES(interests_json), preferred_pace = VALUES(preferred_pace), dietary_or_access_notes = VALUES(dietary_or_access_notes)'
        )->execute([$tripId, $userId, json_encode($selected), $pace, $notes !== '' ? $notes : null]);

        set_flash('success', 'Your shared trip preferences have been updated.');
        redirect(base_url('group/workspace.php?trip_id=' . $tripId));
    }
}

// Fetch incoming pending invitations for this user
$pendingStmt = $pdo->prepare(
    'SELECT gi.*, t.title AS trip_title, t.destination, t.start_date, t.end_date, u.name AS inviter_name
     FROM group_invitations gi
     INNER JOIN trips t ON t.trip_id = gi.trip_id
     INNER JOIN users u ON u.user_id = gi.invited_by_user_id
     WHERE gi.status = "pending" AND (gi.invited_user_id = ? OR LOWER(gi.invitee_email) = ?)
     ORDER BY gi.created_at DESC'
);
$pendingStmt->execute([$userId, $userEmail]);
$incomingInvitations = $pendingStmt->fetchAll();

// Fetch accessible trips
$tripsStmt = $pdo->prepare(
    'SELECT DISTINCT t.*, CASE WHEN t.user_id = ? THEN "owner" ELSE gm.role END AS access_role
     FROM trips t
     LEFT JOIN group_members gm ON gm.trip_id = t.trip_id AND gm.user_id = ?
     WHERE t.user_id = ? OR gm.user_id = ?
     ORDER BY t.is_group_trip DESC, t.start_date ASC'
);
$tripsStmt->execute([$userId, $userId, $userId, $userId]);
$accessibleTrips = $tripsStmt->fetchAll();

$tripId = (int) ($_GET['trip_id'] ?? ($accessibleTrips[0]['trip_id'] ?? 0));
$activeTrip = $tripId > 0 ? authorize_trip_access($tripId, $userId) : null;

$groupSummary = ['members' => [], 'invitations' => [], 'shared_interests' => []];
$sharedBudget = null;
$sharedPreferences = [];
$myPref = ['interests' => [], 'preferred_pace' => 'Balanced', 'dietary_or_access_notes' => ''];

if ($activeTrip) {
    $groupAgent = new GroupAgent();
    $groupSummary = $groupAgent->getGroupSummary($pdo, $tripId);

    $bStmt = $pdo->prepare('SELECT * FROM budgets WHERE trip_id = ? LIMIT 1');
    $bStmt->execute([$tripId]);
    $sharedBudget = $bStmt->fetch();

    $pStmt = $pdo->prepare(
        'SELECT tp.*, u.name FROM trip_preferences tp
         INNER JOIN users u ON u.user_id = tp.user_id
         WHERE tp.trip_id = ?'
    );
    $pStmt->execute([$tripId]);
    $sharedPreferences = $pStmt->fetchAll();

    foreach ($sharedPreferences as $sp) {
        if ((int) $sp['user_id'] === $userId) {
            $myPref['interests'] = json_decode((string) $sp['interests_json'], true) ?: [];
            $myPref['preferred_pace'] = $sp['preferred_pace'];
            $myPref['dietary_or_access_notes'] = $sp['dietary_or_access_notes'] ?? '';
        }
    }
}

$pageTitle = 'Group Trip Workspace — TravelGenie';
$activeMenu = 'group';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="tg-workspace-shell">
  <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

  <main class="tg-workspace-main">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
      <div>
        <h2 class="mb-1">Group Trip Workspace</h2>
        <p class="small text-muted mb-0">Coordinate invitations, organiser/member roles, shared preferences, and group budgets.</p>
      </div>
      <?php if (!empty($accessibleTrips)): ?>
      <select class="form-select form-select-sm rounded-pill px-3" id="groupTripSwitcher" style="width:auto;">
        <?php foreach ($accessibleTrips as $at): ?>
          <option value="<?= (int) $at['trip_id'] ?>" <?= (int) $at['trip_id'] === $tripId ? 'selected' : '' ?>>
            <?= e($at['title']) ?> (<?= e(ucfirst($at['access_role'])) ?>)
          </option>
        <?php endforeach; ?>
      </select>
      <?php endif; ?>
    </div>

    <!-- Incoming Invitations -->
    <?php if (!empty($incomingInvitations)): ?>
    <div class="tg-card p-4 mb-4 border-primary border-opacity-25">
      <h5 class="mb-3"><i class="bi bi-envelope-paper text-tg-ocean me-2"></i>Pending Group Invitations</h5>
      <div class="d-flex flex-column gap-3">
        <?php foreach ($incomingInvitations as $inv): ?>
        <div class="p-3 rounded-4 bg-light d-flex flex-wrap justify-content-between align-items-center gap-3">
          <div>
            <div class="fw-semibold"><?= e($inv['trip_title']) ?> (<?= e($inv['destination']) ?>)</div>
            <div class="small text-muted">
              Invited by <strong><?= e($inv['inviter_name']) ?></strong> as <span class="badge bg-info-subtle text-dark"><?= e(ucfirst($inv['role'])) ?></span>
              &bull; <?= e($inv['start_date']) ?> to <?= e($inv['end_date']) ?>
            </div>
            <?php if (!empty($inv['message'])): ?>
              <div class="small fst-italic text-muted mt-1">"<?= e($inv['message']) ?>"</div>
            <?php endif; ?>
          </div>
          <div class="d-flex gap-2">
            <form method="POST" action="<?= e(base_url('group/workspace.php')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="respond_invitation">
              <input type="hidden" name="invitation_id" value="<?= (int) $inv['invitation_id'] ?>">
              <input type="hidden" name="decision" value="accept">
              <button type="submit" class="btn btn-sm btn-tg-primary rounded-pill px-3">Accept</button>
            </form>
            <form method="POST" action="<?= e(base_url('group/workspace.php')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="respond_invitation">
              <input type="hidden" name="invitation_id" value="<?= (int) $inv['invitation_id'] ?>">
              <input type="hidden" name="decision" value="decline">
              <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">Decline</button>
            </form>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <?php if (!$activeTrip): ?>
      <div class="tg-card p-5 text-center">
        <i class="bi bi-people fs-1 text-muted opacity-50 d-block mb-2"></i>
        <h5>No Trips Available</h5>
        <p class="small text-muted mb-3">Create a trip first to invite companions and collaborate.</p>
        <a href="<?= e(base_url('trips/create.php')) ?>" class="btn btn-tg-primary rounded-pill px-4">Create Trip</a>
      </div>
    <?php else:
      $isOrganiser = in_array($activeTrip['user_access_role'], ['owner', 'organiser'], true);
    ?>
      <div class="row g-4">
        <!-- Left: Members & Invitations -->
        <div class="col-lg-7 d-flex flex-column gap-4">
          <div class="tg-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <div>
                <h5 class="mb-0"><?= e($activeTrip['title']) ?> — Members</h5>
                <small class="text-muted">Your role: <strong><?= e(ucfirst($activeTrip['user_access_role'])) ?></strong></small>
              </div>
              <div class="d-flex gap-2">
                <a href="<?= e(base_url('itinerary/view.php?trip_id=' . $tripId)) ?>" class="btn btn-sm btn-outline-primary rounded-pill">Shared Itinerary</a>
                <a href="<?= e(base_url('budget/index.php?trip_id=' . $tripId)) ?>" class="btn btn-sm btn-outline-secondary rounded-pill">Shared Budget</a>
              </div>
            </div>

            <?php if (empty($groupSummary['members'])): ?>
              <p class="small text-muted mb-0">Only you are on this trip right now. Send an invitation below to start a group trip!</p>
            <?php else: ?>
              <div class="d-flex flex-column gap-2">
                <?php foreach ($groupSummary['members'] as $m):
                  $isTripCreator = ((int) $m['user_id'] === (int) $activeTrip['user_id']);
                ?>
                <div class="p-3 rounded-4 bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
                  <div>
                    <div class="fw-semibold small"><?= e($m['name']) ?> <?= $isTripCreator ? '<span class="badge bg-dark rounded-pill ms-1">Creator</span>' : '' ?></div>
                    <div class="text-muted" style="font-size:0.78rem;"><?= e($m['email']) ?></div>
                  </div>
                  <div class="d-flex align-items-center gap-2">
                    <?php if ($isOrganiser && !$isTripCreator): ?>
                      <form method="POST" action="<?= e(base_url('group/workspace.php')) ?>" class="d-flex gap-1">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update_member_role">
                        <input type="hidden" name="trip_id" value="<?= $tripId ?>">
                        <input type="hidden" name="member_user_id" value="<?= (int) $m['user_id'] ?>">
                        <select name="role" class="form-select form-select-sm rounded-pill" onchange="this.form.submit()">
                          <option value="organiser" <?= $m['role'] === 'organiser' ? 'selected' : '' ?>>Organiser</option>
                          <option value="member" <?= $m['role'] === 'member' ? 'selected' : '' ?>>Member</option>
                        </select>
                      </form>
                      <form method="POST" action="<?= e(base_url('group/workspace.php')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="remove_member">
                        <input type="hidden" name="trip_id" value="<?= $tripId ?>">
                        <input type="hidden" name="member_user_id" value="<?= (int) $m['user_id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill" data-confirm="Remove this member from the trip?">
                          <i class="bi bi-x-lg"></i>
                        </button>
                      </form>
                    <?php else: ?>
                      <span class="badge bg-primary-subtle text-primary rounded-pill px-3"><?= e(ucfirst($m['role'])) ?></span>
                    <?php endif; ?>
                  </div>
                </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>

          <?php if ($isOrganiser): ?>
          <!-- Invite Form -->
          <div class="tg-card p-4">
            <h5 class="mb-3">Invite Travel Companion</h5>
            <form method="POST" action="<?= e(base_url('group/workspace.php')) ?>" class="row g-2">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="send_invite">
              <input type="hidden" name="trip_id" value="<?= $tripId ?>">
              <div class="col-md-6">
                <input type="email" class="form-control rounded-3" name="invitee_email" required placeholder="companion@example.com">
              </div>
              <div class="col-md-3">
                <select name="role" class="form-select rounded-3">
                  <option value="member">Member</option>
                  <option value="organiser">Organiser</option>
                </select>
              </div>
              <div class="col-md-3 d-grid">
                <button type="submit" class="btn btn-tg-primary rounded-3">Send Invite</button>
              </div>
              <div class="col-12">
                <input type="text" class="form-control form-control-sm rounded-3" name="message" placeholder="Optional personal note...">
              </div>
            </form>

            <?php if (!empty($groupSummary['invitations'])): ?>
              <hr class="my-4">
              <h6 class="small fw-semibold text-muted mb-2">Sent Invitations</h6>
              <div class="d-flex flex-column gap-2 small">
                <?php foreach ($groupSummary['invitations'] as $sent): ?>
                <div class="d-flex justify-content-between align-items-center p-2 rounded-3 bg-light">
                  <div>
                    <strong><?= e($sent['invitee_email']) ?></strong>
                    <span class="text-muted"> &bull; <?= e(ucfirst($sent['role'])) ?></span>
                  </div>
                  <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-secondary-subtle text-dark rounded-pill"><?= e(ucfirst($sent['status'])) ?></span>
                    <?php if ($sent['status'] === 'pending'): ?>
                    <form method="POST" action="<?= e(base_url('group/workspace.php')) ?>">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="revoke_invite">
                      <input type="hidden" name="trip_id" value="<?= $tripId ?>">
                      <input type="hidden" name="invitation_id" value="<?= (int) $sent['invitation_id'] ?>">
                      <button type="submit" class="btn btn-sm btn-link text-danger p-0 text-decoration-none">Revoke</button>
                    </form>
                    <?php endif; ?>
                  </div>
                </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
          <?php endif; ?>
        </div>

        <!-- Right: Shared Preferences & Shared Budget -->
        <div class="col-lg-5 d-flex flex-column gap-4">
          <div class="tg-card p-4">
            <h5 class="mb-2">Shared Budget Snapshot</h5>
            <?php if ($sharedBudget): ?>
              <div class="p-3 rounded-4 bg-light mb-2 d-flex justify-content-between">
                <span class="small text-muted">Total Group Budget</span>
                <strong><?= e(format_currency((float) $sharedBudget['total'], $sharedBudget['currency'])) ?></strong>
              </div>
              <div class="p-3 rounded-4 bg-light d-flex justify-content-between">
                <span class="small text-muted">Per-Person Estimate</span>
                <strong class="text-tg-ocean"><?= e(format_currency((float) $sharedBudget['per_person_budget'], $sharedBudget['currency'])) ?></strong>
              </div>
            <?php else: ?>
              <p class="small text-muted mb-0">No budget configured yet.</p>
            <?php endif; ?>
          </div>

          <div class="tg-card p-4">
            <h5 class="mb-3">Share Your Trip Preferences</h5>
            <form method="POST" action="<?= e(base_url('group/workspace.php')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="save_my_preferences">
              <input type="hidden" name="trip_id" value="<?= $tripId ?>">

              <div class="mb-3">
                <label class="form-label small fw-semibold">Preferred Pace</label>
                <select name="preferred_pace" class="form-select form-select-sm rounded-3">
                  <?php foreach (['Relaxed', 'Balanced', 'Fast-paced'] as $pc): ?>
                    <option value="<?= e($pc) ?>" <?= $myPref['preferred_pace'] === $pc ? 'selected' : '' ?>><?= e($pc) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="mb-3">
                <label class="form-label small fw-semibold d-block">Interests</label>
                <div class="d-flex flex-wrap gap-1">
                  <?php foreach (all_travel_interests() as $idx => $int):
                    $chk = in_array($int, $myPref['interests'], true);
                  ?>
                  <div class="tg-interest-chip">
                    <input type="checkbox" id="grpInt<?= $idx ?>" name="interests[]" value="<?= e($int) ?>" <?= $chk ? 'checked' : '' ?>>
                    <label for="grpInt<?= $idx ?>" class="py-1 px-2" style="font-size:0.76rem;"><?= e($int) ?></label>
                  </div>
                  <?php endforeach; ?>
                </div>
              </div>

              <div class="mb-3">
                <label class="form-label small fw-semibold">Dietary / Accessibility Notes</label>
                <input type="text" class="form-control form-control-sm rounded-3" name="dietary_or_access_notes" value="<?= e($myPref['dietary_or_access_notes']) ?>" placeholder="Vegetarian, step-free access, etc.">
              </div>

              <button type="submit" class="btn btn-sm btn-tg-navy rounded-pill px-4">Update My Preferences</button>
            </form>

            <?php if (!empty($sharedPreferences)): ?>
              <hr class="my-3">
              <h6 class="small fw-semibold text-muted">Group Member Preferences</h6>
              <?php foreach ($sharedPreferences as $sp):
                $ints = json_decode((string) $sp['interests_json'], true) ?: [];
              ?>
              <div class="p-2 rounded-3 bg-light mb-2 small">
                <strong><?= e($sp['name']) ?></strong> (<?= e($sp['preferred_pace']) ?>)
                <div class="text-muted" style="font-size:0.75rem;"><?= e(implode(', ', $ints)) ?></div>
              </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </main>
</div>

<script>
document.getElementById('groupTripSwitcher')?.addEventListener('change', (e) => {
  window.location.href = '<?= e(base_url('group/workspace.php')) ?>?trip_id=' + e.target.value;
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
