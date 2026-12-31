<?php
/**
 * User Portal Sidebar Layout Wrapper (start)
 * Expected: $userSidebarActive ('dashboard'|'reports'|'claims'|'review'|'messages'|'profile')
 */
$userSidebarActive = $userSidebarActive ?? 'dashboard';
$sidebarUser = current_user();
$sidebarNotifs = $sidebarUser ? get_unread_notification_count((int)$sidebarUser['id']) : 0;
$sidebarMsgs = $sidebarUser ? get_unread_message_count((int)$sidebarUser['id']) : 0;

$pendingClaimsOnMyItems = 0;
if ($sidebarUser) {
    $cStmt = getDB()->prepare(
        "SELECT COUNT(*) FROM claims c
         INNER JOIN items i ON i.id = c.item_id
         WHERE i.user_id = ? AND c.status = 'pending'"
    );
    $cStmt->execute([(int)$sidebarUser['id']]);
    $pendingClaimsOnMyItems = (int)$cStmt->fetchColumn();
}
?>
<div class="dashboard-shell">
    <aside class="dashboard-sidebar" id="dashboardSidebar" aria-label="User Menu">
        <div class="sidebar-user-card">
            <img src="<?= e(avatar_url($sidebarUser['avatar_path'] ?? null)) ?>" alt="" class="avatar-md">
            <div>
                <strong><?= e($sidebarUser['full_name'] ?? '') ?></strong>
                <span><?= e(ucfirst($sidebarUser['role'] ?? 'student')) ?><?= !empty($sidebarUser['campus_id']) ? ' • ' . e($sidebarUser['campus_id']) : '' ?></span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <span class="sidebar-section-label">Overview</span>
            <a href="<?= e(app_url('user/dashboard.php')) ?>" class="sidebar-link <?= $userSidebarActive === 'dashboard' ? 'active' : '' ?>">
                <?= icon('home') ?> <span>Dashboard</span>
            </a>
            <a href="<?= e(app_url('user/my-reports.php')) ?>" class="sidebar-link <?= $userSidebarActive === 'reports' ? 'active' : '' ?>">
                <?= icon('layers') ?> <span>My Reports</span>
            </a>
            <a href="<?= e(app_url('user/review-claims.php')) ?>" class="sidebar-link <?= $userSidebarActive === 'review' ? 'active' : '' ?>">
                <?= icon('shield') ?> <span>Claims to Review</span>
                <?php if ($pendingClaimsOnMyItems > 0): ?>
                    <span class="sidebar-badge"><?= $pendingClaimsOnMyItems ?></span>
                <?php endif; ?>
            </a>
            <a href="<?= e(app_url('user/my-claims.php')) ?>" class="sidebar-link <?= $userSidebarActive === 'claims' ? 'active' : '' ?>">
                <?= icon('check-circle') ?> <span>My Claims</span>
            </a>
            <a href="<?= e(app_url('user/messages.php')) ?>" class="sidebar-link <?= $userSidebarActive === 'messages' ? 'active' : '' ?>">
                <?= icon('mail') ?> <span>Messages &amp; Alerts</span>
                <?php if (($sidebarNotifs + $sidebarMsgs) > 0): ?>
                    <span class="sidebar-badge"><?= $sidebarNotifs + $sidebarMsgs ?></span>
                <?php endif; ?>
            </a>
            <a href="<?= e(app_url('user/profile.php')) ?>" class="sidebar-link <?= $userSidebarActive === 'profile' ? 'active' : '' ?>">
                <?= icon('user') ?> <span>My Profile</span>
            </a>

            <span class="sidebar-section-label">Quick Post</span>
            <a href="<?= e(app_url('report-lost.php')) ?>" class="sidebar-link">
                <?= icon('plus') ?> <span>Report Lost Item</span>
            </a>
            <a href="<?= e(app_url('report-found.php')) ?>" class="sidebar-link">
                <?= icon('sparkles') ?> <span>Report Found Item</span>
            </a>

            <?php if (($sidebarUser['role'] ?? '') === 'admin'): ?>
                <span class="sidebar-section-label">Administration</span>
                <a href="<?= e(app_url('admin/dashboard.php')) ?>" class="sidebar-link">
                    <?= icon('lock') ?> <span>Admin Console</span>
                </a>
            <?php endif; ?>
        </nav>

        <div class="sidebar-bottom">
            <form method="post" action="<?= e(app_url('logout.php')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="sidebar-link sidebar-logout-btn">
                    <?= icon('log-out') ?> <span>Sign Out</span>
                </button>
            </form>
        </div>
    </aside>

    <div class="dashboard-main">
        <div class="dashboard-content">
            <?= render_flash() ?>
