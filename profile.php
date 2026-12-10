<?php
/**
 * PAGE 13: User Profile & Settings
 */

require_once __DIR__ . '/includes/auth.php';
$user = require_login();

$errors = [];
$allInterests = all_travel_interests();
$userInterests = json_decode((string) ($user['travel_interests'] ?? '[]'), true);
if (!is_array($userInterests)) {
    $userInterests = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = $_POST['action'] ?? 'update_profile';

    if ($action === 'update_profile') {
        $name = sanitize_text($_POST['name'] ?? '', 120);
        $email = strtolower(sanitize_text($_POST['email'] ?? '', 190));
        $phone = sanitize_text($_POST['phone'] ?? '', 30);
        $currency = strtoupper(sanitize_text($_POST['preferred_currency'] ?? 'INR', 10));
        $style = sanitize_text($_POST['preferred_travel_style'] ?? 'Standard', 20);
        $selectedInterests = array_values(array_intersect($allInterests, $_POST['interests'] ?? []));

        if (mb_strlen($name) < 2) {
            $errors[] = 'Name must be at least 2 characters.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please provide a valid email address.';
        }
        if (!array_key_exists($currency, supported_currencies())) {
            $currency = 'INR';
        }
        if (!in_array($style, ['Budget', 'Standard', 'Premium', 'Luxury'], true)) {
            $style = 'Standard';
        }

        // Check email uniqueness if changed
        if (empty($errors) && $email !== $user['email']) {
            $chk = db()->prepare('SELECT user_id FROM users WHERE email = ? AND user_id != ? LIMIT 1');
            $chk->execute([$email, (int) $user['user_id']]);
            if ($chk->fetch()) {
                $errors[] = 'That email address is already registered to another account.';
            }
        }

        // Handle secure optional profile image upload
        $profileImagePath = $user['profile_image'];
        if (empty($errors) && isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['profile_image'];
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'Profile image upload failed.';
            } elseif ($file['size'] > 2 * 1024 * 1024) {
                $errors[] = 'Profile image must be 2 MB or smaller.';
            } else {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($file['tmp_name']);
                $allowedMimes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                if (!isset($allowedMimes[$mime])) {
                    $errors[] = 'Only JPG, PNG, and WebP images are permitted.';
                } else {
                    $uploadDir = __DIR__ . '/assets/images/avatars';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    $newName = 'avatar_' . (int) $user['user_id'] . '_' . bin2hex(random_bytes(8)) . '.' . $allowedMimes[$mime];
                    if (move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $newName)) {
                        $profileImagePath = 'assets/images/avatars/' . $newName;
                    } else {
                        $errors[] = 'Could not store uploaded profile image.';
                    }
                }
            }
        }

        if (empty($errors)) {
            $stmt = db()->prepare(
                'UPDATE users SET name = ?, email = ?, phone = ?, profile_image = ?, preferred_currency = ?, preferred_travel_style = ?, travel_interests = ? WHERE user_id = ?'
            );
            $stmt->execute([
                $name,
                $email,
                $phone !== '' ? $phone : null,
                $profileImagePath,
                $currency,
                $style,
                json_encode($selectedInterests),
                (int) $user['user_id'],
            ]);
            log_activity((int) $user['user_id'], 'profile_updated', 'user', (int) $user['user_id'], 'Updated profile and travel preferences');
            set_flash('success', 'Profile and travel preferences updated.');
            redirect(base_url('profile.php'));
        }
    } elseif ($action === 'change_password') {
        $currentPw = (string) ($_POST['current_password'] ?? '');
        $newPw = (string) ($_POST['new_password'] ?? '');
        $confirmPw = (string) ($_POST['confirm_password'] ?? '');

        $stmt = db()->prepare('SELECT password_hash FROM users WHERE user_id = ? LIMIT 1');
        $stmt->execute([(int) $user['user_id']]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($currentPw, $row['password_hash'])) {
            $errors[] = 'Current password is incorrect.';
        } elseif (strlen($newPw) < 8) {
            $errors[] = 'New password must be at least 8 characters.';
        } elseif ($newPw !== $confirmPw) {
            $errors[] = 'New password and confirmation do not match.';
        } else {
            $newHash = password_hash($newPw, PASSWORD_DEFAULT);
            db()->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')->execute([$newHash, (int) $user['user_id']]);
            log_activity((int) $user['user_id'], 'password_changed', 'user', (int) $user['user_id'], 'Changed account password');
            set_flash('success', 'Your password has been updated securely.');
            redirect(base_url('profile.php'));
        }
    }
}

$pageTitle = 'Profile & Settings — TravelGenie';
$activeMenu = 'profile';
require_once __DIR__ . '/includes/header.php';
?>

<div class="tg-workspace-shell">
  <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

  <main class="tg-workspace-main">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
      <div>
        <h2 class="mb-1">Profile &amp; Account Settings</h2>
        <p class="small text-muted mb-0">Manage your personal details, currency preference, and travel style defaults.</p>
      </div>
      <span class="badge bg-light text-tg-navy border rounded-pill px-3 py-2">
        Role: <?= e(ucfirst($user['role'])) ?>
      </span>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger rounded-4 border-0 small">
        <ul class="mb-0 ps-3">
          <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <div class="row g-4">
      <!-- Profile Form -->
      <div class="col-lg-8">
        <div class="tg-card p-4">
          <h5 class="mb-3">Personal &amp; Travel Preferences</h5>
          <form method="POST" action="<?= e(base_url('profile.php')) ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_profile">

            <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom">
              <?php if (!empty($user['profile_image'])): ?>
                <img src="<?= e(base_url($user['profile_image'])) ?>" alt="Avatar" class="rounded-circle object-fit-cover border" width="72" height="72">
              <?php else: ?>
                <div class="rounded-circle bg-tg-navy text-white d-flex align-items-center justify-content-center fw-bold fs-4" style="width:72px;height:72px;">
                  <?= e(strtoupper(substr($user['name'], 0, 1))) ?>
                </div>
              <?php endif; ?>
              <div>
                <label for="profileImageInput" class="form-label small fw-semibold mb-1">Profile Image (Optional, JPG/PNG/WebP max 2MB)</label>
                <input type="file" class="form-control form-control-sm rounded-3" id="profileImageInput" name="profile_image" accept="image/jpeg,image/png,image/webp">
              </div>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Full Name</label>
                <input type="text" class="form-control rounded-3" name="name" value="<?= e($user['name']) ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Email Address</label>
                <input type="email" class="form-control rounded-3" name="email" value="<?= e($user['email']) ?>" required>
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-semibold">Phone</label>
                <input type="text" class="form-control rounded-3" name="phone" value="<?= e($user['phone'] ?? '') ?>" placeholder="+91 ...">
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-semibold">Preferred Currency</label>
                <select class="form-select rounded-3" name="preferred_currency">
                  <?php foreach (supported_currencies() as $code => $info): ?>
                    <option value="<?= e($code) ?>" <?= ($user['preferred_currency'] ?? 'INR') === $code ? 'selected' : '' ?>>
                      <?= e($info['symbol'] . ' ' . $info['label']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-semibold">Preferred Travel Style</label>
                <select class="form-select rounded-3" name="preferred_travel_style">
                  <?php foreach (['Budget', 'Standard', 'Premium', 'Luxury'] as $st): ?>
                    <option value="<?= e($st) ?>" <?= ($user['preferred_travel_style'] ?? 'Standard') === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div class="mb-4">
              <label class="form-label small fw-semibold d-block mb-2">Default Travel Interests</label>
              <div class="d-flex flex-wrap gap-2">
                <?php foreach ($allInterests as $idx => $interest):
                  $checked = in_array($interest, $userInterests, true);
                ?>
                <div class="tg-interest-chip">
                  <input type="checkbox" id="profInt<?= $idx ?>" name="interests[]" value="<?= e($interest) ?>" <?= $checked ? 'checked' : '' ?>>
                  <label for="profInt<?= $idx ?>"><?= e($interest) ?></label>
                </div>
                <?php endforeach; ?>
              </div>
            </div>

            <button type="submit" class="btn btn-tg-primary rounded-pill px-4">Save Profile Changes</button>
          </form>
        </div>
      </div>

      <!-- Password Change -->
      <div class="col-lg-4">
        <div class="tg-card p-4">
          <h5 class="mb-3">Security &amp; Password</h5>
          <form method="POST" action="<?= e(base_url('profile.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="change_password">
            <div class="mb-3">
              <label class="form-label small fw-semibold">Current Password</label>
              <input type="password" class="form-control rounded-3" name="current_password" required>
            </div>
            <div class="mb-3">
              <label class="form-label small fw-semibold">New Password</label>
              <input type="password" class="form-control rounded-3" name="new_password" minlength="8" required>
            </div>
            <div class="mb-4">
              <label class="form-label small fw-semibold">Confirm New Password</label>
              <input type="password" class="form-control rounded-3" name="confirm_password" minlength="8" required>
            </div>
            <button type="submit" class="btn btn-tg-navy w-100 rounded-pill">Update Password</button>
          </form>
        </div>
      </div>
    </div>
  </main>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
