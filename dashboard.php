<?php
/**
 * Personalized User Dashboard
 * Displays summary stats, quick actions, match notifications, incoming claim requests, and recent reports.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireUserLogin();

$userId = currentUserId();

// Handle quick dashboard actions (dismiss match or respond to claim request)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('error', 'Security token expired. Please try again.');
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'dismiss_match') {
            $matchId = (int) ($_POST['match_id'] ?? 0);
            $upd = $pdo->prepare(
                "UPDATE item_matches m
                 INNER JOIN items l ON m.lost_item_id = l.item_id
                 INNER JOIN items f ON m.found_item_id = f.item_id
                 SET m.status = 'Dismissed'
                 WHERE m.match_id = ? AND (l.user_id = ? OR f.user_id = ?)"
            );
            $upd->execute([$matchId, $userId, $userId]);
            setFlash('info', 'Match suggestion dismissed.');
        } elseif ($action === 'update_request') {
            $requestId = (int) ($_POST['request_id'] ?? 0);
            $newStatus = $_POST['request_status'] ?? '';
            if (in_array($newStatus, ['Approved', 'Rejected', 'Resolved'], true)) {
                // Verify ownership of the item
                $chk = $pdo->prepare(
                    'SELECT cr.item_id, i.item_name
                     FROM contact_requests cr
                     INNER JOIN items i ON cr.item_id = i.item_id
                     WHERE cr.request_id = ? AND i.user_id = ?
                     LIMIT 1'
                );
                $chk->execute([$requestId, $userId]);
                $reqRow = $chk->fetch();

                if ($reqRow) {
                    $upd = $pdo->prepare('UPDATE contact_requests SET status = ? WHERE request_id = ?');
                    $upd->execute([$newStatus, $requestId]);

                    if ($newStatus === 'Resolved') {
                        $pdo->prepare("UPDATE items SET status = 'Recovered' WHERE item_id = ?")->execute([$reqRow['item_id']]);
                    }

                    logActivity(
                        $pdo,
                        'User',
                        $userId,
                        $_SESSION['user_name'] ?? 'Member',
                        'Updated Claim Request',
                        "Marked request #{$requestId} on '{$reqRow['item_name']}' as {$newStatus}"
                    );
                    setFlash('success', "Claim request updated to {$newStatus}.");
                }
            }
        }
    }
    header('Location: dashboard.php');
    exit;
}

// Dashboard statistics for current user
$stmtStats = $pdo->prepare(
    "SELECT
        COUNT(*) AS total_reported,
        SUM(CASE WHEN item_type = 'Lost' THEN 1 ELSE 0 END) AS my_lost,
        SUM(CASE WHEN item_type = 'Found' THEN 1 ELSE 0 END) AS my_found,
        SUM(CASE WHEN status = 'Recovered' THEN 1 ELSE 0 END) AS my_recovered
     FROM items
     WHERE user_id = ?"
);
$stmtStats->execute([$userId]);
$stats = $stmtStats->fetch() ?: ['total_reported' => 0, 'my_lost' => 0, 'my_found' => 0, 'my_recovered' => 0];

$matchingCount = getUserMatchNotificationCount($pdo, $userId);

// Suggested matches involving user's active items
$matchStmt = $pdo->prepare(
    "SELECT m.match_id, m.match_score, m.match_reason, m.status AS match_status,
            l.item_id AS lost_id, l.user_id AS lost_owner, l.item_name AS lost_name, l.location AS lost_loc, l.item_date AS lost_date,
            f.item_id AS found_id, f.user_id AS found_owner, f.item_name AS found_name, f.location AS found_loc, f.item_date AS found_date
     FROM item_matches m
     INNER JOIN items l ON m.lost_item_id = l.item_id
     INNER JOIN items f ON m.found_item_id = f.item_id
     WHERE m.status IN ('Suggested', 'Viewed')
       AND l.status = 'Active' AND f.status = 'Active'
       AND (l.user_id = ? OR f.user_id = ?)
     ORDER BY m.match_score DESC, m.created_at DESC
     LIMIT 6"
);
$matchStmt->execute([$userId, $userId]);
$myMatches = $matchStmt->fetchAll();

// Incoming contact / claim requests on items posted by this user
$reqStmt = $pdo->prepare(
    "SELECT cr.*, i.item_name, i.item_type
     FROM contact_requests cr
     INNER JOIN items i ON cr.item_id = i.item_id
     WHERE i.user_id = ?
     ORDER BY cr.created_at DESC
     LIMIT 8"
);
$reqStmt->execute([$userId]);
$incomingRequests = $reqStmt->fetchAll();

// Recent reports by this user
$recentStmt = $pdo->prepare('SELECT * FROM items WHERE user_id = ? ORDER BY created_at DESC LIMIT 5');
$recentStmt->execute([$userId]);
$myRecentItems = $recentStmt->fetchAll();

$pageTitle = 'My Dashboard';
$activePage = 'dashboard';
include __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <h1>Welcome back, <?= e($_SESSION['user_name'] ?? 'Member') ?>!</h1>
    <p><?= e($_SESSION['user_community'] ?? 'Community Member') ?> &bull; Manage your lost &amp; found reports, matches, and claim verifications.</p>
  </div>
</section>

<section class="section">
  <div class="container">

    <!-- 5 Personal Dashboard Stats -->
    <div class="stats-grid-5">
      <div class="stat-card">
        <div class="stat-icon"><?= icon('file-text', 'icon-lg') ?></div>
        <div>
          <div class="stat-value"><?= (int) ($stats['total_reported'] ?? 0) ?></div>
          <div class="stat-label">Total Items Reported</div>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon lost"><?= icon('alert-triangle', 'icon-lg') ?></div>
        <div>
          <div class="stat-value"><?= (int) ($stats['my_lost'] ?? 0) ?></div>
          <div class="stat-label">My Lost Items</div>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon found"><?= icon('layers', 'icon-lg') ?></div>
        <div>
          <div class="stat-value"><?= (int) ($stats['my_found'] ?? 0) ?></div>
          <div class="stat-label">My Found Items</div>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon pending"><?= icon('sparkles', 'icon-lg') ?></div>
        <div>
          <div class="stat-value"><?= $matchingCount ?></div>
          <div class="stat-label">Matching Items</div>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon recovered"><?= icon('award', 'icon-lg') ?></div>
        <div>
          <div class="stat-value"><?= (int) ($stats['my_recovered'] ?? 0) ?></div>
          <div class="stat-label">Recovered Items</div>
        </div>
      </div>
    </div>

    <!-- Quick Action Buttons -->
    <div class="dashboard-quick">
      <a href="report-lost.php" class="btn btn-primary"><?= icon('alert-triangle', 'icon-sm') ?> Report Lost Item</a>
      <a href="report-found.php" class="btn btn-navy"><?= icon('plus-circle', 'icon-sm') ?> Report Found Item</a>
      <a href="browse-items.php" class="btn btn-outline"><?= icon('search', 'icon-sm') ?> Search Items</a>
      <a href="my-reports.php" class="btn btn-light"><?= icon('file-text', 'icon-sm') ?> View My Reports</a>
    </div>

    <!-- Match Notifications -->
    <?php if (!empty($myMatches)): ?>
      <div class="match-banner">
        <div style="display:flex; align-items:center; gap:10px; font-weight:700; color:var(--navy); font-size:1.05rem;">
          <?= icon('bell') ?>
          <span>Possible Match Found! An item similar to your reported belongings has been found or lost.</span>
        </div>
        <?php foreach ($myMatches as $m):
          $isLostOwner = ((int) $m['lost_owner'] === $userId);
          $otherId     = $isLostOwner ? (int) $m['found_id'] : (int) $m['lost_id'];
          $otherName   = $isLostOwner ? $m['found_name'] : $m['lost_name'];
          $otherType   = $isLostOwner ? 'Found' : 'Lost';
          $otherLoc    = $isLostOwner ? $m['found_loc'] : $m['lost_loc'];
          $otherDate   = $isLostOwner ? $m['found_date'] : $m['lost_date'];
          $myItemName  = $isLostOwner ? $m['lost_name'] : $m['found_name'];
        ?>
          <div class="match-item-row">
            <div>
              <span class="badge <?= e(typeBadgeClass($otherType)) ?>"><?= e($otherType) ?></span>
              <strong style="margin-left:6px;"><?= e($otherName) ?></strong>
              <span class="field-hint"> (matches your report: <em><?= e($myItemName) ?></em>)</span>
              <div class="field-hint">
                Similarity: <strong><?= (int) $m['match_score'] ?>%</strong> &bull;
                <?= e($otherLoc) ?> &bull;
                <?= e(formatDate($otherDate)) ?>
              </div>
            </div>
            <div style="display:flex; gap:8px; align-items:center;">
              <a href="item-details.php?id=<?= $otherId ?>" class="btn btn-primary btn-sm">View &amp; Contact</a>
              <form action="dashboard.php" method="post" style="margin:0;">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="dismiss_match">
                <input type="hidden" name="match_id" value="<?= (int) $m['match_id'] ?>">
                <button type="submit" class="btn btn-outline btn-sm">Dismiss</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <!-- Incoming Contact / Claim Requests -->
    <div class="panel" style="margin-bottom:24px;">
      <div class="panel-header">
        <h2>Incoming Verification &amp; Contact Requests</h2>
        <span class="field-hint">Review claimant clues carefully before approving handover</span>
      </div>

      <?php if (empty($incomingRequests)): ?>
        <p class="field-hint" style="margin:0;">No contact or claim requests received on your reports yet.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Item</th>
                <th>From</th>
                <th>Verification Clues &amp; Message</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($incomingRequests as $req): ?>
                <tr>
                  <td>
                    <a href="item-details.php?id=<?= (int) $req['item_id'] ?>"><strong><?= e($req['item_name']) ?></strong></a><br>
                    <span class="badge <?= e(typeBadgeClass($req['item_type'])) ?>"><?= e($req['item_type']) ?></span>
                  </td>
                  <td>
                    <strong><?= e($req['sender_name']) ?></strong><br>
                    <?php if ($req['status'] === 'Approved' || $req['status'] === 'Resolved'): ?>
                      <span class="field-hint"><?= e($req['sender_email']) ?><?= $req['sender_phone'] ? ' &bull; ' . e($req['sender_phone']) : '' ?></span>
                    <?php else: ?>
                      <span class="field-hint">Contact hidden until approved</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <div><strong>Clues:</strong> <?= e($req['verification_details']) ?></div>
                    <div class="field-hint"><strong>Message:</strong> <?= e($req['message']) ?></div>
                  </td>
                  <td><span class="badge <?= e(statusBadgeClass($req['status'])) ?>"><?= e($req['status']) ?></span></td>
                  <td>
                    <?php if ($req['status'] === 'Pending'): ?>
                      <div style="display:flex; gap:6px; flex-wrap:wrap;">
                        <form action="dashboard.php" method="post" style="margin:0;">
                          <?= csrfField() ?>
                          <input type="hidden" name="action" value="update_request">
                          <input type="hidden" name="request_id" value="<?= (int) $req['request_id'] ?>">
                          <input type="hidden" name="request_status" value="Approved">
                          <button type="submit" class="btn btn-success btn-sm">Approve</button>
                        </form>
                        <form action="dashboard.php" method="post" style="margin:0;">
                          <?= csrfField() ?>
                          <input type="hidden" name="action" value="update_request">
                          <input type="hidden" name="request_id" value="<?= (int) $req['request_id'] ?>">
                          <input type="hidden" name="request_status" value="Rejected">
                          <button type="submit" class="btn btn-danger btn-sm">Reject</button>
                        </form>
                      </div>
                    <?php elseif ($req['status'] === 'Approved'): ?>
                      <form action="dashboard.php" method="post" style="margin:0;">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="update_request">
                        <input type="hidden" name="request_id" value="<?= (int) $req['request_id'] ?>">
                        <input type="hidden" name="request_status" value="Resolved">
                        <button type="submit" class="btn btn-primary btn-sm">Mark Recovered</button>
                      </form>
                    <?php else: ?>
                      <span class="field-hint">Completed</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

    <!-- Recent Reports Summary -->
    <div class="panel">
      <div class="panel-header">
        <h2>My Recent Reports</h2>
        <a href="my-reports.php" class="btn btn-light btn-sm">Manage All My Reports &rarr;</a>
      </div>

      <?php if (empty($myRecentItems)): ?>
        <div class="empty-state">
          <div class="empty-state-icon"><?= icon('file-text', 'icon-xl') ?></div>
          <h3>You haven't reported any items yet</h3>
          <p>Use the quick buttons above to report a lost belonging or a found item.</p>
          <a href="report-lost.php" class="btn btn-primary">Report Lost Item</a>
        </div>
      <?php else: ?>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Item Name</th>
                <th>Type</th>
                <th>Category</th>
                <th>Location</th>
                <th>Date</th>
                <th>Status</th>
                <th>View</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($myRecentItems as $it): ?>
                <tr>
                  <td><strong><?= e($it['item_name']) ?></strong></td>
                  <td><span class="badge <?= e(typeBadgeClass($it['item_type'])) ?>"><?= e($it['item_type']) ?></span></td>
                  <td><?= e($it['category']) ?></td>
                  <td><?= e($it['location']) ?></td>
                  <td><?= e(formatDate($it['item_date'])) ?></td>
                  <td><span class="badge <?= e(statusBadgeClass($it['status'])) ?>"><?= e($it['status']) ?></span></td>
                  <td><a href="item-details.php?id=<?= (int) $it['item_id'] ?>" class="btn btn-outline btn-sm">Details</a></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
