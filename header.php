<?php
/**
 * Shared HTML <head> and top shell for TravelGenie pages.
 * Expected optional variables before include:
 *   $pageTitle (string)
 *   $pageDescription (string)
 *   $bodyClass (string)
 *   $useLeaflet (bool)
 *   $useCharts (bool)
 *   $useSwiper (bool)
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/brand_logo.php';

$pageTitle = $pageTitle ?? 'TravelGenie — Your Journey. Our Intelligence.';
$pageDescription = $pageDescription ?? 'AI-Powered Smart Travel Planning Platform for intelligent itineraries, budgets, routes, and group travel.';
$bodyClass = $bodyClass ?? 'tg-body';
$useLeaflet = $useLeaflet ?? false;
$useCharts = $useCharts ?? false;
$useSwiper = $useSwiper ?? false;
$currentUser = current_user();
$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="<?= e($pageDescription) ?>">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($pageTitle) ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= e(base_url('assets/icons/favicon.svg')) ?>">

  <!-- Google Fonts: Poppins (Headings) & Inter (Body & Buttons) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">

  <!-- Bootstrap 5.3 & Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

  <!-- AOS Scroll Reveal -->
  <link href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css" rel="stylesheet">

  <?php if ($useSwiper): ?>
  <link href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" rel="stylesheet">
  <?php endif; ?>

  <?php if ($useLeaflet): ?>
  <link href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet">
  <?php endif; ?>

  <!-- TravelGenie Design System -->
  <link href="<?= e(base_url('assets/css/style.css')) ?>" rel="stylesheet">

  <script>
    window.TRAVELGENIE_BASE = <?= json_encode(rtrim(base_url(''), '/')) ?>;
    window.TRAVELGENIE_CSRF = <?= json_encode(csrf_token()) ?>;
  </script>
</head>
<body class="<?= e($bodyClass) ?>">

<?php if (!empty($flashes)): ?>
<div class="tg-toast-container position-fixed top-0 end-0 p-3" style="z-index: 1090; margin-top: 72px;">
  <?php foreach ($flashes as $flash):
    $alertType = in_array($flash['type'], ['success', 'danger', 'warning', 'info'], true) ? $flash['type'] : 'info';
  ?>
  <div class="alert alert-<?= e($alertType) ?> alert-dismissible fade show shadow-lg border-0 rounded-4 d-flex align-items-center gap-2 mb-2" role="alert">
    <i class="bi <?= $alertType === 'success' ? 'bi-check-circle-fill' : ($alertType === 'danger' ? 'bi-exclamation-triangle-fill' : 'bi-info-circle-fill') ?>"></i>
    <div><?= e($flash['message']) ?></div>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
