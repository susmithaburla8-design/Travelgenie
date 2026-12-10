<?php
/**
 * Public & Hybrid Top Navigation Bar
 * Set $navbarMode = 'hero' on the landing page for the floating glassmorphic pill style.
 */
$navbarMode = $navbarMode ?? 'solid';
$user = current_user();
?>
<header class="tg-navbar-wrap <?= $navbarMode === 'hero' ? 'tg-navbar-hero' : 'tg-navbar-solid' ?>">
  <nav class="navbar navbar-expand-lg <?= $navbarMode === 'hero' ? 'tg-glass-nav container mt-3 rounded-pill px-3 px-lg-4 py-2' : 'container-fluid px-3 px-lg-4 py-2 bg-white border-bottom' ?>" aria-label="Primary Navigation">
    <a class="navbar-brand d-flex align-items-center me-lg-4" href="<?= e(base_url('index.php')) ?>">
      <?= render_brand_logo('dark', false) ?>
    </a>

    <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#tgMainNav" aria-controls="tgMainNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="tgMainNav">
      <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-lg-1">
        <li class="nav-item">
          <a class="nav-link fw-medium" href="<?= e(base_url('index.php')) ?>">Home</a>
        </li>
        <li class="nav-item">
          <a class="nav-link fw-medium" href="<?= e(base_url('destinations/index.php')) ?>">Explore Destinations</a>
        </li>
        <li class="nav-item">
          <a class="nav-link fw-medium" href="<?= e(base_url('index.php#how-it-works')) ?>">How It Works</a>
        </li>
        <li class="nav-item">
          <a class="nav-link fw-medium" href="<?= e(base_url('index.php#features')) ?>">Features</a>
        </li>
        <li class="nav-item">
          <a class="nav-link fw-medium" href="<?= e(base_url('index.php#about-us')) ?>">About Us</a>
        </li>
      </ul>

      <div class="d-flex flex-wrap align-items-center gap-2">
        <?php if ($user): ?>
          <a href="<?= e(base_url('dashboard/index.php')) ?>" class="btn btn-outline-primary rounded-pill px-3 btn-sm fw-medium">
            <i class="bi bi-grid-1x2 me-1"></i> Dashboard
          </a>
          <?php if (($user['role'] ?? '') === 'admin'): ?>
            <a href="<?= e(base_url('admin/dashboard.php')) ?>" class="btn btn-outline-dark rounded-pill px-3 btn-sm fw-medium">
              <i class="bi bi-shield-lock me-1"></i> Admin
            </a>
          <?php endif; ?>
          <a href="<?= e(base_url('trips/create.php')) ?>" class="btn btn-tg-primary rounded-pill px-3 btn-sm fw-medium">
            <i class="bi bi-stars me-1"></i> Start Planning
          </a>
          <a href="<?= e(base_url('logout.php')) ?>" class="btn btn-light rounded-pill px-3 btn-sm text-danger fw-medium">
            Logout
          </a>
        <?php else: ?>
          <a href="<?= e(base_url('login.php')) ?>" class="nav-link px-3 fw-medium text-dark">Login</a>
          <a href="<?= e(base_url('register.php')) ?>" class="btn btn-outline-primary rounded-pill px-3 btn-sm fw-medium">Sign Up</a>
          <a href="<?= e(base_url('trips/create.php')) ?>" class="btn btn-tg-primary rounded-pill px-4 btn-sm fw-medium">
            Start Planning <i class="bi bi-arrow-right-short"></i>
          </a>
        <?php endif; ?>
      </div>
    </div>
  </nav>
</header>
