<?php
/**
 * Secure Logout Endpoint (CSRF-Protected POST)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Invalid logout request.');
        redirect('index.php');
    }
    logout_user();
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    set_flash('success', 'You have signed out safely.');
    redirect('login.php');
}

// Safe confirmation fallback if navigated directly via GET
if (!is_logged_in()) {
    redirect('login.php');
}

$pageTitle = 'Sign Out';
require_once __DIR__ . '/includes/header.php';
?>
<section class="auth-section">
    <div class="container">
        <div class="auth-card" style="text-align:center;">
            <h1 style="font-size:22px;margin-bottom:8px;">Sign Out of <?= e(get_setting('site_name', 'CampusTrace')) ?>?</h1>
            <p style="color:var(--slate-600);margin-bottom:22px;">Confirm below to end your active campus session safely.</p>
            <form method="post" action="<?= e(app_url('logout.php')) ?>" style="display:flex;gap:10px;justify-content:center;">
                <?= csrf_field() ?>
                <a href="<?= e(app_url('index.php')) ?>" class="btn btn-outline">Cancel</a>
                <button type="submit" class="btn btn-danger">Confirm Sign Out</button>
            </form>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
