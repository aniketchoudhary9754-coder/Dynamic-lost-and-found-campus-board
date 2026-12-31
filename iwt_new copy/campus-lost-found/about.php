<?php
/**
 * About Us Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'About Us';
$activeNav = 'about';

$db = getDB();
$returnedCount = (int)$db->query("SELECT COUNT(*) FROM items WHERE status = 'returned'")->fetchColumn();
$activeItemsCount = (int)$db->query("SELECT COUNT(*) FROM items WHERE approval_status = 'approved' AND status IN ('open','claimed')")->fetchColumn();
$categoriesCount = (int)$db->query("SELECT COUNT(*) FROM categories WHERE is_active = 1")->fetchColumn();

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container page-banner-inner">
        <div>
            <h1>About <?= e(get_setting('site_name', 'CampusTrace')) ?></h1>
            <p>Replacing scattered notice boards and chat forwards with one reliable, verified lost-and-found system for <?= e(get_setting('campus_name', 'Campus Community')) ?>.</p>
        </div>
        <div class="hero-cta-row">
            <a href="<?= e(app_url('report-lost.php')) ?>" class="btn btn-navy">Report Lost Item</a>
            <a href="<?= e(app_url('report-found.php')) ?>" class="btn btn-primary">Report Found Item</a>
        </div>
    </div>
</section>

<section class="section">
    <div class="container grid-2" style="align-items:center;">
        <div>
            <span class="badge badge-indigo" style="margin-bottom:12px;">Campus Initiative</span>
            <h2 style="font-size:28px;margin-bottom:14px;">Built for Speed, Accountability, and Student Privacy</h2>
            <p style="color:var(--slate-600);margin-bottom:14px;">
                Every semester, laptops, ID cards, wallets, textbooks, and hostel keys are misplaced across classrooms, libraries, and cafeterias. <?= e(get_setting('site_name', 'CampusTrace')) ?> gives students, faculty, and Campus Security a single structured board where every item has clear metadata, photos, and claim tracking.
            </p>
            <p style="color:var(--slate-600);margin-bottom:20px;">
                Unlike public social media groups, phone numbers and email addresses are never displayed openly on item cards. Verified contact details are shared strictly after an ownership claim is reviewed and approved by the reporter or administrator.
            </p>

            <div class="grid-3" style="gap:12px;">
                <div class="spec-box">
                    <small>Active Listings</small>
                    <strong><?= number_format($activeItemsCount) ?> Items</strong>
                </div>
                <div class="spec-box">
                    <small>Recovered</small>
                    <strong><?= number_format($returnedCount) ?> Returned</strong>
                </div>
                <div class="spec-box">
                    <small>Categories</small>
                    <strong><?= number_format($categoriesCount) ?> Tracked</strong>
                </div>
            </div>
        </div>

        <div class="surface-card">
            <h3 style="font-size:18px;margin-bottom:16px;">Platform Roles &amp; Capabilities</h3>
            <div style="display:flex;flex-direction:column;gap:14px;">
                <div class="spec-box">
                    <small>Students &amp; Faculty</small>
                    <strong>Report, Search, Message &amp; Claim</strong>
                    <p style="font-size:13.5px;color:var(--slate-600);margin-top:4px;">Post lost or found reports with images, submit ownership proof, review incoming claims, and mark items returned.</p>
                </div>
                <div class="spec-box">
                    <small>Campus Administrators</small>
                    <strong>Moderate, Verify &amp; Coordinate Handovers</strong>
                    <p style="font-size:13.5px;color:var(--slate-600);margin-top:4px;">Review item approvals, validate ownership claims, manage categories and users, and oversee security desk handovers.</p>
                </div>
                <div class="spec-box">
                    <small>Guest Visitors</small>
                    <strong>Browse &amp; Search Public Board</strong>
                    <p style="font-size:13.5px;color:var(--slate-600);margin-top:4px;">Inspect public listings, filter by campus building or category, and register when ready to post or claim.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section section-subtle">
    <div class="container">
        <div class="section-head-centered">
            <h2>Campus Drop-Off &amp; Verification Desk</h2>
            <p>High-value items such as laptops, wallets, and official ID cards can be handed directly to Campus Security while logging them on the board.</p>
        </div>

        <div class="grid-3">
            <div class="step-card">
                <span class="step-num"><?= icon('map-pin') ?></span>
                <h3>Desk Location</h3>
                <p><?= e(get_setting('security_desk_location', 'Student Center Ground Floor, Room 104')) ?></p>
            </div>
            <div class="step-card">
                <span class="step-num"><?= icon('clock') ?></span>
                <h3>Operating Hours</h3>
                <p><?= e(get_setting('security_desk_hours', 'Mon–Sat, 8:00 AM – 8:00 PM')) ?></p>
            </div>
            <div class="step-card">
                <span class="step-num"><?= icon('shield') ?></span>
                <h3>Handover Verification</h3>
                <p>Bring your physical student/faculty ID card plus your approved claim ID from your dashboard to collect desk-held items.</p>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
