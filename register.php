<?php
/**
 * PAGE 2A: User Registration
 */

require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect(base_url('dashboard/index.php'));
}

$errors = [];
$old = ['name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    if (!check_rate_limit('register', 10, 300)) {
        $errors[] = 'Too many registration attempts. Please wait a few minutes and try again.';
    }

    $name = sanitize_text($_POST['name'] ?? '', 120);
    $email = strtolower(sanitize_text($_POST['email'] ?? '', 190));
    $phone = sanitize_text($_POST['phone'] ?? '', 30);
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
    $termsAccepted = isset($_POST['terms']);

    $old = ['name' => $name, 'email' => $email, 'phone' => $phone];

    if (mb_strlen($name) < 2) {
        $errors[] = 'Please enter your full name (at least 2 characters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($phone !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {
        $errors[] = 'Phone number contains invalid characters.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Password and confirmation password do not match.';
    }
    if (!$termsAccepted) {
        $errors[] = 'You must accept the Terms & Conditions to create an account.';
    }

    if (empty($errors)) {
        try {
            $check = db()->prepare('SELECT user_id FROM users WHERE email = ? LIMIT 1');
            $check->execute([$email]);
            if ($check->fetch()) {
                $errors[] = 'An account with this email address already exists.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = db()->prepare(
                    'INSERT INTO users (name, email, phone, password_hash, role, status, preferred_currency, preferred_travel_style)
                     VALUES (?, ?, ?, ?, "user", "active", "INR", "Standard")'
                );
                $stmt->execute([$name, $email, $phone !== '' ? $phone : null, $hash]);
                $newUserId = (int) db()->lastInsertId();

                $userRow = [
                    'user_id' => $newUserId,
                    'name' => $name,
                    'email' => $email,
                    'role' => 'user',
                ];
                login_user($userRow, false);
                log_activity($newUserId, 'user_registered', 'user', $newUserId, 'Registered a new TravelGenie account');
                set_flash('success', 'Welcome to TravelGenie, ' . $name . '! Your intelligent workspace is ready.');
                redirect(base_url('dashboard/index.php'));
            }
        } catch (Throwable $e) {
            $errors[] = 'Unable to complete registration. Ensure MySQL is running and travelgenie.sql has been imported.';
        }
    }
}

$pageTitle = 'Create Account — TravelGenie';
$navbarMode = 'solid';
$showPublicFooter = true;
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="py-5">
  <div class="container py-3">
    <div class="row justify-content-center align-items-center g-5">
      <div class="col-lg-5 d-none d-lg-block" data-aos="fade-right">
        <div class="tg-featured-gradient p-5 shadow-lg">
          <span class="badge bg-warning text-dark rounded-pill mb-3">TravelGenie Membership</span>
          <h2 class="text-white mb-3">Plan Smarter From Day One</h2>
          <p class="text-white-50 mb-4">
            Unlock your multi-step smart trip builder, AI travel assistant, interactive budget charts, route maps, and shared group workspaces.
          </p>
          <ul class="list-unstyled d-flex flex-column gap-3 small text-white-50 mb-0">
            <li><i class="bi bi-check-circle-fill text-tg-gold me-2"></i> Saved trips &amp; editable day-wise timelines</li>
            <li><i class="bi bi-check-circle-fill text-tg-gold me-2"></i> Estimated vs. actual expense tracking in ₹ &amp; global currencies</li>
            <li><i class="bi bi-check-circle-fill text-tg-gold me-2"></i> Role-based group travel collaboration</li>
          </ul>
        </div>
      </div>

      <div class="col-lg-6 col-xl-5" data-aos="fade-up">
        <div class="tg-card p-4 p-md-5">
          <div class="mb-4">
            <h2 class="mb-1">Create Your Account</h2>
            <p class="small text-muted mb-0">Start planning intelligent journeys in under a minute.</p>
          </div>

          <?php if (!empty($errors)): ?>
          <div class="alert alert-danger rounded-4 border-0 small">
            <ul class="mb-0 ps-3">
              <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
          <?php endif; ?>

          <form method="POST" action="<?= e(base_url('register.php')) ?>" class="needs-validation" novalidate>
            <?= csrf_field() ?>

            <div class="mb-3">
              <label for="regName" class="form-label small fw-semibold">Full Name *</label>
              <input type="text" class="form-control rounded-3" id="regName" name="name" value="<?= e($old['name']) ?>" required minlength="2" placeholder="Aarav Sharma">
              <div class="invalid-feedback">Please enter your full name.</div>
            </div>

            <div class="mb-3">
              <label for="regEmail" class="form-label small fw-semibold">Email Address *</label>
              <input type="email" class="form-control rounded-3" id="regEmail" name="email" value="<?= e($old['email']) ?>" required placeholder="you@example.com">
              <div class="invalid-feedback">Please provide a valid email address.</div>
            </div>

            <div class="mb-3">
              <label for="regPhone" class="form-label small fw-semibold">Phone Number <span class="text-muted fw-normal">(Optional)</span></label>
              <input type="tel" class="form-control rounded-3" id="regPhone" name="phone" value="<?= e($old['phone']) ?>" placeholder="+91 98765 43210">
            </div>

            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <label for="regPassword" class="form-label small fw-semibold">Password *</label>
                <input type="password" class="form-control rounded-3" id="regPassword" name="password" required minlength="8" placeholder="Min. 8 characters">
                <div class="invalid-feedback">Minimum 8 characters required.</div>
              </div>
              <div class="col-md-6">
                <label for="regConfirm" class="form-label small fw-semibold">Confirm Password *</label>
                <input type="password" class="form-control rounded-3" id="regConfirm" name="confirm_password" required minlength="8" placeholder="Repeat password">
                <div class="invalid-feedback">Please confirm your password.</div>
              </div>
            </div>

            <div class="form-check mb-4">
              <input class="form-check-input" type="checkbox" id="regTerms" name="terms" required>
              <label class="form-check-label small text-muted" for="regTerms">
                I accept the TravelGenie Terms &amp; Conditions and understand that generated trip budgets are indicative estimates.
              </label>
              <div class="invalid-feedback">Please accept the terms to proceed.</div>
            </div>

            <button type="submit" class="btn btn-tg-primary w-100 py-2 rounded-pill fw-semibold">
              Create TravelGenie Account
            </button>
          </form>

          <p class="text-center small text-muted mt-4 mb-0">
            Already have an account? <a href="<?= e(base_url('login.php')) ?>" class="text-tg-ocean fw-semibold text-decoration-none">Sign In</a>
          </p>
        </div>
      </div>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
