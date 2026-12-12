<?php
/**
 * Browse & Search Items Page
 * Supports keyword search, Lost/Found filter, Category, Location, Date, Status & Pagination.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Browse Lost & Found Items';
$activePage = 'browse';

// Read filter parameters
$q        = trim($_GET['q'] ?? '');
$type     = trim($_GET['type'] ?? '');
$category = trim($_GET['category'] ?? '');
$location = trim($_GET['location'] ?? '');
$date     = trim($_GET['date'] ?? '');
$status   = trim($_GET['status'] ?? '');
$page     = max(1, (int) ($_GET['page'] ?? 1));

$where  = ["i.status IN ('Active', 'Recovered')"];
$params = [];

if ($q !== '') {
    $where[] = '(i.item_name LIKE ? OR i.description LIKE ? OR i.category LIKE ? OR i.location LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if (in_array($type, ['Lost', 'Found'], true)) {
    $where[] = 'i.item_type = ?';
    $params[] = $type;
}

if ($category !== '' && in_array($category, ITEM_CATEGORIES, true)) {
    $where[] = 'i.category = ?';
    $params[] = $category;
}

if ($location !== '') {
    $where[] = 'i.location LIKE ?';
    $params[] = '%' . $location . '%';
}

if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    $where[] = 'i.item_date = ?';
    $params[] = $date;
}

if (in_array($status, ['Active', 'Recovered'], true)) {
    $where[] = 'i.status = ?';
    $params[] = $status;
}

$whereSql = implode(' AND ', $where);

// Total count for pagination
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM items i WHERE {$whereSql}");
$countStmt->execute($params);
$totalItems = (int) $countStmt->fetchColumn();

$perPage    = ITEMS_PER_PAGE;
$totalPages = max(1, (int) ceil($totalItems / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$dataStmt = $pdo->prepare(
    "SELECT i.*, u.community_name
     FROM items i
     INNER JOIN users u ON i.user_id = u.user_id
     WHERE {$whereSql}
     ORDER BY i.created_at DESC
     LIMIT {$perPage} OFFSET {$offset}"
);
$dataStmt->execute($params);
$items = $dataStmt->fetchAll();

// Distinct locations for quick suggestions
$locSuggestions = $pdo->query("SELECT DISTINCT location FROM items WHERE status IN ('Active', 'Recovered') ORDER BY location ASC LIMIT 30")->fetchAll(PDO::FETCH_COLUMN);

include __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <h1>Browse Lost &amp; Found Items</h1>
    <p>Search reported belongings by name, category, location, or date.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <!-- Filter Bar -->
    <form action="browse-items.php" method="get" class="filter-bar">
      <div class="filter-grid">
        <div class="form-group">
          <label for="q">Search Keyword</label>
          <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Item name, keyword, or location...">
        </div>

        <div class="form-group">
          <label for="type">Type</label>
          <select id="type" name="type">
            <option value="">All (Lost &amp; Found)</option>
            <option value="Lost" <?= $type === 'Lost' ? 'selected' : '' ?>>Lost Only</option>
            <option value="Found" <?= $type === 'Found' ? 'selected' : '' ?>>Found Only</option>
          </select>
        </div>

        <div class="form-group">
          <label for="category">Category</label>
          <select id="category" name="category">
            <option value="">All Categories</option>
            <?php foreach (ITEM_CATEGORIES as $cat): ?>
              <option value="<?= e($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="location">Location</label>
          <input type="text" id="location" name="location" list="locationList" value="<?= e($location) ?>" placeholder="e.g., Library">
          <datalist id="locationList">
            <?php foreach ($locSuggestions as $loc): ?>
              <option value="<?= e($loc) ?>">
            <?php endforeach; ?>
          </datalist>
        </div>

        <div class="form-group">
          <label for="date">Date</label>
          <input type="date" id="date" name="date" value="<?= e($date) ?>">
        </div>

        <div class="form-group" style="display:flex; flex-direction:row; gap:8px;">
          <button type="submit" class="btn btn-primary"><?= icon('search', 'icon-sm') ?> Filter</button>
          <a href="browse-items.php" class="btn btn-outline">Reset</a>
        </div>
      </div>

      <div style="margin-top:12px; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px;">
        <span class="field-hint">Showing <strong><?= count($items) ?></strong> of <strong><?= $totalItems ?></strong> matching reports</span>
        <div style="display:flex; gap:8px; align-items:center;">
          <label for="status" style="font-size:0.84rem; margin:0;">Status:</label>
          <select id="status" name="status" onchange="this.form.submit()" style="width:auto; padding:6px 10px; font-size:0.85rem;">
            <option value="">Active &amp; Recovered</option>
            <option value="Active" <?= $status === 'Active' ? 'selected' : '' ?>>Active Only</option>
            <option value="Recovered" <?= $status === 'Recovered' ? 'selected' : '' ?>>Recovered Only</option>
          </select>
        </div>
      </div>
    </form>

    <?php if (empty($items)): ?>
      <div class="empty-state">
        <div class="empty-state-icon"><?= icon('search', 'icon-xl') ?></div>
        <h3>No matching items found</h3>
        <p>Try clearing some filters or search using broader keywords. You can also report a new lost or found item.</p>
        <div style="display:flex; gap:10px; justify-content:center; flex-wrap:wrap;">
          <a href="browse-items.php" class="btn btn-outline">Clear Filters</a>
          <a href="report-lost.php" class="btn btn-primary">Report Lost Item</a>
          <a href="report-found.php" class="btn btn-navy">Report Found Item</a>
        </div>
      </div>
    <?php else: ?>
      <div class="cards-grid">
        <?php foreach ($items as $item): ?>
          <?php include __DIR__ . '/includes/item-card.php'; ?>
        <?php endforeach; ?>
      </div>

      <!-- Pagination -->
      <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Pagination">
          <?php
          $queryBase = $_GET;
          for ($p = 1; $p <= $totalPages; $p++):
              $queryBase['page'] = $p;
              $url = 'browse-items.php?' . http_build_query($queryBase);
          ?>
            <a href="<?= e($url) ?>" class="page-link <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
          <?php endfor; ?>
        </nav>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
