<?php
/**
 * About Us Page
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'About Us';
$activePage = 'about';

include __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <h1>About Community Lost &amp; Found</h1>
    <p>Connecting people with their misplaced belongings through trust, transparency, and technology.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="two-col" style="align-items:center;">
      <div class="panel">
        <div class="section-eyebrow">Our Purpose</div>
        <h2 style="margin-top:0; color:var(--navy);">One Centralized Hub For Every Lost &amp; Found Item</h2>
        <p style="color:var(--text-muted);">
          Every day across college campuses, libraries, shops, and neighborhoods, valuable belongings such as phones, wallets, ID cards, notebooks, keys, and documents get misplaced. Traditional paper registers and scattered WhatsApp groups make it difficult for owners and finders to connect.
        </p>
        <p style="color:var(--text-muted); margin-bottom:0;">
          <strong><?= e(APP_NAME) ?> – <?= e(APP_TAGLINE) ?></strong> brings together <strong>college students, teachers, security guards, library staff, shopkeepers, local residents, and visitors</strong> onto one secure digital platform where lost and found records are searchable, verifiable, and easy to manage.
        </p>
      </div>

      <div class="panel" style="background:var(--blue-light); border-color:var(--blue-soft);">
        <h3 style="margin-top:0; color:var(--navy);">Who Uses This Platform?</h3>
        <ul class="hero-checklist" style="margin-bottom:0;">
          <li><?= icon('check-circle', 'icon-sm') ?> <span><strong>College Students &amp; Teachers:</strong> Quickly report misplaced laptops, ID cards, notebooks, and electronics.</span></li>
          <li><?= icon('check-circle', 'icon-sm') ?> <span><strong>Security Guards &amp; Library Staff:</strong> Log items deposited at gates and study halls in seconds.</span></li>
          <li><?= icon('check-circle', 'icon-sm') ?> <span><strong>Shopkeepers &amp; Cafeteria Staff:</strong> Help customers recover wallets, bags, and keys left behind.</span></li>
          <li><?= icon('check-circle', 'icon-sm') ?> <span><strong>Local Residents &amp; Visitors:</strong> Collaborate across the neighborhood safely without exposing personal phone numbers.</span></li>
        </ul>
      </div>
    </div>
  </div>
</section>

<section class="section section-alt">
  <div class="container">
    <div class="section-header">
      <div>
        <div class="section-eyebrow">Mission &amp; Goals</div>
        <h2 class="section-title">Main Objectives of the System</h2>
        <p class="section-subtitle">Six core pillars guiding our community recovery workflow.</p>
      </div>
    </div>

    <div class="feature-grid">
      <div class="info-card">
        <div class="info-icon"><?= icon('layers', 'icon-lg') ?></div>
        <h3>Centralized Lost &amp; Found Records</h3>
        <p>Maintain one structured, digital repository for all lost and found reports instead of fragmented manual logs.</p>
      </div>
      <div class="info-card">
        <div class="info-icon"><?= icon('clock', 'icon-lg') ?></div>
        <h3>Faster Item Recovery</h3>
        <p>Automated matching alerts notify users immediately when a similar item is reported nearby.</p>
      </div>
      <div class="info-card">
        <div class="info-icon"><?= icon('search', 'icon-lg') ?></div>
        <h3>Easy Searching &amp; Filtering</h3>
        <p>Search effortlessly by item name, category, location, date, and Lost/Found status with instant pagination.</p>
      </div>
      <div class="info-card">
        <div class="info-icon"><?= icon('mail', 'icon-lg') ?></div>
        <h3>Improved Communication</h3>
        <p>Structured contact requests allow owners and finders to coordinate handovers smoothly while keeping private info safe.</p>
      </div>
      <div class="info-card">
        <div class="info-icon"><?= icon('shield-check', 'icon-lg') ?></div>
        <h3>Reduced Fraudulent Claims</h3>
        <p>Claimants must provide unique identifying details for verification by the finder or administrator before handover.</p>
      </div>
      <div class="info-card">
        <div class="info-icon"><?= icon('users', 'icon-lg') ?></div>
        <h3>Community Cooperation</h3>
        <p>Encourages honesty, responsibility, and mutual support among students, staff, and local citizens.</p>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
