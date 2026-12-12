<?php
/**
 * Item Details Page
 * Displays complete item details while protecting sensitive contact information.
 * Allows users to submit a secure Contact / Claim Request with ownership verification details.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$itemId = (int) ($_GET['id'] ?? 0);
if ($itemId <= 0) {
    setFlash('error', 'Invalid item selected.');
    header('Location: browse-items.php');
    exit;
}

$stmt = $pdo->prepare(
    "SELECT i.*, u.full_name AS poster_name, u.community_name
     FROM items i
     INNER JOIN users u ON i.user_id = u.user_id
     WHERE i.item_id = ?
     LIMIT 1"
);
$stmt->execute([$itemId]);
$item = $stmt->fetch();

if (!$item || ($item['status'] === 'Rejected' && !isAdminLoggedIn() && currentUserId() !== (int) $item['user_id'])) {
    setFlash('error', 'Item report not found or no longer available.');
    header('Location: browse-items.php');
    exit;
}

$isOwner = isUserLoggedIn() && currentUserId() === (int) $item['user_id'];

// Handle Contact / Claim Request Submission
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'send_request') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Security token expired. Please try again.';
    } else {
        $senderName  = trim($_POST['sender_name'] ?? '');
        $senderEmail = trim($_POST['sender_email'] ?? '');
        $senderPhone = trim($_POST['sender_phone'] ?? '');
        $verifyInfo  = trim($_POST['verification_details'] ?? '');
        $message     = trim($_POST['message'] ?? '');

        if ($senderName === '' || mb_strlen($senderName) < 2) {
            $errors[] = 'Please enter your full name.';
        }
        if (!filter_var($senderEmail, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if ($verifyInfo === '' || mb_strlen($verifyInfo) < 8) {
            $errors[] = 'Please provide identifying details to verify ownership or help the reporter.';
        }
        if ($message === '' || mb_strlen($message) < 5) {
            $errors[] = 'Please include a short message.';
        }

        if (empty($errors)) {
            $ins = $pdo->prepare(
                'INSERT INTO contact_requests
                 (item_id, sender_user_id, sender_name, sender_email, sender_phone, verification_details, message, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, "Pending")'
            );
            $ins->execute([
                $itemId,
                currentUserId(),
                $senderName,
                $senderEmail,
                $senderPhone !== '' ? $senderPhone : null,
                $verifyInfo,
                $message,
            ]);

            logActivity(
                $pdo,
                isUserLoggedIn() ? 'User' : 'System',
                currentUserId(),
                $senderName,
                'Sent Claim/Contact Request',
                "Submitted verification request for Item #{$itemId} ({$item['item_name']})"
            );

            setFlash('success', 'Your verification and contact request has been sent securely! The reporter or administrator will review your details.');
            header('Location: item-details.php?id=' . $itemId);
            exit;
        }
    }
}

// Fetch any suggested matches for this item
if ($item['item_type'] === 'Lost') {
    $matchStmt = $pdo->prepare(
        "SELECT m.match_score, m.match_reason, i.*
         FROM item_matches m
         INNER JOIN items i ON m.found_item_id = i.item_id
         WHERE m.lost_item_id = ? AND m.status <> 'Dismissed' AND i.status = 'Active'
         ORDER BY m.match_score DESC
         LIMIT 5"
    );
} else {
    $matchStmt = $pdo->prepare(
        "SELECT m.match_score, m.match_reason, i.*
         FROM item_matches m
         INNER JOIN items i ON m.lost_item_id = i.item_id
         WHERE m.found_item_id = ? AND m.status <> 'Dismissed' AND i.status = 'Active'
         ORDER BY m.match_score DESC
         LIMIT 5"
    );
}
$matchStmt->execute([$itemId]);
$possibleMatches = $matchStmt->fetchAll();

// Additional images if uploaded
$imgStmt = $pdo->prepare('SELECT image_path FROM item_images WHERE item_id = ? ORDER BY is_primary DESC, image_id ASC');
$imgStmt->execute([$itemId]);
$images = $imgStmt->fetchAll(PDO::FETCH_COLUMN);
$primaryImage = !empty($images) ? $images[0] : $item['image_path'];

$pageTitle = $item['item_name'];
$activePage = 'browse';
include __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="container" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
    <div>
      <h1><?= e($item['item_name']) ?></h1>
      <p>Report #<?= (int) $item['item_id'] ?> &bull; <?= e($item['item_type']) ?> Item &bull; <?= e($item['category']) ?></p>
    </div>
    <a href="browse-items.php" class="btn btn-outline" style="background:rgba(255,255,255,0.12); color:#fff; border-color:rgba(255,255,255,0.35);">
      &larr; Back to Browse
    </a>
  </div>
</section>

<section class="section">
  <div class="container">

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error">
        <span class="alert-icon"><?= icon('alert-triangle') ?></span>
        <div class="alert-text">
          <strong>Please fix the following:</strong>
          <ul style="margin:6px 0 0 18px; padding:0;">
            <?php foreach ($errors as $err): ?>
              <li><?= e($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    <?php endif; ?>

    <?php if (!empty($possibleMatches)): ?>
      <div class="match-banner">
        <div style="display:flex; align-items:center; gap:10px; font-weight:700; color:var(--navy); font-size:1.05rem;">
          <?= icon('sparkles') ?>
          <span>Possible Match Found! An item similar to <?= $item['item_type'] === 'Lost' ? 'these lost belongings' : 'this found item' ?> has been reported.</span>
        </div>
        <p class="field-hint" style="margin:6px 0 0;">Matches are suggested automatically based on name, category, location, and date. Ownership is never confirmed automatically.</p>
        <?php foreach ($possibleMatches as $m): ?>
          <div class="match-item-row">
            <div>
              <span class="badge <?= e(typeBadgeClass($m['item_type'])) ?>"><?= e($m['item_type']) ?></span>
              <strong style="margin-left:6px;"><?= e($m['item_name']) ?></strong>
              <div class="field-hint">
                Similarity: <strong><?= (int) $m['match_score'] ?>%</strong> &bull;
                <?= e($m['location']) ?> &bull;
                <?= e(formatDate($m['item_date'])) ?>
                <?php if (!empty($m['match_reason'])): ?>
                  &bull; <?= e($m['match_reason']) ?>
                <?php endif; ?>
              </div>
            </div>
            <a href="item-details.php?id=<?= (int) $m['item_id'] ?>" class="btn btn-primary btn-sm">
              View Matching Report
            </a>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="details-grid">
      <!-- Left: Item Photograph -->
      <div class="details-image-card">
        <img src="<?= e(resolvePath($primaryImage)) ?>" alt="<?= e($item['item_name']) ?>">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-top:12px; padding:0 4px;">
          <span class="badge <?= e(typeBadgeClass($item['item_type'])) ?>"><?= e($item['item_type']) ?> Report</span>
          <span class="badge <?= e(statusBadgeClass($item['status'])) ?>">Status: <?= e($item['status']) ?></span>
        </div>
      </div>

      <!-- Right: Specifications & Secure Contact -->
      <div class="panel">
        <div class="panel-header">
          <h2>Item Information</h2>
          <span class="field-hint">Posted <?= e(formatDate($item['created_at'])) ?></span>
        </div>

        <p style="margin-top:0; color:var(--text-main);"><?= nl2br(e($item['description'])) ?></p>

        <div class="details-specs">
          <div class="spec-box">
            <div class="spec-label">Category</div>
            <div class="spec-value"><?= e($item['category']) ?></div>
          </div>
          <div class="spec-box">
            <div class="spec-label"><?= $item['item_type'] === 'Lost' ? 'Lost Location' : 'Found Location' ?></div>
            <div class="spec-value"><?= e($item['location']) ?></div>
          </div>
          <div class="spec-box">
            <div class="spec-label"><?= $item['item_type'] === 'Lost' ? 'Date Lost' : 'Date Found' ?></div>
            <div class="spec-value"><?= e(formatDate($item['item_date'])) ?></div>
          </div>
          <div class="spec-box">
            <div class="spec-label">Current Status</div>
            <div class="spec-value"><?= e($item['status']) ?></div>
          </div>
          <div class="spec-box" style="grid-column: 1 / -1;">
            <div class="spec-label">Posted By</div>
            <div class="spec-value"><?= e($item['poster_name']) ?> &mdash; <?= e($item['community_name']) ?></div>
          </div>
        </div>

        <?php if ($isOwner || isAdminLoggedIn()): ?>
          <div class="alert alert-info">
            <span class="alert-icon"><?= icon('info') ?></span>
            <div class="alert-text">
              <strong>Private Reporter Details (Visible only to you / Admin):</strong><br>
              Contact Info: <?= e($item['contact_info']) ?><br>
              <?php if (!empty($item['additional_details'])): ?>
                Verification / Extra Details: <?= e($item['additional_details']) ?>
              <?php endif; ?>
            </div>
          </div>
        <?php else: ?>
          <div class="privacy-note">
            <?= icon('lock') ?>
            <span>
              <strong>Privacy Protected:</strong> Personal phone numbers, email addresses, and private verification clues are hidden publicly to prevent fraudulent claims.
            </span>
          </div>
        <?php endif; ?>

        <?php if ($item['status'] === 'Recovered'): ?>
          <div class="alert alert-success">
            <span class="alert-icon"><?= icon('check-circle') ?></span>
            <span class="alert-text">This item has already been marked as <strong>Recovered / Returned</strong> to its rightful owner.</span>
          </div>
        <?php elseif (!$isOwner): ?>
          <div style="display:flex; gap:12px; flex-wrap:wrap; margin-top:16px;">
            <button type="button" class="btn btn-primary btn-lg" data-modal-open="contactModal">
              <?= icon('mail') ?>
              <?= $item['item_type'] === 'Found' ? 'Claim Item / Send Verification Request' : 'Contact Reporter (I Found This)' ?>
            </button>
          </div>
        <?php else: ?>
          <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:16px;">
            <a href="my-reports.php" class="btn btn-primary">Manage My Report &amp; Claim Requests</a>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<!-- Secure Contact & Verification Request Modal -->
<div class="modal-backdrop <?= !empty($errors) ? 'open' : '' ?>" id="contactModal" role="dialog" aria-modal="true" aria-labelledby="contactModalTitle">
  <div class="modal-card">
    <div class="panel-header">
      <h3 id="contactModalTitle">
        <?= $item['item_type'] === 'Found' ? 'Verify Ownership &amp; Request Contact' : 'Contact Item Reporter' ?>
      </h3>
      <button type="button" class="alert-close" data-modal-close aria-label="Close modal">&times;</button>
    </div>

    <p class="field-hint" style="margin-top:0;">
      To protect against false claims, please provide specific identifying details (such as color marks, sticker, serial digits, contents inside, or lockscreen details).
    </p>

    <form action="item-details.php?id=<?= (int) $item['item_id'] ?>" method="post" data-validate="true">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="send_request">

      <div class="form-group">
        <label for="sender_name">Your Full Name <span class="req">*</span></label>
        <input type="text" id="sender_name" name="sender_name" required value="<?= e($_POST['sender_name'] ?? ($_SESSION['user_name'] ?? '')) ?>">
      </div>

      <div class="form-grid" style="margin-bottom:16px;">
        <div class="form-group">
          <label for="sender_email">Your Email <span class="req">*</span></label>
          <input type="email" id="sender_email" name="sender_email" required value="<?= e($_POST['sender_email'] ?? ($_SESSION['user_email'] ?? '')) ?>">
        </div>
        <div class="form-group">
          <label for="sender_phone">Phone Number</label>
          <input type="tel" id="sender_phone" name="sender_phone" value="<?= e($_POST['sender_phone'] ?? ($_SESSION['user_phone'] ?? '')) ?>" placeholder="Optional">
        </div>
      </div>

      <div class="form-group">
        <label for="verification_details">Additional Identifying / Verification Details <span class="req">*</span></label>
        <textarea id="verification_details" name="verification_details" rows="3" required placeholder="Describe unique marks, contents, serial number, wallpaper, or exact handover location..."><?= e($_POST['verification_details'] ?? '') ?></textarea>
      </div>

      <div class="form-group">
        <label for="message">Message <span class="req">*</span></label>
        <textarea id="message" name="message" rows="3" required placeholder="Explain how and when you can verify and collect/return the item..."><?= e($_POST['message'] ?? '') ?></textarea>
      </div>

      <div style="display:flex; justify-content:flex-end; gap:10px;">
        <button type="button" class="btn btn-outline" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary"><?= icon('shield-check', 'icon-sm') ?> Send Secure Request</button>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
