<?php
/**
 * Report Lost Item Page
 * Saves report in MySQL, uploads photo safely, logs activity,
 * and automatically checks for possible matching Found items.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireUserLogin();

$pageTitle = 'Report Lost Item';
$activePage = 'report-lost';
$errors = [];
$submittedItem = null;
$foundMatches = [];

$itemName          = trim($_POST['item_name'] ?? '');
$category          = trim($_POST['category'] ?? '');
$description       = trim($_POST['description'] ?? '');
$location          = trim($_POST['location'] ?? '');
$itemDate          = trim($_POST['item_date'] ?? date('Y-m-d'));
$additionalDetails = trim($_POST['additional_details'] ?? '');
$defaultContact    = trim(($_SESSION['user_email'] ?? '') . ' | ' . ($_SESSION['user_phone'] ?? ''));
$contactInfo       = trim($_POST['contact_info'] ?? $defaultContact);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Security token expired. Please try again.';
    } else {
        if ($itemName === '' || mb_strlen($itemName) < 2) {
            $errors[] = 'Please enter the Item Name.';
        }
        if (!in_array($category, ITEM_CATEGORIES, true)) {
            $errors[] = 'Please select a valid Item Category.';
        }
        if ($description === '' || mb_strlen($description) < 10) {
            $errors[] = 'Please provide a clear description (at least 10 characters).';
        }
        if ($location === '' || mb_strlen($location) < 2) {
            $errors[] = 'Please enter the Lost Location.';
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $itemDate) || $itemDate > date('Y-m-d')) {
            $errors[] = 'Please enter a valid Date Lost (cannot be in the future).';
        }
        if ($contactInfo === '') {
            $errors[] = 'Please provide your Contact Information.';
        }

        $uploadedPath = null;
        if (empty($errors) && isset($_FILES['item_image'])) {
            $uploadRes = handleImageUpload($_FILES['item_image'], __DIR__);
            if (!$uploadRes['success']) {
                $errors[] = $uploadRes['error'];
            } else {
                $uploadedPath = $uploadRes['path'];
            }
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare(
                'INSERT INTO items
                 (user_id, item_name, category, description, location, item_date, item_type, image_path, additional_details, contact_info, status, admin_verified)
                 VALUES (?, ?, ?, ?, ?, ?, "Lost", ?, ?, ?, "Active", 0)'
            );
            $stmt->execute([
                currentUserId(),
                $itemName,
                $category,
                $description,
                $location,
                $itemDate,
                $uploadedPath,
                $additionalDetails !== '' ? $additionalDetails : null,
                $contactInfo,
            ]);
            $newItemId = (int) $pdo->lastInsertId();

            if ($uploadedPath !== null) {
                $imgStmt = $pdo->prepare('INSERT INTO item_images (item_id, image_path, is_primary) VALUES (?, ?, 1)');
                $imgStmt->execute([$newItemId, $uploadedPath]);
            }

            logActivity(
                $pdo,
                'User',
                currentUserId(),
                $_SESSION['user_name'] ?? 'Member',
                'Reported Lost Item',
                "Reported lost item #{$newItemId}: {$itemName}"
            );

            $foundMatches = findAndRecordMatches($pdo, $newItemId);
            $submittedItem = [
                'item_id'   => $newItemId,
                'item_name' => $itemName,
            ];
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <h1>Report a Lost Item</h1>
    <p>Provide accurate details so community members and our matching system can help locate your belonging.</p>
  </div>
</section>

<section class="section">
  <div class="container" style="max-width:860px;">

    <?php if ($submittedItem !== null): ?>
      <div class="alert alert-success">
        <span class="alert-icon"><?= icon('check-circle') ?></span>
        <div class="alert-text">
          <strong>Lost Item Report Submitted Successfully!</strong><br>
          Your report for <strong><?= e($submittedItem['item_name']) ?></strong> is now live in the Lost Items section.
          <div style="margin-top:10px; display:flex; gap:10px; flex-wrap:wrap;">
            <a href="item-details.php?id=<?= (int) $submittedItem['item_id'] ?>" class="btn btn-primary btn-sm">View My Report</a>
            <a href="browse-items.php?type=Lost" class="btn btn-outline btn-sm">Browse Lost Items</a>
            <a href="dashboard.php" class="btn btn-light btn-sm">Go to Dashboard</a>
          </div>
        </div>
      </div>

      <?php if (!empty($foundMatches)): ?>
        <div class="match-banner">
          <div style="display:flex; align-items:center; gap:10px; font-weight:700; color:var(--navy); font-size:1.08rem;">
            <?= icon('sparkles') ?>
            <span>Possible Match Found! An item similar to your lost belongings has been reported.</span>
          </div>
          <p class="field-hint" style="margin:6px 0 0;">Review the matching report(s) below and send a verification request to confirm ownership.</p>
          <?php foreach ($foundMatches as $match): ?>
            <div class="match-item-row">
              <div>
                <span class="badge badge-found">Found</span>
                <strong style="margin-left:6px;"><?= e($match['item_name']) ?></strong>
                <div class="field-hint">
                  Match Score: <strong><?= (int) $match['match_score'] ?>%</strong> &bull;
                  Location: <?= e($match['location']) ?> &bull;
                  Date Found: <?= e(formatDate($match['item_date'])) ?>
                </div>
              </div>
              <a href="item-details.php?id=<?= (int) $match['item_id'] ?>" class="btn btn-primary btn-sm">
                View Match &amp; Send Request
              </a>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    <?php else: ?>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
          <span class="alert-icon"><?= icon('alert-triangle') ?></span>
          <div class="alert-text">
            <strong>Please fix the following errors:</strong>
            <ul style="margin:6px 0 0 18px; padding:0;">
              <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        </div>
      <?php endif; ?>

      <div class="panel">
        <div class="panel-header">
          <h2>Lost Item Details</h2>
          <span class="badge badge-lost">Lost Report</span>
        </div>

        <form action="report-lost.php" method="post" enctype="multipart/form-data" data-validate="true">
          <?= csrfField() ?>

          <div class="form-grid" style="margin-bottom:16px;">
            <div class="form-group">
              <label for="item_name">Item Name <span class="req">*</span></label>
              <input type="text" id="item_name" name="item_name" required value="<?= e($itemName) ?>" placeholder="e.g., Samsung Galaxy A54 Smartphone">
            </div>

            <div class="form-group">
              <label for="category">Item Category <span class="req">*</span></label>
              <select id="category" name="category" required>
                <option value="">-- Select Category --</option>
                <?php foreach (ITEM_CATEGORIES as $cat): ?>
                  <option value="<?= e($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group">
              <label for="location">Lost Location <span class="req">*</span></label>
              <input type="text" id="location" name="location" required value="<?= e($location) ?>" placeholder="e.g., Central Library 2nd Floor">
            </div>

            <div class="form-group">
              <label for="item_date">Date Lost <span class="req">*</span></label>
              <input type="date" id="item_date" name="item_date" required max="<?= date('Y-m-d') ?>" value="<?= e($itemDate) ?>">
            </div>

            <div class="form-group full">
              <label for="description">Item Description <span class="req">*</span></label>
              <textarea id="description" name="description" rows="4" required placeholder="Describe color, brand, size, model, visible marks, or anything distinctive..."><?= e($description) ?></textarea>
            </div>

            <div class="form-group full">
              <label for="additional_details">Additional Identification Details</label>
              <textarea id="additional_details" name="additional_details" rows="2" placeholder="Private ownership clues (e.g., wallpaper, initials inside, last 4 serial digits) — kept hidden from public view."><?= e($additionalDetails) ?></textarea>
              <span class="field-hint">Hidden publicly; used by finders and admins to verify ownership.</span>
            </div>

            <div class="form-group full">
              <label for="contact_info">Contact Information <span class="req">*</span></label>
              <input type="text" id="contact_info" name="contact_info" required value="<?= e($contactInfo) ?>" placeholder="Email / Phone for verified handover">
              <span class="field-hint">Protected from public display; shared only during verified recovery.</span>
            </div>

            <div class="form-group full">
              <label for="item_image">Upload Item Photograph (Optional, max 5 MB)</label>
              <div class="upload-box">
                <input type="file" id="item_image" name="item_image" accept="image/jpeg,image/png,image/gif,image/webp" data-preview-target="lostPreview">
                <div class="field-hint" style="margin-top:6px;">Supported formats: JPG, PNG, GIF, WEBP</div>
                <img id="lostPreview" class="upload-preview" alt="Uploaded item preview">
              </div>
            </div>
          </div>

          <div style="display:flex; gap:12px; justify-content:flex-end; flex-wrap:wrap;">
            <a href="dashboard.php" class="btn btn-outline">Cancel</a>
            <button type="submit" class="btn btn-primary btn-lg">
              <?= icon('alert-triangle', 'icon-sm') ?> Submit Lost Item Report
            </button>
          </div>
        </form>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
