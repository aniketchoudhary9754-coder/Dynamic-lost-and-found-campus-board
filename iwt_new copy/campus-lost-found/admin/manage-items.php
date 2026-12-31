<?php
/**
 * Admin — Manage All Lost & Found Reports (Approve, Reject, Edit, Mark Returned, Delete)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';

$admin = require_admin();
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Security verification failed.');
        redirect('admin/manage-items.php');
    }

    $action = (string)($_POST['action'] ?? '');
    $itemId = (int)($_POST['item_id'] ?? 0);

    $stmt = $db->prepare('SELECT * FROM items WHERE id = ? LIMIT 1');
    $stmt->execute([$itemId]);
    $item = $stmt->fetch();

    if (!$item) {
        set_flash('error', 'Item not found.');
        redirect('admin/manage-items.php');
    }

    if ($action === 'approve') {
        $db->prepare("UPDATE items SET approval_status = 'approved' WHERE id = ?")->execute([$itemId]);
        create_notification(
            (int)$item['user_id'],
            'Item Report Approved',
            'Your listing "' . $item['title'] . '" has been approved and is now live on the Campus Board.',
            'item-details.php?id=' . $itemId,
            'success'
        );
        set_flash('success', 'Listing approved and published.');
    } elseif ($action === 'reject') {
        $db->prepare("UPDATE items SET approval_status = 'rejected' WHERE id = ?")->execute([$itemId]);
        create_notification(
            (int)$item['user_id'],
            'Item Report Rejected',
            'Your listing "' . $item['title'] . '" was not approved by moderation. Please review campus guidelines.',
            'user/my-reports.php',
            'warning'
        );
        set_flash('info', 'Listing marked as rejected.');
    } elseif ($action === 'mark_returned') {
        $db->prepare("UPDATE items SET status = 'returned', approval_status = 'approved' WHERE id = ?")->execute([$itemId]);
        $db->prepare("UPDATE claims SET status = 'returned', returned_at = COALESCE(returned_at, NOW()) WHERE item_id = ? AND status = 'approved'")->execute([$itemId]);
        set_flash('success', 'Item marked as Successfully Returned.');
    } elseif ($action === 'delete') {
        delete_uploaded_file($item['image_path']);
        $db->prepare('DELETE FROM items WHERE id = ?')->execute([$itemId]);
        set_flash('success', 'Listing deleted permanently.');
    }

    redirect('admin/manage-items.php');
}

$filters = [
    'q'           => trim((string)($_GET['q'] ?? '')),
    'type'        => in_array($_GET['type'] ?? '', ['lost', 'found'], true) ? $_GET['type'] : '',
    'approval'    => in_array($_GET['approval'] ?? '', ['pending', 'approved', 'rejected'], true) ? $_GET['approval'] : '',
    'status'      => in_array($_GET['status'] ?? '', ['open', 'claimed', 'returned', 'closed'], true) ? $_GET['status'] : '',
    'category_id' => (int)($_GET['category'] ?? 0),
    'sort'        => ($_GET['sort'] ?? 'latest') === 'oldest' ? 'oldest' : 'latest',
];

$perPage = 15;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

$res = query_items($filters, false, $perPage, $offset);
$items = $res['items'];
$total = $res['total'];
$categories = get_categories(false);

$pageTitle = 'Manage Items';
$isDashboard = true;
$adminSidebarActive = 'items';

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/admin-sidebar.php';
?>

<div class="dash-header">
    <div>
        <h1>Manage Lost &amp; Found Reports (<?= number_format($total) ?>)</h1>
        <p>Approve pending listings, reject inappropriate posts, or manage recovery status across campus.</p>
    </div>
    <div class="dash-actions">
        <a href="<?= e(app_url('admin/manage-items.php?approval=pending')) ?>" class="btn btn-navy btn-sm">Pending Queue</a>
        <a href="<?= e(app_url('report-found.php')) ?>" class="btn btn-primary btn-sm">+ Log Found Item</a>
    </div>
</div>

<div class="panel-card">
    <div class="panel-head">
        <h2>All Reports</h2>
        <form method="get" action="<?= e(app_url('admin/manage-items.php')) ?>" class="inline-filter-bar">
            <input type="text" name="q" class="form-control" value="<?= e($filters['q']) ?>" placeholder="Search title, location...">
            <select name="type" class="form-select">
                <option value="">Lost &amp; Found</option>
                <option value="lost" <?= $filters['type'] === 'lost' ? 'selected' : '' ?>>Lost</option>
                <option value="found" <?= $filters['type'] === 'found' ? 'selected' : '' ?>>Found</option>
            </select>
            <select name="approval" class="form-select">
                <option value="">All Approvals</option>
                <option value="pending" <?= $filters['approval'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="approved" <?= $filters['approval'] === 'approved' ? 'selected' : '' ?>>Approved</option>
                <option value="rejected" <?= $filters['approval'] === 'rejected' ? 'selected' : '' ?>>Rejected</option>
            </select>
            <select name="status" class="form-select">
                <option value="">All Statuses</option>
                <option value="open" <?= $filters['status'] === 'open' ? 'selected' : '' ?>>Open</option>
                <option value="claimed" <?= $filters['status'] === 'claimed' ? 'selected' : '' ?>>Claimed</option>
                <option value="returned" <?= $filters['status'] === 'returned' ? 'selected' : '' ?>>Returned</option>
                <option value="closed" <?= $filters['status'] === 'closed' ? 'selected' : '' ?>>Closed</option>
            </select>
            <select name="category" class="form-select">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int)$cat['id'] ?>" <?= $filters['category_id'] === (int)$cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
            <a href="<?= e(app_url('admin/manage-items.php')) ?>" class="btn btn-outline btn-sm">Reset</a>
        </form>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Reporter</th>
                    <th>Category &amp; Location</th>
                    <th>Approval</th>
                    <th>Status</th>
                    <th>Posted</th>
                    <th>Moderation Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($items === []): ?>
                    <tr><td colspan="7" style="text-align:center;color:var(--slate-500);padding:28px;">No item reports match these filters.</td></tr>
                <?php else: ?>
                    <?php foreach ($items as $it): ?>
                        <tr>
                            <td>
                                <div class="table-item-cell">
                                    <img src="<?= e(item_image_url($it['image_path'])) ?>" alt="" class="table-thumb">
                                    <div>
                                        <a href="<?= e(app_url('item-details.php?id=' . (int)$it['id'])) ?>" style="font-weight:700;display:block;">
                                            <?= e($it['title']) ?>
                                        </a>
                                        <span style="font-size:12px;color:var(--slate-500);">#<?= (int)$it['id'] ?> • <?= e(format_date($it['incident_date'])) ?></span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <strong><?= e($it['reporter_name']) ?></strong>
                                <div style="font-size:12px;color:var(--slate-500);"><?= e(ucfirst($it['reporter_role'])) ?></div>
                            </td>
                            <td>
                                <strong><?= e($it['category_name']) ?></strong>
                                <div style="font-size:12px;color:var(--slate-500);"><?= e($it['location']) ?></div>
                            </td>
                            <td><?= approval_badge((string)$it['approval_status']) ?></td>
                            <td><?= status_badge((string)$it['status'], (string)$it['type']) ?></td>
                            <td><?= e(time_ago($it['created_at'])) ?></td>
                            <td>
                                <div class="table-actions">
                                    <?php if ($it['approval_status'] !== 'approved'): ?>
                                        <form method="post" action="<?= e(app_url('admin/manage-items.php')) ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="approve">
                                            <input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>">
                                            <button type="submit" class="btn btn-success btn-xs">Approve</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($it['approval_status'] !== 'rejected'): ?>
                                        <form method="post" action="<?= e(app_url('admin/manage-items.php')) ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="reject">
                                            <input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>">
                                            <button type="submit" class="btn btn-outline btn-xs">Reject</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($it['status'] !== 'returned'): ?>
                                        <form method="post" action="<?= e(app_url('admin/manage-items.php')) ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="mark_returned">
                                            <input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>">
                                            <button type="submit" class="btn btn-primary btn-xs">Returned</button>
                                        </form>
                                    <?php endif; ?>
                                    <a href="<?= e(app_url('user/edit-item.php?id=' . (int)$it['id'])) ?>" class="btn btn-outline btn-xs">Edit</a>
                                    <form method="post" action="<?= e(app_url('admin/manage-items.php')) ?>" data-confirm="Delete listing permanently?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-xs">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php $pag = render_pagination($total, $perPage, $page, 'admin/manage-items.php'); ?>
    <?php if ($pag !== ''): ?>
        <div class="panel-body" style="padding-top:8px;"><?= $pag ?></div>
    <?php endif; ?>
</div>

<?php
require_once dirname(__DIR__) . '/includes/dashboard-end.php';
require_once dirname(__DIR__) . '/includes/footer.php';
?>
