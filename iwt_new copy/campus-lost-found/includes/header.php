<?php
/**
 * Shared Site Header & Navigation
 * Expected optional variables:
 *   $pageTitle (string)
 *   $activeNav (string) - home|lost|found|report-lost|report-found|about|contact|login|register|dashboard|admin
 *   $isDashboard (bool) - true for user/admin sidebar pages
 *   $extraCss (array) - additional CSS files relative to assets/css/
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

$siteName = get_setting('site_name', 'CampusTrace');
$campusName = get_setting('campus_name', 'Campus Community');
$announcement = trim(get_setting('announcement_banner', ''));
$currentUser = current_user();
$activeNav = $activeNav ?? '';
$isDashboard = $isDashboard ?? false;
$fullTitle = isset($pageTitle) && $pageTitle !== '' ? ($pageTitle . ' — ' . $siteName) : ($siteName . ' — Campus Lost & Found');

$unreadNotifs = 0;
$unreadMsgs = 0;
if ($currentUser !== null) {
    $unreadNotifs = get_unread_notification_count((int)$currentUser['id']);
    $unreadMsgs = get_unread_message_count((int)$currentUser['id']);
}
$totalBadgeCount = $unreadNotifs + $unreadMsgs;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($fullTitle) ?></title>
    <meta name="description" content="Centralized digital Lost & Found board for <?= e($campusName) ?> students and faculty.">
    <link rel="stylesheet" href="<?= e(asset_url('css/style.css')) ?>">
    <?php if ($isDashboard): ?>
        <link rel="stylesheet" href="<?= e(asset_url('css/dashboard.css')) ?>">
    <?php endif; ?>
    <?php if (!empty($extraCss) && is_array($extraCss)): ?>
        <?php foreach ($extraCss as $cssFile): ?>
            <link rel="stylesheet" href="<?= e(asset_url('css/' . ltrim((string)$cssFile, '/'))) ?>">
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body class="<?= $isDashboard ? 'is-dashboard-layout' : 'is-public-layout' ?>">

<?php if (!$isDashboard && $announcement !== ''): ?>
    <div class="announcement-bar">
        <div class="container announcement-inner">
            <span class="announcement-pill">Campus Notice</span>
            <span><?= e($announcement) ?></span>
        </div>
    </div>
<?php endif; ?>

<header class="site-header">
    <div class="container header-inner">
        <div class="header-left">
            <?php if ($isDashboard): ?>
                <button type="button" class="sidebar-toggle-btn" id="sidebarToggleBtn" aria-label="Toggle dashboard menu" aria-expanded="false">
                    <?= icon('menu') ?>
                </button>
            <?php endif; ?>
            <a href="<?= e(app_url('index.php')) ?>" class="brand-logo" aria-label="<?= e($siteName) ?> Home">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 28 28" fill="none">
                        <rect width="28" height="28" rx="8" fill="#4F46E5"/>
                        <circle cx="12.5" cy="12.5" r="5" stroke="#FFFFFF" stroke-width="2.2"/>
                        <path d="M16.5 16.5L21 21" stroke="#FFFFFF" stroke-width="2.2" stroke-linecap="round"/>
                        <circle cx="12.5" cy="12.5" r="1.8" fill="#A5B4FC"/>
                    </svg>
                </span>
                <span class="brand-text">
                    <strong><?= e($siteName) ?></strong>
                    <small>Campus Lost &amp; Found</small>
                </span>
            </a>
        </div>

        <nav class="main-nav" aria-label="Primary Navigation">
            <a href="<?= e(app_url('index.php')) ?>" class="nav-link <?= $activeNav === 'home' ? 'active' : '' ?>">Home</a>
            <a href="<?= e(app_url('lost-items.php')) ?>" class="nav-link <?= $activeNav === 'lost' ? 'active' : '' ?>">Lost Items</a>
            <a href="<?= e(app_url('found-items.php')) ?>" class="nav-link <?= $activeNav === 'found' ? 'active' : '' ?>">Found Items</a>
            <a href="<?= e(app_url('report-lost.php')) ?>" class="nav-link <?= $activeNav === 'report-lost' ? 'active' : '' ?>">Report Lost</a>
            <a href="<?= e(app_url('report-found.php')) ?>" class="nav-link <?= $activeNav === 'report-found' ? 'active' : '' ?>">Report Found</a>
            <a href="<?= e(app_url('about.php')) ?>" class="nav-link <?= $activeNav === 'about' ? 'active' : '' ?>">About</a>
            <a href="<?= e(app_url('contact.php')) ?>" class="nav-link <?= $activeNav === 'contact' ? 'active' : '' ?>">Contact</a>
        </nav>

        <div class="header-actions">
            <?php if ($currentUser !== null): ?>
                <a href="<?= e(app_url('user/messages.php')) ?>" class="icon-btn" title="Notifications & Messages" aria-label="Notifications and Messages">
                    <?= icon('bell') ?>
                    <?php if ($totalBadgeCount > 0): ?>
                        <span class="notif-dot"><?= $totalBadgeCount > 9 ? '9+' : $totalBadgeCount ?></span>
                    <?php endif; ?>
                </a>

                <div class="user-menu" data-dropdown>
                    <button type="button" class="user-menu-trigger" data-dropdown-toggle aria-expanded="false">
                        <img src="<?= e(avatar_url($currentUser['avatar_path'])) ?>" alt="" class="avatar-xs">
                        <span class="user-menu-name"><?= e(explode(' ', $currentUser['full_name'])[0]) ?></span>
                        <span class="role-chip"><?= e(ucfirst($currentUser['role'])) ?></span>
                    </button>
                    <div class="dropdown-panel" data-dropdown-menu>
                        <div class="dropdown-header">
                            <strong><?= e($currentUser['full_name']) ?></strong>
                            <span><?= e($currentUser['email']) ?></span>
                        </div>
                        <a href="<?= e(app_url('user/dashboard.php')) ?>" class="dropdown-item"><?= icon('home') ?> User Dashboard</a>
                        <a href="<?= e(app_url('user/my-reports.php')) ?>" class="dropdown-item"><?= icon('layers') ?> My Reports</a>
                        <a href="<?= e(app_url('user/my-claims.php')) ?>" class="dropdown-item"><?= icon('check-circle') ?> My Claims</a>
                        <a href="<?= e(app_url('user/messages.php')) ?>" class="dropdown-item">
                            <?= icon('mail') ?> Messages &amp; Alerts
                            <?php if ($totalBadgeCount > 0): ?>
                                <span class="mini-count"><?= $totalBadgeCount ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="<?= e(app_url('user/profile.php')) ?>" class="dropdown-item"><?= icon('user') ?> Profile Settings</a>
                        <?php if ($currentUser['role'] === 'admin'): ?>
                            <div class="dropdown-divider"></div>
                            <a href="<?= e(app_url('admin/dashboard.php')) ?>" class="dropdown-item dropdown-item-accent"><?= icon('shield') ?> Admin Dashboard</a>
                        <?php endif; ?>
                        <div class="dropdown-divider"></div>
                        <form method="post" action="<?= e(app_url('logout.php')) ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="dropdown-item dropdown-logout"><?= icon('log-out') ?> Sign Out</button>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <a href="<?= e(app_url('login.php')) ?>" class="btn btn-ghost btn-sm">Sign In</a>
                <a href="<?= e(app_url('register.php')) ?>" class="btn btn-primary btn-sm">Join Campus Board</a>
            <?php endif; ?>

            <button type="button" class="mobile-nav-toggle" id="mobileNavToggle" aria-label="Open menu" aria-expanded="false">
                <?= icon('menu') ?>
            </button>
        </div>
    </div>

    <div class="mobile-drawer" id="mobileNavDrawer" aria-hidden="true">
        <div class="mobile-drawer-links">
            <a href="<?= e(app_url('index.php')) ?>" class="<?= $activeNav === 'home' ? 'active' : '' ?>">Home</a>
            <a href="<?= e(app_url('lost-items.php')) ?>" class="<?= $activeNav === 'lost' ? 'active' : '' ?>">Lost Items</a>
            <a href="<?= e(app_url('found-items.php')) ?>" class="<?= $activeNav === 'found' ? 'active' : '' ?>">Found Items</a>
            <a href="<?= e(app_url('search.php')) ?>">Search All Items</a>
            <a href="<?= e(app_url('report-lost.php')) ?>" class="<?= $activeNav === 'report-lost' ? 'active' : '' ?>">Report Lost Item</a>
            <a href="<?= e(app_url('report-found.php')) ?>" class="<?= $activeNav === 'report-found' ? 'active' : '' ?>">Report Found Item</a>
            <a href="<?= e(app_url('about.php')) ?>" class="<?= $activeNav === 'about' ? 'active' : '' ?>">About Us</a>
            <a href="<?= e(app_url('contact.php')) ?>" class="<?= $activeNav === 'contact' ? 'active' : '' ?>">Contact Us</a>
        </div>
        <div class="mobile-drawer-footer">
            <?php if ($currentUser !== null): ?>
                <a href="<?= e(app_url('user/dashboard.php')) ?>" class="btn btn-primary btn-block">Go to Dashboard</a>
                <?php if ($currentUser['role'] === 'admin'): ?>
                    <a href="<?= e(app_url('admin/dashboard.php')) ?>" class="btn btn-outline btn-block">Admin Panel</a>
                <?php endif; ?>
                <form method="post" action="<?= e(app_url('logout.php')) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-ghost btn-block">Sign Out</button>
                </form>
            <?php else: ?>
                <a href="<?= e(app_url('login.php')) ?>" class="btn btn-outline btn-block">Sign In</a>
                <a href="<?= e(app_url('register.php')) ?>" class="btn btn-primary btn-block">Create Account</a>
                <a href="<?= e(app_url('admin/login.php')) ?>" class="btn btn-ghost btn-block">Admin Login</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<?php if (!$isDashboard): ?>
    <main class="site-main">
        <?php $flashHtml = render_flash(); ?>
        <?php if ($flashHtml !== ''): ?>
            <div class="container flash-container"><?= $flashHtml ?></div>
        <?php endif; ?>
<?php endif; ?>
