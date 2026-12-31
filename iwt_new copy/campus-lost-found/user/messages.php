<?php
/**
 * Messages & Notifications — Private Platform Inbox + Alerts
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';

$user = require_login(true);
$uid = (int)$user['id'];
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Security verification failed.');
        redirect('user/messages.php');
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'mark_all_read') {
        $db->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$uid]);
        $db->prepare('UPDATE item_messages SET is_read = 1 WHERE receiver_id = ?')->execute([$uid]);
        set_flash('success', 'All notifications and messages marked as read.');
        redirect('user/messages.php');
    }

    if ($action === 'reply_message') {
        $itemId = (int)($_POST['item_id'] ?? 0);
        $receiverId = (int)($_POST['receiver_id'] ?? 0);
        $replyText = trim((string)($_POST['reply_text'] ?? ''));

        if ($itemId <= 0 || $receiverId <= 0 || $receiverId === $uid || mb_strlen($replyText) < 2) {
            set_flash('error', 'Please enter a valid reply message.');
            redirect('user/messages.php');
        }

        $ins = $db->prepare('INSERT INTO item_messages (item_id, sender_id, receiver_id, message) VALUES (?, ?, ?, ?)');
        $ins->execute([$itemId, $uid, $receiverId, $replyText]);

        create_notification(
            $receiverId,
            'New Reply in Campus Inbox',
            $user['full_name'] . ' replied to your message.',
            'user/messages.php',
            'info'
        );

        set_flash('success', 'Reply sent securely.');
        redirect('user/messages.php');
    }
}

$notifStmt = $db->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 25');
$notifStmt->execute([$uid]);
$notifications = $notifStmt->fetchAll();

$msgStmt = $db->prepare(
    "SELECT m.*, i.title AS item_title,
            s.full_name AS sender_name, r.full_name AS receiver_name
     FROM item_messages m
     INNER JOIN items i ON i.id = m.item_id
     INNER JOIN users s ON s.id = m.sender_id
     INNER JOIN users r ON r.id = m.receiver_id
     WHERE m.receiver_id = ? OR m.sender_id = ?
     ORDER BY m.created_at DESC
     LIMIT 40"
);
$msgStmt->execute([$uid, $uid]);
$messages = $msgStmt->fetchAll();

// Mark incoming messages read once viewed on this page? Keep explicit button or mark notifications read cleanly.
$pageTitle = 'Messages & Alerts';
$isDashboard = true;
$userSidebarActive = 'messages';

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/dashboard-sidebar.php';
?>

<div class="dash-header">
    <div>
        <h1>Messages &amp; Notifications</h1>
        <p>Private item inquiries and real-time updates on your reports and claims.</p>
    </div>
    <form method="post" action="<?= e(app_url('user/messages.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="mark_all_read">
        <button type="submit" class="btn btn-outline btn-sm"><?= icon('check') ?> Mark All as Read</button>
    </form>
</div>

<div class="grid-2">
    <div class="panel-card">
        <div class="panel-head">
            <h2>Private Item Messages (<?= count($messages) ?>)</h2>
        </div>
        <?php if ($messages === []): ?>
            <div class="panel-body">
                <p style="color:var(--slate-600);font-size:14px;">No direct item messages yet. Messages sent from item detail pages appear here.</p>
            </div>
        <?php else: ?>
            <div class="activity-list">
                <?php foreach ($messages as $m): ?>
                    <?php $isIncoming = (int)$m['receiver_id'] === $uid; ?>
                    <?php $otherId = $isIncoming ? (int)$m['sender_id'] : (int)$m['receiver_id']; ?>
                    <div class="activity-item <?= ($isIncoming && (int)$m['is_read'] === 0) ? 'unread' : '' ?>" style="flex-direction:column;align-items:stretch;">
                        <div style="display:flex;justify-content:space-between;gap:10px;align-items:center;">
                            <div>
                                <span class="badge <?= $isIncoming ? 'badge-indigo' : 'badge-slate' ?>">
                                    <?= $isIncoming ? 'From ' . e($m['sender_name']) : 'To ' . e($m['receiver_name']) ?>
                                </span>
                                <a href="<?= e(app_url('item-details.php?id=' . (int)$m['item_id'])) ?>" style="font-weight:600;font-size:13.5px;margin-left:6px;">
                                    <?= e($m['item_title']) ?>
                                </a>
                            </div>
                            <span class="activity-time"><?= e(time_ago($m['created_at'])) ?></span>
                        </div>

                        <p style="font-size:14px;color:var(--slate-700);margin:8px 0;"><?= e($m['message']) ?></p>

                        <?php if ($isIncoming): ?>
                            <form method="post" action="<?= e(app_url('user/messages.php')) ?>" style="display:flex;gap:8px;margin-top:4px;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="reply_message">
                                <input type="hidden" name="item_id" value="<?= (int)$m['item_id'] ?>">
                                <input type="hidden" name="receiver_id" value="<?= $otherId ?>">
                                <input type="text" name="reply_text" class="form-control" style="padding:7px 11px;font-size:13px;" required placeholder="Write a quick reply...">
                                <button type="submit" class="btn btn-primary btn-xs">Reply</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="panel-card">
        <div class="panel-head">
            <h2>Notifications (<?= count($notifications) ?>)</h2>
        </div>
        <?php if ($notifications === []): ?>
            <div class="panel-body">
                <p style="color:var(--slate-600);font-size:14px;">No notifications yet.</p>
            </div>
        <?php else: ?>
            <div class="activity-list">
                <?php foreach ($notifications as $n): ?>
                    <div class="activity-item <?= (int)$n['is_read'] === 0 ? 'unread' : '' ?>">
                        <span class="activity-dot"><?= icon($n['type'] === 'claim' ? 'shield' : ($n['type'] === 'success' ? 'check-circle' : 'bell')) ?></span>
                        <div class="activity-body">
                            <strong><?= e($n['title']) ?></strong>
                            <p><?= e($n['message']) ?></p>
                            <?php if (!empty($n['link'])): ?>
                                <a href="<?= e(app_url((string)$n['link'])) ?>" style="font-size:12.5px;color:var(--indigo-600);font-weight:600;display:inline-block;margin-top:4px;">Open &rarr;</a>
                            <?php endif; ?>
                        </div>
                        <span class="activity-time"><?= e(time_ago($n['created_at'])) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
require_once dirname(__DIR__) . '/includes/dashboard-end.php';
require_once dirname(__DIR__) . '/includes/footer.php';
?>
