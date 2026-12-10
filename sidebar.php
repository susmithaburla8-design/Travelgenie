<?php
/**
 * Workspace Dashboard Sidebar + Mobile Offcanvas Navigation
 * Set $activeMenu before including: overview|trips|create|explore|budget|group|assistant|maps|profile|admin
 */
$activeMenu = $activeMenu ?? 'overview';
$user = current_user();
$navItems = [
    ['id' => 'overview', 'label' => 'Overview', 'icon' => 'bi-house-door', 'href' => base_url('dashboard/index.php')],
    ['id' => 'trips', 'label' => 'My Trips', 'icon' => 'bi-suitcase2', 'href' => base_url('trips/index.php')],
    ['id' => 'create', 'label' => 'Create Trip', 'icon' => 'bi-plus-circle', 'href' => base_url('trips/create.php')],
    ['id' => 'assistant', 'label' => 'AI Assistant', 'icon' => 'bi-stars', 'href' => base_url('assistant/chat.php')],
    ['id' => 'explore', 'label' => 'Explore', 'icon' => 'bi-compass', 'href' => base_url('destinations/index.php')],
    ['id' => 'budget', 'label' => 'Budget Planner', 'icon' => 'bi-wallet2', 'href' => base_url('budget/index.php')],
    ['id' => 'maps', 'label' => 'Route Map', 'icon' => 'bi-map', 'href' => base_url('trips/map.php')],
    ['id' => 'group', 'label' => 'Group Workspace', 'icon' => 'bi-people', 'href' => base_url('group/workspace.php')],
    ['id' => 'profile', 'label' => 'Profile Settings', 'icon' => 'bi-person-gear', 'href' => base_url('profile.php')],
];
?>
<!-- Desktop Sidebar -->
<aside class="tg-sidebar d-none d-lg-flex flex-column justify-content-between bg-white border-end">
  <div>
    <div class="p-3 border-bottom d-flex align-items-center justify-content-between">
      <a href="<?= e(base_url('index.php')) ?>" class="text-decoration-none">
        <?= render_brand_logo('dark', false) ?>
      </a>
    </div>
    <nav class="p-3 d-flex flex-column gap-1" aria-label="Workspace Navigation">
      <?php foreach ($navItems as $item):
        $isActive = ($activeMenu === $item['id']);
      ?>
      <a href="<?= e($item['href']) ?>" class="tg-sidebar-link <?= $isActive ? 'active' : '' ?>">
        <i class="bi <?= e($item['icon']) ?>"></i>
        <span><?= e($item['label']) ?></span>
      </a>
      <?php endforeach; ?>

      <?php if ($user && ($user['role'] ?? '') === 'admin'): ?>
      <hr class="my-2">
      <a href="<?= e(base_url('admin/dashboard.php')) ?>" class="tg-sidebar-link <?= $activeMenu === 'admin' ? 'active' : '' ?>">
        <i class="bi bi-shield-check"></i>
        <span>Admin Console</span>
      </a>
      <?php endif; ?>
    </nav>
  </div>

  <div class="p-3 border-top">
    <div class="tg-sidebar-promo p-3 rounded-4 mb-3">
      <div class="d-flex align-items-center gap-2 mb-1">
        <span class="badge bg-warning text-dark rounded-pill">5-Agent Core</span>
      </div>
      <p class="small text-white-50 mb-2">Coordinating Destination, Itinerary, Budget, Route & Group modules.</p>
      <a href="<?= e(base_url('assistant/chat.php')) ?>" class="btn btn-sm btn-light w-100 rounded-pill fw-medium">Open AI Copilot</a>
    </div>
    <a href="<?= e(base_url('logout.php')) ?>" class="tg-sidebar-link text-danger">
      <i class="bi bi-box-arrow-right"></i>
      <span>Logout</span>
    </a>
  </div>
</aside>

<!-- Mobile Topbar + Offcanvas Sidebar -->
<div class="tg-mobile-topbar d-lg-none d-flex align-items-center justify-content-between px-3 py-2 bg-white border-bottom sticky-top">
  <a href="<?= e(base_url('index.php')) ?>" class="text-decoration-none">
    <?= render_brand_logo('dark', false) ?>
  </a>
  <button class="btn btn-outline-secondary btn-sm rounded-pill px-3" type="button" data-bs-toggle="offcanvas" data-bs-target="#tgMobileSidebar" aria-controls="tgMobileSidebar">
    <i class="bi bi-list fs-5"></i> Menu
  </button>
</div>

<div class="offcanvas offcanvas-start d-lg-none" tabindex="-1" id="tgMobileSidebar" aria-labelledby="tgMobileSidebarLabel">
  <div class="offcanvas-header border-bottom">
    <div id="tgMobileSidebarLabel"><?= render_brand_logo('dark', false) ?></div>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
  </div>
  <div class="offcanvas-body d-flex flex-column justify-content-between">
    <nav class="d-flex flex-column gap-1">
      <?php foreach ($navItems as $item): ?>
      <a href="<?= e($item['href']) ?>" class="tg-sidebar-link <?= $activeMenu === $item['id'] ? 'active' : '' ?>">
        <i class="bi <?= e($item['icon']) ?>"></i>
        <span><?= e($item['label']) ?></span>
      </a>
      <?php endforeach; ?>
      <?php if ($user && ($user['role'] ?? '') === 'admin'): ?>
      <a href="<?= e(base_url('admin/dashboard.php')) ?>" class="tg-sidebar-link <?= $activeMenu === 'admin' ? 'active' : '' ?>">
        <i class="bi bi-shield-check"></i>
        <span>Admin Console</span>
      </a>
      <?php endif; ?>
    </nav>
    <a href="<?= e(base_url('logout.php')) ?>" class="tg-sidebar-link text-danger mt-3">
      <i class="bi bi-box-arrow-right"></i>
      <span>Logout</span>
    </a>
  </div>
</div>
