<?php
/**
 * PAGE 2B: User Login
 */

require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect(base_url('dashboard/index.php'));
}

$errors = [];
$emailValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    if (!check_rate_limit('login', 12, 300)) {
        $errors[] = 'Too many sign-in attempts. Please wait a few minutes before trying again.';
    }

    $email = strtolower(sanitize_text($_POST['email'] ?? '', 190));
    $password = (string) ($_POST['password'] ?? '');
    $remember = isset($_POST['remember']);
    $emailValue = $email;

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $errors[] = 'Please enter a valid email address and password.';
    }

    if (empty($errors)) {
        try {
            $stmt = db()->prepare('SELECT user_id, name, email, password_hash, role, status FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, $user['password_hash'])) {
                $errors[] = 'Invalid email address or password.';
            } elseif ($user['status'] !== 'active') {
                $errors[] = 'This account has been suspended. Please contact an administrator.';
            } else {
                login_user($user, $remember);
                log_activity((int) $user['user_id'], 'user_login', 'user', (int) $user['user_id'], 'Signed into TravelGenie');
                set_flash('success', 'Welcome back, ' . $user['name'] . '!');
                if ($user['role'] === 'admin') {
                    redirect(base_url('admin/dashboard.php'));
                }
                redirect(base_url('dashboard/index.php'));
            }
        } catch (Throwable $e) {
            $errors[] = 'Database connection unavailable. Please start MySQL in XAMPP and import travelgenie.sql.';
        }
    }
}

$pageTitle = 'Sign In — TravelGenie';
$navbarMode = 'solid';
$showPublicFooter = true;
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="py-5">
  <div class="container py-3">
    <div class="row justify-content-center">
      <div class="col-md-8 col-lg-5" data-aos="fade-up">
        <div class="tg-card p-4 p-md-5">
          <div class="text-center mb-4">
            <span class="tg-section-badge mb-2"><i class="bi bi-shield-lock"></i> Secure Access</span>
            <h2 class="mb-1">Welcome Back</h2>
            <p class="small text-muted mb-0">Sign in to manage your trips, itineraries, and budgets.</p>
          </div>

          <?php if (!empty($errors)): ?>
          <div class="alert alert-danger rounded-4 border-0 small">
            <?php foreach ($errors as $err): ?>
              <div><i class="bi bi-exclamation-circle me-1"></i><?= e($err) ?></div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>

          <form method="POST" action="<?= e(base_url('login.php')) ?>" class="needs-validation" novalidate>
            <?= csrf_field() ?>

            <div class="mb-3">
              <label for="loginEmail" class="form-label small fw-semibold">Email Address</label>
              <input type="email" class="form-control rounded-3" id="loginEmail" name="email" value="<?= e($emailValue) ?>" required placeholder="you@example.com">
              <div class="invalid-feedback">Please enter your email address.</div>
            </div>

            <div class="mb-3">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <label for="loginPassword" class="form-label small fw-semibold mb-0">Password</label>
                <a href="<?= e(base_url('forgot_password.php')) ?>" class="small text-tg-ocean text-decoration-none">Forgot password?</a>
              </div>
              <input type="password" class="form-control rounded-3" id="loginPassword" name="password" required placeholder="Enter your password">
              <div class="invalid-feedback">Please enter your password.</div>
            </div>

            <div class="form-check mb-4">
              <input class="form-check-input" type="checkbox" id="rememberMe" name="remember">
              <label class="form-check-label small text-muted" for="rememberMe">Remember me on this device (30 days)</label>
            </div>

            <button type="submit" class="btn btn-tg-primary w-100 py-2 rounded-pill fw-semibold">
              Sign In to Workspace
            </button>
          </form>

          <div class="mt-4 p-3 rounded-4 bg-light border small">
            <div class="fw-semibold text-tg-navy mb-1"><i class="bi bi-info-circle text-tg-ocean me-1"></i>Demo Seed Accounts</div>
            <div class="text-muted">Traveller: <code>demo@travelgenie.ai</code></div>
            <div class="text-muted">Admin: <code>admin@travelgenie.ai</code></div>
            <div class="text-muted">Seed Password: <code>password</code> <span class="text-muted">(standard Laravel/Bcrypt test hash; update in Profile after login)</span></div>
          </div>

          <p class="text-center small text-muted mt-4 mb-0">
            New to TravelGenie? <a href="<?= e(base_url('register.php')) ?>" class="text-tg-ocean fw-semibold text-decoration-none">Create an account</a>
          </p>
        </div>
      </div>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
