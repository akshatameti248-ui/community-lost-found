<?php
/**
 * My Reports & Recovered Item History Page
 * Allows members to update status (Mark Recovered / Reopen), delete reports,
 * and view their sent claim requests and recovered item history.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireUserLogin();

$userId = currentUserId();

// Handle status update or deletion of user's own item
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('error', 'Security token expired. Please try again.');
    } else {
        $action = $_POST['action'] ?? '';
        $itemId = (int) ($_POST['item_id'] ?? 0);

        $ownStmt = $pdo->prepare('SELECT item_id, item_name, status FROM items WHERE item_id = ? AND user_id = ? LIMIT 1');
        $ownStmt->execute([$itemId, $userId]);
        $ownedItem = $ownStmt->fetch();

        if ($ownedItem) {
            if ($action === 'mark_recovered') {
                $pdo->prepare("UPDATE items SET status = 'Recovered' WHERE item_id = ? AND user_id = ?")
                    ->execute([$itemId, $userId]);
                logActivity($pdo, 'User', $userId, $_SESSION['user_name'] ?? 'Member', 'Marked Item Recovered', "Item #{$itemId}: {$ownedItem['item_name']}");
                setFlash('success', "'{$ownedItem['item_name']}' marked as Recovered / Returned!");
            } elseif ($action === 'mark_active') {
                $pdo->prepare("UPDATE items SET status = 'Active' WHERE item_id = ? AND user_id = ?")
                    ->execute([$itemId, $userId]);
                logActivity($pdo, 'User', $userId, $_SESSION['user_name'] ?? 'Member', 'Reopened Item', "Item #{$itemId}: {$ownedItem['item_name']}");
                setFlash('info', "'{$ownedItem['item_name']}' reopened as Active.");
            } elseif ($action === 'delete_item') {
                $pdo->prepare('DELETE FROM items WHERE item_id = ? AND user_id = ?')->execute([$itemId, $userId]);
                logActivity($pdo, 'User', $userId, $_SESSION['user_name'] ?? 'Member', 'Deleted Report', "Deleted Item #{$itemId}: {$ownedItem['item_name']}");
                setFlash('info', 'Report deleted successfully.');
            }
        }
    }
    header('Location: my-reports.php');
    exit;
}

$filterType = $_GET['type'] ?? '';

$sql = 'SELECT * FROM items WHERE user_id = ?';
$params = [$userId];
if (in_array($filterType, ['Lost', 'Found'], true)) {
    $sql .= ' AND item_type = ?';
    $params[] = $filterType;
}
$sql .= ' ORDER BY created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$myItems = $stmt->fetchAll();

// Recovered item history (user's recovered items)
$recStmt = $pdo->prepare("SELECT * FROM items WHERE user_id = ? AND status = 'Recovered' ORDER BY updated_at DESC");
$recStmt->execute([$userId]);
$recoveredHistory = $recStmt->fetchAll();

// Claim requests sent by this user
$sentStmt = $pdo->prepare(
    'SELECT cr.*, i.item_name, i.item_type, i.status AS item_status
     FROM contact_requests cr
     INNER JOIN items i ON cr.item_id = i.item_id
     WHERE cr.sender_user_id = ?
     ORDER BY cr.created_at DESC'
);
$sentStmt->execute([$userId]);
$sentRequests = $sentStmt->fetchAll();

$pageTitle = 'My Reports & History';
$activePage = 'my-reports';
include __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="container" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
    <div>
      <h1>My Reports &amp; Recovery History</h1>
      <p>Track status updates, mark items as returned, and view your sent verification requests.</p>
    </div>
    <div style="display:flex; gap:10px;">
      <a href="report-lost.php" class="btn btn-outline" style="background:#fff; color:var(--navy);">+ Report Lost</a>
      <a href="report-found.php" class="btn btn-primary">+ Report Found</a>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">

    <!-- Filter Tabs -->
    <div style="display:flex; gap:10px; margin-bottom:20px; flex-wrap:wrap;">
      <a href="my-reports.php" class="btn btn-sm <?= $filterType === '' ? 'btn-primary' : 'btn-outline' ?>">All Reports (<?= count($myItems) ?>)</a>
      <a href="my-reports.php?type=Lost" class="btn btn-sm <?= $filterType === 'Lost' ? 'btn-primary' : 'btn-outline' ?>">Lost Only</a>
      <a href="my-reports.php?type=Found" class="btn btn-sm <?= $filterType === 'Found' ? 'btn-primary' : 'btn-outline' ?>">Found Only</a>
    </div>

    <div class="panel" style="margin-bottom:28px;">
      <div class="panel-header">
        <h2>All Submitted Reports</h2>
      </div>

      <?php if (empty($myItems)): ?>
        <div class="empty-state">
          <div class="empty-state-icon"><?= icon('file-text', 'icon-xl') ?></div>
          <h3>No reports found</h3>
          <p>Start by reporting a lost or found item in your community.</p>
          <a href="report-lost.php" class="btn btn-primary">Report Lost Item</a>
        </div>
      <?php else: ?>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Item</th>
                <th>Type</th>
                <th>Category &amp; Location</th>
                <th>Date</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($myItems as $item): ?>
                <tr>
                  <td>
                    <div style="display:flex; align-items:center; gap:10px;">
                      <img src="<?= e(resolvePath($item['image_path'])) ?>" alt="" style="width:46px; height:46px; object-fit:cover; border-radius:8px; border:1px solid var(--border);">
                      <div>
                        <a href="item-details.php?id=<?= (int) $item['item_id'] ?>"><strong><?= e($item['item_name']) ?></strong></a>
                        <div class="field-hint">Report #<?= (int) $item['item_id'] ?></div>
                      </div>
                    </div>
                  </td>
                  <td><span class="badge <?= e(typeBadgeClass($item['item_type'])) ?>"><?= e($item['item_type']) ?></span></td>
                  <td>
                    <div><?= e($item['category']) ?></div>
                    <div class="field-hint"><?= e($item['location']) ?></div>
                  </td>
                  <td><?= e(formatDate($item['item_date'])) ?></td>
                  <td><span class="badge <?= e(statusBadgeClass($item['status'])) ?>"><?= e($item['status']) ?></span></td>
                  <td>
                    <div style="display:flex; gap:6px; flex-wrap:wrap;">
                      <a href="item-details.php?id=<?= (int) $item['item_id'] ?>" class="btn btn-outline btn-sm">View</a>
                      <?php if ($item['status'] === 'Active'): ?>
                        <form action="my-reports.php" method="post" style="margin:0;">
                          <?= csrfField() ?>
                          <input type="hidden" name="action" value="mark_recovered">
                          <input type="hidden" name="item_id" value="<?= (int) $item['item_id'] ?>">
                          <button type="submit" class="btn btn-success btn-sm">Mark Recovered</button>
                        </form>
                      <?php elseif ($item['status'] === 'Recovered'): ?>
                        <form action="my-reports.php" method="post" style="margin:0;">
                          <?= csrfField() ?>
                          <input type="hidden" name="action" value="mark_active">
                          <input type="hidden" name="item_id" value="<?= (int) $item['item_id'] ?>">
                          <button type="submit" class="btn btn-light btn-sm">Reopen</button>
                        </form>
                      <?php endif; ?>
                      <form action="my-reports.php" method="post" style="margin:0;">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="delete_item">
                        <input type="hidden" name="item_id" value="<?= (int) $item['item_id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm" data-confirm="Delete this report permanently?">Delete</button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

    <div class="two-col">
      <!-- Recovered Item History -->
      <div class="panel">
        <div class="panel-header">
          <h3>Recovered Item History</h3>
          <span class="badge badge-recovered"><?= count($recoveredHistory) ?> Returned</span>
        </div>
        <?php if (empty($recoveredHistory)): ?>
          <p class="field-hint" style="margin:0;">No recovered items in your history yet.</p>
        <?php else: ?>
          <ul class="hero-checklist" style="margin:0;">
            <?php foreach ($recoveredHistory as $rec): ?>
              <li>
                <?= icon('award', 'icon-sm') ?>
                <div>
                  <strong><?= e($rec['item_name']) ?></strong> (<?= e($rec['item_type']) ?>)<br>
                  <span class="field-hint"><?= e($rec['location']) ?> &bull; Updated <?= e(formatDate($rec['updated_at'])) ?></span>
                </div>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>

      <!-- Sent Claim Requests -->
      <div class="panel">
        <div class="panel-header">
          <h3>My Sent Claim / Contact Requests</h3>
        </div>
        <?php if (empty($sentRequests)): ?>
          <p class="field-hint" style="margin:0;">You have not sent any verification or contact requests yet.</p>
        <?php else: ?>
          <div style="display:grid; gap:12px;">
            <?php foreach ($sentRequests as $sr): ?>
              <div class="spec-box">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
                  <a href="item-details.php?id=<?= (int) $sr['item_id'] ?>"><strong><?= e($sr['item_name']) ?></strong></a>
                  <span class="badge <?= e(statusBadgeClass($sr['status'])) ?>"><?= e($sr['status']) ?></span>
                </div>
                <div class="field-hint" style="margin-top:4px;">Sent <?= e(formatDate($sr['created_at'], true)) ?></div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
