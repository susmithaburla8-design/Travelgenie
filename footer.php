<?php
$showPublicFooter = $showPublicFooter ?? false;
$useLeaflet = $useLeaflet ?? false;
$useCharts = $useCharts ?? false;
$useSwiper = $useSwiper ?? false;
?>

<?php if ($showPublicFooter): ?>
<footer class="tg-footer text-light pt-5 pb-4 mt-5">
  <div class="container">
    <div class="row g-4 pb-4 border-bottom border-light border-opacity-10">
      <div class="col-lg-4">
        <div class="mb-3"><?= render_brand_logo('light', true) ?></div>
        <p class="text-white-50 small lh-lg mb-3">
          TravelGenie unifies destination discovery, multi-agent itinerary orchestration, smart budget tracking, route mapping, and group collaboration in one intelligent workspace.
        </p>
        <div class="d-flex gap-2">
          <span class="badge rounded-pill bg-white bg-opacity-10 text-light fw-normal px-3 py-2">
            <i class="bi bi-shield-check text-warning me-1"></i> Estimates Clearly Labelled
          </span>
        </div>
      </div>
      <div class="col-6 col-lg-2">
        <h6 class="text-white fw-semibold mb-3">Platform</h6>
        <ul class="list-unstyled small d-flex flex-column gap-2">
          <li><a href="<?= e(base_url('index.php')) ?>" class="tg-footer-link">Home</a></li>
          <li><a href="<?= e(base_url('destinations/index.php')) ?>" class="tg-footer-link">Explore Destinations</a></li>
          <li><a href="<?= e(base_url('trips/create.php')) ?>" class="tg-footer-link">Smart Trip Creator</a></li>
          <li><a href="<?= e(base_url('assistant/chat.php')) ?>" class="tg-footer-link">AI Travel Assistant</a></li>
        </ul>
      </div>
      <div class="col-6 col-lg-3">
        <h6 class="text-white fw-semibold mb-3">Planning Modules</h6>
        <ul class="list-unstyled small d-flex flex-column gap-2">
          <li><a href="<?= e(base_url('budget/index.php')) ?>" class="tg-footer-link">Smart Budget Planner</a></li>
          <li><a href="<?= e(base_url('trips/map.php')) ?>" class="tg-footer-link">Route &amp; Map Explorer</a></li>
          <li><a href="<?= e(base_url('group/workspace.php')) ?>" class="tg-footer-link">Group Trip Workspace</a></li>
          <li><a href="<?= e(base_url('dashboard/index.php')) ?>" class="tg-footer-link">User Dashboard</a></li>
        </ul>
      </div>
      <div class="col-lg-3">
        <h6 class="text-white fw-semibold mb-3">Contact &amp; Transparency</h6>
        <ul class="list-unstyled small text-white-50 d-flex flex-column gap-2">
          <li><i class="bi bi-envelope me-2 text-info"></i> hello@travelgenie.local</li>
          <li><i class="bi bi-geo-alt me-2 text-info"></i> Bengaluru &amp; Global Remote</li>
          <li><i class="bi bi-info-circle me-2 text-warning"></i> Sample destination data &amp; indicative costs are shown for planning purposes.</li>
        </ul>
      </div>
    </div>
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center pt-3 small text-white-50 gap-2">
      <span>&copy; <?= date('Y') ?> TravelGenie. Your Journey. Our Intelligence.</span>
      <span>Built with HTML5, CSS3, Bootstrap 5, JavaScript, Core PHP &amp; MySQL.</span>
    </div>
  </div>
</footer>
<?php endif; ?>

<!-- Bootstrap 5 Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- AOS Scroll Reveal -->
<script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>

<!-- GSAP -->
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js"></script>

<?php if ($useSwiper): ?>
<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
<?php endif; ?>

<?php if ($useCharts): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<?php endif; ?>

<?php if ($useLeaflet): ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<?php endif; ?>

<!-- TravelGenie Core JS -->
<script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
</body>
</html>
