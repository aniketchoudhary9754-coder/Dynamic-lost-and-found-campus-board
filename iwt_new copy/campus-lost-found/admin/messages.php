<?php
/**
 * Admin — Contact Us Messages Inbox
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';

$admin = require_admin();
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Security verification failed.');
        redirect('admin/messages.php');
    }

    $msgId = (int)($_POST['message_id'] ?? 0);
    $status = in_array($_POST['status'] ?? '', ['new', 'read', 'resolved'], true) ? $_POST['status'] : 'read';
    $reply = trim((string)($_POST['admin_reply'] ?? ''));

    $db->prepare('UPDATE contact_messages SET status = ?, admin_reply = ? WHERE id = ?')
        ->execute([$status, $reply !== '' ? $reply : null, $msgId]);

    set_flash('success', 'Support inquiry updated.');
    redirect('admin/messages.php');
}

$statusFilter = in_array($_GET['status'] ?? '', ['new', 'read', 'resolved'], true) ? $_GET['status'] : '';
$sql = 'SELECT * FROM contact_messages' . ($statusFilter !== '' ? ' WHERE status = ?' : '') . ' ORDER BY FIELD(status, "new", "read", "resolved"), created_at DESC';
$stmt = $db->prepare($sql);
$stmt->execute($statusFilter !== '' ? [$statusFilter] : []);
$messages = $stmt->fetchAll();

$pageTitle = 'Contact Messages';
$isDashboard = true;
$adminSidebarActive = 'messages';

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/admin-sidebar.php';
?>

<div class="dash-header">
    <div>
        <h1>Contact Us Inquiries (<?= count($messages) ?>)</h1>
        <p>Review campus support questions and log resolution notes.</p>
    </div>
    <form method="get" action="<?= e(app_url('admin/messages.php')) ?>" class="inline-filter-bar">
        <select name="status" class="form-select">
            <option value="">All Statuses</option>
            <option value="new" <?= $statusFilter === 'new' ? 'selected' : '' ?>>New</option>
            <option value="read" <?= $statusFilter === 'read' ? 'selected' : '' ?>>Read</option>
            <option value="resolved" <?= $statusFilter === 'resolved' ? 'selected' : '' ?>>Resolved</option>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    </form>
</div>

<?php if ($messages === []): ?>
    <div class="panel-card"><div class="panel-body"><div class="empty-state"><h3>No contact messages</h3><p>Messages submitted via Contact Us will appear here.</p></div></div></div>
<?php else: ?>
    <div style="display:flex;flex-direction:column;gap:16px;">
        <?php foreach ($messages as $m): ?>
            <div class="panel-card" style="margin-bottom:0;">
                <div class="panel-head">
                    <div>
                        <strong><?= e($m['subject']) ?></strong>
                        <div style="font-size:12.5px;color:var(--slate-500);">
                            From <?= e($m['name']) ?> (<?= e($m['email']) ?>) • <?= e(time_ago($m['created_at'])) ?>
                        </div>
                    </div>
                    <?= status_badge((string)$m['status']) ?>
                </div>
                <div class="panel-body">
                    <p style="font-size:14px;color:var(--slate-700);margin-bottom:16px;"><?= e($m['message']) ?></p>
                    <form method="post" action="<?= e(app_url('admin/messages.php')) ?>" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="message_id" value="<?= (int)$m['id'] ?>">
                        <input type="text" name="admin_reply" class="form-control" style="flex:1;min-width:220px;" value="<?= e((string)$m['admin_reply']) ?>" placeholder="Internal resolution note or response summary...">
                        <select name="status" class="form-select" style="width:140px;">
                            <option value="new" <?= $m['status'] === 'new' ? 'selected' : '' ?>>New</option>
                            <option value="read" <?= $m['status'] === 'read' ? 'selected' : '' ?>>Read</option>
                            <option value="resolved" <?= $m['status'] === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                        </select>
                        <button type="submit" class="btn btn-primary btn-sm">Update</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php
require_once dirname(__DIR__) . '/includes/dashboard-end.php';
require_once dirname(__DIR__) . '/includes/footer.php';
?>
