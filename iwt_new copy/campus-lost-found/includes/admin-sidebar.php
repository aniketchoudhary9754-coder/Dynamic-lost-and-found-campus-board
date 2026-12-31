<?php
/**
 * Admin Portal Sidebar Layout Wrapper (start)
 * Expected: $adminSidebarActive ('dashboard'|'items'|'claims'|'users'|'categories'|'reports'|'messages'|'settings')
 */
$adminSidebarActive = $adminSidebarActive ?? 'dashboard';
$adminUser = current_user();

$db = getDB();
$pendingItemsCount = (int)$db->query("SELECT COUNT(*) FROM items WHERE approval_status = 'pending'")->fetchColumn();
$pendingClaimsCount = (int)$db->query("SELECT COUNT(*) FROM claims WHERE status = 'pending'")->fetchColumn();
$openFlagsCount = (int)$db->query("SELECT COUNT(*) FROM post_reports WHERE status = 'open'")->fetchColumn();
$unreadContactCount = (int)$db->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'new'")->fetchColumn();
?>
<div class="dashboard-shell admin-shell">
    <aside class="dashboard-sidebar admin-sidebar" id="dashboardSidebar" aria-label="Admin Navigation">
        <div class="sidebar-user-card admin-user-card">
            <span class="admin-shield-avatar"><?= icon('shield') ?></span>
            <div>
                <strong><?= e($adminUser['full_name'] ?? 'Administrator') ?></strong>
                <span>Campus Admin Console</span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <span class="sidebar-section-label">Moderation &amp; Overview</span>
            <a href="<?= e(app_url('admin/dashboard.php')) ?>" class="sidebar-link <?= $adminSidebarActive === 'dashboard' ? 'active' : '' ?>">
                <?= icon('home') ?> <span>Overview</span>
            </a>
            <a href="<?= e(app_url('admin/manage-items.php')) ?>" class="sidebar-link <?= $adminSidebarActive === 'items' ? 'active' : '' ?>">
                <?= icon('layers') ?> <span>Manage Items</span>
                <?php if ($pendingItemsCount > 0): ?>
                    <span class="sidebar-badge"><?= $pendingItemsCount ?></span>
                <?php endif; ?>
            </a>
            <a href="<?= e(app_url('admin/manage-claims.php')) ?>" class="sidebar-link <?= $adminSidebarActive === 'claims' ? 'active' : '' ?>">
                <?= icon('check-circle') ?> <span>Manage Claims</span>
                <?php if ($pendingClaimsCount > 0): ?>
                    <span class="sidebar-badge"><?= $pendingClaimsCount ?></span>
                <?php endif; ?>
            </a>
            <a href="<?= e(app_url('admin/reported-posts.php')) ?>" class="sidebar-link <?= $adminSidebarActive === 'reports' ? 'active' : '' ?>">
                <?= icon('flag') ?> <span>Reported Posts</span>
                <?php if ($openFlagsCount > 0): ?>
                    <span class="sidebar-badge badge-danger"><?= $openFlagsCount ?></span>
                <?php endif; ?>
            </a>

            <span class="sidebar-section-label">Directory &amp; Config</span>
            <a href="<?= e(app_url('admin/users.php')) ?>" class="sidebar-link <?= $adminSidebarActive === 'users' ? 'active' : '' ?>">
                <?= icon('users') ?> <span>Registered Users</span>
            </a>
            <a href="<?= e(app_url('admin/categories.php')) ?>" class="sidebar-link <?= $adminSidebarActive === 'categories' ? 'active' : '' ?>">
                <?= icon('tag') ?> <span>Categories</span>
            </a>
            <a href="<?= e(app_url('admin/messages.php')) ?>" class="sidebar-link <?= $adminSidebarActive === 'messages' ? 'active' : '' ?>">
                <?= icon('mail') ?> <span>Contact Messages</span>
                <?php if ($unreadContactCount > 0): ?>
                    <span class="sidebar-badge"><?= $unreadContactCount ?></span>
                <?php endif; ?>
            </a>
            <a href="<?= e(app_url('admin/settings.php')) ?>" class="sidebar-link <?= $adminSidebarActive === 'settings' ? 'active' : '' ?>">
                <?= icon('settings') ?> <span>Website Settings</span>
            </a>

            <span class="sidebar-section-label">Campus Board</span>
            <a href="<?= e(app_url('index.php')) ?>" class="sidebar-link">
                <?= icon('eye') ?> <span>View Live Site</span>
            </a>
            <a href="<?= e(app_url('user/dashboard.php')) ?>" class="sidebar-link">
                <?= icon('user') ?> <span>My User Portal</span>
            </a>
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
