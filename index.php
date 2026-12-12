<?php
/**
 * Home Page – Community Lost & Found – Find It, Return It.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Home – ' . APP_TAGLINE;
$activePage = 'home';

// Live platform statistics
$totalLost = (int) $pdo->query("SELECT COUNT(*) FROM items WHERE item_type = 'Lost' AND status <> 'Rejected'")->fetchColumn();
$totalFound = (int) $pdo->query("SELECT COUNT(*) FROM items WHERE item_type = 'Found' AND status <> 'Rejected'")->fetchColumn();
$totalRecovered = (int) $pdo->query("SELECT COUNT(*) FROM items WHERE status = 'Recovered'")->fetchColumn();

// Recently reported lost items (latest 3 active/recovered)
$lostStmt = $pdo->query(
    "SELECT i.*, u.community_name
     FROM items i
     INNER JOIN users u ON i.user_id = u.user_id
     WHERE i.item_type = 'Lost' AND i.status IN ('Active', 'Recovered')
     ORDER BY i.created_at DESC
     LIMIT 3"
);
$recentLost = $lostStmt->fetchAll();

// Recently reported found items (latest 3 active/recovered)
$foundStmt = $pdo->query(
    "SELECT i.*, u.community_name
     FROM items i
     INNER JOIN users u ON i.user_id = u.user_id
     WHERE i.item_type = 'Found' AND i.status IN ('Active', 'Recovered')
     ORDER BY i.created_at DESC
     LIMIT 3"
);
$recentFound = $foundStmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero">
  <div class="container hero-grid">
    <div>
      <div class="hero-pill">
        <?= icon('shield-check', 'icon-sm') ?>
        Trusted Campus &amp; Neighborhood Recovery Network
      </div>
      <h1>Lost Something? Let's Help You Find It!</h1>
      <p class="hero-sub">
        A community-driven platform to report, search and recover lost belongings.
      </p>

      <div class="hero-actions">
        <a href="report-lost.php" class="btn btn-lg btn-hero-lost">
          <?= icon('alert-triangle') ?> Report Lost Item
        </a>
        <a href="report-found.php" class="btn btn-lg btn-hero-found">
          <?= icon('plus-circle') ?> Report Found Item
        </a>
      </div>

      <form action="browse-items.php" method="get" class="hero-search-bar" role="search">
        <input type="search" name="q" placeholder="Search by item name, category, or location (e.g., wallet, library)..." aria-label="Search lost and found items">
        <button type="submit" class="btn btn-primary"><?= icon('search', 'icon-sm') ?> Search</button>
      </form>
    </div>

    <div class="hero-card">
      <h3><?= icon('sparkles') ?> Why Community Lost &amp; Found?</h3>
      <ul class="hero-checklist">
        <li><?= icon('check-circle', 'icon-sm') ?> <span>Designed for students, teachers, security guards, library staff, shopkeepers &amp; local residents.</span></li>
        <li><?= icon('check-circle', 'icon-sm') ?> <span>Smart matching alerts notify you when a similar found or lost item is reported.</span></li>
        <li><?= icon('check-circle', 'icon-sm') ?> <span>Privacy-first contact requests protect personal phone numbers &amp; emails until verified.</span></li>
        <li><?= icon('check-circle', 'icon-sm') ?> <span>Admin &amp; security desk oversight prevents fraudulent claims.</span></li>
      </ul>
      <a href="browse-items.php" class="btn btn-light" style="width:100%;">
        Browse All Reported Items <?= icon('arrow-right', 'icon-sm') ?>
      </a>
    </div>
  </div>
</section>

<!-- Live Statistics Strip -->
<section class="stats-strip">
  <div class="container">
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon lost"><?= icon('alert-triangle', 'icon-lg') ?></div>
        <div>
          <div class="stat-value"><?= $totalLost ?></div>
          <div class="stat-label">Total Lost Items Reported</div>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon found"><?= icon('layers', 'icon-lg') ?></div>
        <div>
          <div class="stat-value"><?= $totalFound ?></div>
          <div class="stat-label">Total Found Items Reported</div>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon recovered"><?= icon('award', 'icon-lg') ?></div>
        <div>
          <div class="stat-value"><?= $totalRecovered ?></div>
          <div class="stat-label">Successfully Returned Items</div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Recently Reported Lost Items -->
<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <div class="section-eyebrow">Community Alerts</div>
        <h2 class="section-title">Recently Reported Lost Items</h2>
        <p class="section-subtitle">Help community members locate their missing belongings if you spotted any of these items.</p>
      </div>
      <a href="browse-items.php?type=Lost" class="btn btn-outline">View All Lost Items <?= icon('arrow-right', 'icon-sm') ?></a>
    </div>

    <?php if (empty($recentLost)): ?>
      <div class="empty-state">
        <div class="empty-state-icon"><?= icon('search', 'icon-xl') ?></div>
        <h3>No lost items reported yet</h3>
        <p>Great news! No active lost item alerts at the moment.</p>
        <a href="report-lost.php" class="btn btn-primary">Report a Lost Item</a>
      </div>
    <?php else: ?>
      <div class="cards-grid">
        <?php foreach ($recentLost as $item): ?>
          <?php include __DIR__ . '/includes/item-card.php'; ?>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- Recently Reported Found Items -->
<section class="section section-alt">
  <div class="container">
    <div class="section-header">
      <div>
        <div class="section-eyebrow">Safe &amp; Ready For Claim</div>
        <h2 class="section-title">Recently Reported Found Items</h2>
        <p class="section-subtitle">Items turned in by fellow students, library staff, shopkeepers, and campus security.</p>
      </div>
      <a href="browse-items.php?type=Found" class="btn btn-outline">View All Found Items <?= icon('arrow-right', 'icon-sm') ?></a>
    </div>

    <?php if (empty($recentFound)): ?>
      <div class="empty-state">
        <div class="empty-state-icon"><?= icon('layers', 'icon-xl') ?></div>
        <h3>No found items listed yet</h3>
        <p>Found something on campus or in the neighborhood? Report it to reach the owner.</p>
        <a href="report-found.php" class="btn btn-primary">Report a Found Item</a>
      </div>
    <?php else: ?>
      <div class="cards-grid">
        <?php foreach ($recentFound as $item): ?>
          <?php include __DIR__ . '/includes/item-card.php'; ?>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- How It Works -->
<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <div class="section-eyebrow">Simple 4-Step Process</div>
        <h2 class="section-title">How It Works</h2>
        <p class="section-subtitle">From reporting a missing item to verified handover in just a few minutes.</p>
      </div>
    </div>

    <div class="steps-grid">
      <div class="info-card">
        <div class="step-num">1</div>
        <h3>Create an Account</h3>
        <p>Register with your name, community or college name, and verified contact info to submit or claim reports.</p>
      </div>
      <div class="info-card">
        <div class="step-num">2</div>
        <h3>Report Lost or Found</h3>
        <p>Fill out the item category, location, date, description, and upload a photo to help identify the item quickly.</p>
      </div>
      <div class="info-card">
        <div class="step-num">3</div>
        <h3>Smart Match Alerts</h3>
        <p>Our matching system compares names, categories, locations, and dates to highlight potential matches automatically.</p>
      </div>
      <div class="info-card">
        <div class="step-num">4</div>
        <h3>Verify &amp; Return Safely</h3>
        <p>Claimants provide unique identifying details so the finder or security desk can confirm true ownership.</p>
      </div>
    </div>
  </div>
</section>

<!-- Why Choose Us -->
<section class="section section-alt">
  <div class="container">
    <div class="section-header">
      <div>
        <div class="section-eyebrow">Built For Everyone</div>
        <h2 class="section-title">Why Choose Us</h2>
        <p class="section-subtitle">A modern digital alternative to scattered notice boards and lost-and-found registers.</p>
      </div>
    </div>

    <div class="feature-grid">
      <div class="info-card">
        <div class="info-icon"><?= icon('lock', 'icon-lg') ?></div>
        <h3>Privacy-First Verification</h3>
        <p>Phone numbers and email addresses stay hidden from public view. Ownership is verified through identifying questions before contact is shared.</p>
      </div>
      <div class="info-card">
        <div class="info-icon"><?= icon('sparkles', 'icon-lg') ?></div>
        <h3>Automated Item Matching</h3>
        <p>Instant comparison between lost and found reports saves hours of manual searching across categories and locations.</p>
      </div>
      <div class="info-card">
        <div class="info-icon"><?= icon('users', 'icon-lg') ?></div>
        <h3>Unified Community Network</h3>
        <p>Connects students, teachers, security guards, library staff, shopkeepers, and visitors in one reliable central hub.</p>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
