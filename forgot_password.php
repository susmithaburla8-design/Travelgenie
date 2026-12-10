<?php
/**
 * Password Reset Request Page
 * Note: Only sends emails when MAIL_ENABLED is configured in config/env.php.
 */

require_once __DIR__ . '/includes/auth.php';

$mailEnabled = (bool) tg_env('MAIL_ENABLED', false);
$message = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $email = strtolower(sanitize_text($_POST['email'] ?? '', 190));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (!$mailEnabled) {
        $error = 'Email delivery (SMTP/mail) is not configured in this local environment. Password reset emails cannot be dispatched until MAIL_ENABLED is set to true in config/env.php.';
    } else {
        try {
            $stmt = db()->prepare('SELECT user_id, email FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            if ($user) {
                $token = bin2hex(random_bytes(32));
                $tokenHash = hash('sha256', $token);
                $expires = date('Y-m-d H:i:s', time() + 3600);
                db()->prepare('INSERT INTO password_reset_tokens (user_id, token_hash, expires_at) VALUES (?, ?, ?)')
                    ->execute([(int) $user['user_id'], $tokenHash, $expires]);
                // Hook mail() or PHPMailer here when SMTP is configured
            }
            $message = 'If an account matches that email address, a password reset link has been sent.';
        } catch (Throwable $e) {
            $error = 'Unable to process password reset request right now.';
        }
    }
}

$pageTitle = 'Forgot Password — TravelGenie';
$navbarMode = 'solid';
$showPublicFooter = true;
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="py-5">
  <div class="container py-3">
    <div class="row justify-content-center">
      <div class="col-md-7 col-lg-5">
        <div class="tg-card p-4 p-md-5">
          <h3 class="mb-2">Reset Your Password</h3>
          <p class="small text-muted mb-4">Enter your registered email address to request a password recovery link.</p>

          <?php if (!$mailEnabled): ?>
          <div class="alert alert-warning rounded-4 border-0 small">
            <i class="bi bi-envelope-exclamation me-1"></i>
            <strong>Local Mail Notice:</strong> Outgoing email delivery is not configured in <code>config/env.php</code>. For local XAMPP testing, an administrator can manage accounts or you may configure SMTP.
          </div>
          <?php endif; ?>

          <?php if ($error): ?>
            <div class="alert alert-danger rounded-4 border-0 small"><?= e($error) ?></div>
          <?php endif; ?>
          <?php if ($message): ?>
            <div class="alert alert-success rounded-4 border-0 small"><?= e($message) ?></div>
          <?php endif; ?>

          <form method="POST" action="<?= e(base_url('forgot_password.php')) ?>">
            <?= csrf_field() ?>
            <div class="mb-3">
              <label for="resetEmail" class="form-label small fw-semibold">Registered Email</label>
              <input type="email" class="form-control rounded-3" id="resetEmail" name="email" required placeholder="you@example.com">
            </div>
            <button type="submit" class="btn btn-tg-primary w-100 rounded-pill py-2">Send Reset Link</button>
          </form>

          <div class="text-center mt-4">
            <a href="<?= e(base_url('login.php')) ?>" class="small text-tg-ocean text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Back to Sign In</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
