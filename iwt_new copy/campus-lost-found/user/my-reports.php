<?php
/**
 * My Reports — Manage Own Lost & Found Posts
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';

$user = require_login(true);
$uid = (int)$user['id'];
$db = getDB();

// Handle POST actions (mark returned, close, delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Security verification failed. Please try again.');
        redirect('user/my-reports.php');
    }

    $action = (string)($_POST['action'] ?? '');
    $itemId = (int)($_POST['item_id'] ?? 0);

    $ownStmt = $db->prepare('SELECT * FROM items WHERE id = ? AND user_id = ? LIMIT 1');
    $ownStmt->execute([$itemId, $uid]);
    $item = $ownStmt->fetch();

    if (!$item) {
        set_flash('error', 'Report not found or permission denied.');
        redirect('user/my-reports.php');
    }

    if ($action === 'mark_returned') {
        $db->prepare("UPDATE items SET status = 'returned' WHERE id = ?")->execute([$itemId]);
        $db->prepare("UPDATE claims SET status = 'returned', returned_at = NOW() WHERE item_id = ? AND status = 'approved'")->execute([$itemId]);
        set_flash('success', 'Item "' . $item['title'] . '" marked as Successfully Returned!');
        redirect('user/my-reports.php');
    }

    if ($action === 'delete_item') {
        delete_uploaded_file($item['image_path']);
        $db->prepare('DELETE FROM items WHERE id = ? AND user_id = ?')->execute([$itemId, $uid]);
        set_flash('success', 'Your item report has been deleted.');
        redirect('user/my-reports.php');
    }
}

$typeFilter = in_array($_GET['type'] ?? '', ['lost', 'found'], true) ? $_GET['type'] : '';
$statusFilter = in_array($_GET['status'] ?? '', ['open', 'claimed', 'returned', 'closed'], true) ? $_GET['status'] : '';

$where = ['i.user_id = ?'];
$params = [$uid];
if ($typeFilter !== '') {
    $where[] = 'i.type = ?';
    $params[] = $typeFilter;
}
if ($statusFilter !== '') {
    $where[] = 'i.status = ?';
    $params[] = $statusFilter;
}

$sql = "SELECT i.*, c.name AS category_name,
               (SELECT COUNT(*) FROM claims cl WHERE cl.item_id = i.id AND cl.status = 'pending') AS pending_claims,
               (SELECT COUNT(*) FROM claims cl2 WHERE cl2.item_id = i.id) AS total_claims
        FROM items i
        INNER JOIN categories c ON c.id = i.category_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY i.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();

$pageTitle = 'My Reports';
$isDashboard = true;
$userSidebarActive = 'reports';

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/dashboard-sidebar.php';
?>

<div class="dash-header">
    <div>
        <h1>My Reports</h1>
        <p>Manage your lost and found item posts, track approvals, review claims, or mark items as returned.</p>
    </div>
    <div class="dash-actions">
        <a href="<?= e(app_url('report-lost.php')) ?>" class="btn btn-navy btn-sm"><?= icon('plus') ?> Report Lost</a>
        <a href="<?= e(app_url('report-found.php')) ?>" class="btn btn-primary btn-sm"><?= icon('sparkles') ?> Report Found</a>
    </div>
</div>

<div class="panel-card">
    <div class="panel-head">
        <h2>All Submitted Items (<?= count($reports) ?>)</h2>
        <form method="get" action="<?= e(app_url('user/my-reports.php')) ?>" class="inline-filter-bar">
            <select name="type" class="form-select">
                <option value="">All Types</option>
                <option value="lost" <?= $typeFilter === 'lost' ? 'selected' : '' ?>>Lost</option>
                <option value="found" <?= $typeFilter === 'found' ? 'selected' : '' ?>>Found</option>
            </select>
            <select name="status" class="form-select">
                <option value="">All Statuses</option>
                <option value="open" <?= $statusFilter === 'open' ? 'selected' : '' ?>>Open</option>
                <option value="claimed" <?= $statusFilter === 'claimed' ? 'selected' : '' ?>>Claim In Progress</option>
                <option value="returned" <?= $statusFilter === 'returned' ? 'selected' : '' ?>>Returned</option>
                <option value="closed" <?= $statusFilter === 'closed' ? 'selected' : '' ?>>Closed</option>
            </select>
            <button type="submit" class="btn btn-outline btn-sm">Apply</button>
            <a href="<?= e(app_url('user/my-reports.php')) ?>" class="btn btn-ghost btn-sm">Reset</a>
        </form>
    </div>

    <?php if ($reports === []): ?>
        <div class="panel-body">
            <div class="empty-state">
                <h3>No reports match this filter</h3>
                <p>Report a lost or found belonging to get started.</p>
                <a href="<?= e(app_url('report-lost.php')) ?>" class="btn btn-primary">Post New Report</a>
            </div>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Category &amp; Location</th>
                        <th>Incident Date</th>
                        <th>Approval</th>
                        <th>Status</th>
                        <th>Claims</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reports as $rep): ?>
                        <tr>
                            <td>
                                <div class="table-item-cell">
                                    <img src="<?= e(item_image_url($rep['image_path'])) ?>" alt="" class="table-thumb">
                                    <div>
                                        <a href="<?= e(app_url('item-details.php?id=' . (int)$rep['id'])) ?>" style="font-weight:700;display:block;">
                                            <?= e($rep['title']) ?>
                                        </a>
                                        <span style="font-size:12px;color:var(--slate-500);">Posted <?= e(time_ago($rep['created_at'])) ?></span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <strong><?= e($rep['category_name']) ?></strong>
                                <div style="font-size:12px;color:var(--slate-500);"><?= e($rep['location']) ?></div>
                            </td>
                            <td><?= e(format_date($rep['incident_date'])) ?></td>
                            <td><?= approval_badge((string)$rep['approval_status']) ?></td>
                            <td><?= status_badge((string)$rep['status'], (string)$rep['type']) ?></td>
                            <td>
                                <a href="<?= e(app_url('user/review-claims.php?item_id=' . (int)$rep['id'])) ?>" class="btn btn-outline btn-xs">
                                    <?= (int)$rep['total_claims'] ?> Total
                                    <?php if ((int)$rep['pending_claims'] > 0): ?>
                                        <span class="mini-count" style="margin-left:4px;"><?= (int)$rep['pending_claims'] ?></span>
                                    <?php endif; ?>
                                </a>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <a href="<?= e(app_url('user/edit-item.php?id=' . (int)$rep['id'])) ?>" class="btn btn-outline btn-xs" title="Edit">
                                        <?= icon('edit') ?> Edit
                                    </a>
                                    <?php if ($rep['status'] !== 'returned'): ?>
                                        <form method="post" action="<?= e(app_url('user/my-reports.php')) ?>" data-confirm="Mark this item as successfully returned?">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="mark_returned">
                                            <input type="hidden" name="item_id" value="<?= (int)$rep['id'] ?>">
                                            <button type="submit" class="btn btn-success btn-xs">Mark Returned</button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="post" action="<?= e(app_url('user/my-reports.php')) ?>" data-confirm="Delete this item report permanently?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_item">
                                        <input type="hidden" name="item_id" value="<?= (int)$rep['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-xs">Delete</button>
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

<?php
require_once dirname(__DIR__) . '/includes/dashboard-end.php';
require_once dirname(__DIR__) . '/includes/footer.php';
?>
