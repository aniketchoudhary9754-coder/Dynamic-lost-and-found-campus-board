<?php
/**
 * Admin — View Reported / Flagged Posts
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';

$admin = require_admin();
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Security verification failed.');
        redirect('admin/reported-posts.php');
    }

    $reportId = (int)($_POST['report_id'] ?? 0);
    $action = (string)($_POST['action'] ?? '');

    $rStmt = $db->prepare(
        'SELECT pr.*, i.id AS item_id, i.image_path, i.title AS item_title, i.user_id AS item_owner_id
         FROM post_reports pr
         INNER JOIN items i ON i.id = pr.item_id
         WHERE pr.id = ? LIMIT 1'
    );
    $rStmt->execute([$reportId]);
    $report = $rStmt->fetch();

    if (!$report) {
        set_flash('error', 'Report record not found.');
        redirect('admin/reported-posts.php');
    }

    if ($action === 'dismiss') {
        $db->prepare("UPDATE post_reports SET status = 'dismissed' WHERE id = ?")->execute([$reportId]);
        set_flash('info', 'Flag dismissed.');
    } elseif ($action === 'reject_item') {
        $db->prepare("UPDATE items SET approval_status = 'rejected' WHERE id = ?")->execute([(int)$report['item_id']]);
        $db->prepare("UPDATE post_reports SET status = 'reviewed' WHERE item_id = ?")->execute([(int)$report['item_id']]);
        create_notification(
            (int)$report['item_owner_id'],
            'Listing Hidden After Review',
            'Your listing "' . $report['item_title'] . '" was removed from public view after moderation review.',
            'user/my-reports.php',
            'warning'
        );
        set_flash('success', 'Listing rejected and flag marked reviewed.');
    } elseif ($action === 'delete_item') {
        delete_uploaded_file($report['image_path']);
        $db->prepare('DELETE FROM items WHERE id = ?')->execute([(int)$report['item_id']]);
        set_flash('success', 'Flagged listing deleted permanently.');
    }

    redirect('admin/reported-posts.php');
}

$reports = $db->query(
    "SELECT pr.*, i.title AS item_title, i.type AS item_type, i.approval_status, i.status AS item_status, i.image_path,
            rep.full_name AS flagged_by_name, owner.full_name AS owner_name
     FROM post_reports pr
     INNER JOIN items i ON i.id = pr.item_id
     INNER JOIN users rep ON rep.id = pr.reporter_id
     INNER JOIN users owner ON owner.id = i.user_id
     ORDER BY FIELD(pr.status, 'open', 'reviewed', 'dismissed'), pr.created_at DESC"
)->fetchAll();

$pageTitle = 'Reported Posts';
$isDashboard = true;
$adminSidebarActive = 'reports';

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/admin-sidebar.php';
?>

<div class="dash-header">
    <div>
        <h1>Reported / Flagged Posts (<?= count($reports) ?>)</h1>
        <p>Inspect community flags for duplicates, spam, or inappropriate listings and take moderation action.</p>
    </div>
</div>

<div class="panel-card">
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Flagged Item</th>
                    <th>Flagged By</th>
                    <th>Reason &amp; Details</th>
                    <th>Flag Status</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($reports === []): ?>
                    <tr><td colspan="6" style="text-align:center;color:var(--slate-500);padding:28px;">No flagged posts at the moment.</td></tr>
                <?php else: ?>
                    <?php foreach ($reports as $rep): ?>
                        <tr>
                            <td>
                                <div class="table-item-cell">
                                    <img src="<?= e(item_image_url($rep['image_path'])) ?>" alt="" class="table-thumb">
                                    <div>
                                        <a href="<?= e(app_url('item-details.php?id=' . (int)$rep['item_id'])) ?>" style="font-weight:700;display:block;">
                                            <?= e($rep['item_title']) ?>
                                        </a>
                                        <span style="font-size:12px;color:var(--slate-500);">Owner: <?= e($rep['owner_name']) ?></span>
                                    </div>
                                </div>
                            </td>
                            <td><?= e($rep['flagged_by_name']) ?></td>
                            <td style="max-width:280px;">
                                <strong><?= e($rep['reason']) ?></strong>
                                <?php if (!empty($rep['details'])): ?>
                                    <div style="font-size:12.5px;color:var(--slate-600);margin-top:3px;"><?= e($rep['details']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= $rep['status'] === 'open' ? 'badge-warning' : ($rep['status'] === 'reviewed' ? 'badge-found' : 'badge-slate') ?>">
                                    <?= e(ucfirst($rep['status'])) ?>
                                </span>
                            </td>
                            <td><?= e(time_ago($rep['created_at'])) ?></td>
                            <td>
                                <div class="table-actions">
                                    <?php if ($rep['status'] === 'open'): ?>
                                        <form method="post" action="<?= e(app_url('admin/reported-posts.php')) ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="report_id" value="<?= (int)$rep['id'] ?>">
                                            <input type="hidden" name="action" value="dismiss">
                                            <button type="submit" class="btn btn-outline btn-xs">Dismiss</button>
                                        </form>
                                        <form method="post" action="<?= e(app_url('admin/reported-posts.php')) ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="report_id" value="<?= (int)$rep['id'] ?>">
                                            <input type="hidden" name="action" value="reject_item">
                                            <button type="submit" class="btn btn-navy btn-xs">Hide Listing</button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="post" action="<?= e(app_url('admin/reported-posts.php')) ?>" data-confirm="Delete the flagged item permanently?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="report_id" value="<?= (int)$rep['id'] ?>">
                                        <input type="hidden" name="action" value="delete_item">
                                        <button type="submit" class="btn btn-danger btn-xs">Delete Item</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
require_once dirname(__DIR__) . '/includes/dashboard-end.php';
require_once dirname(__DIR__) . '/includes/footer.php';
?>
