<?php
/**
 * Shared Site Footer
 */

declare(strict_types=1);

$siteName = get_setting('site_name', 'CampusTrace');
$campusName = get_setting('campus_name', 'Campus Community');
$supportEmail = get_setting('support_email', 'lostfound@campus.edu');
$supportPhone = get_setting('support_phone', '+1 (555) 234-8910');
$deskLocation = get_setting('security_desk_location', 'Student Center Ground Floor, Room 104');
$deskHours = get_setting('security_desk_hours', 'Mon–Sat, 8:00 AM – 8:00 PM');
$isDashboard = $isDashboard ?? false;
?>
<?php if (!$isDashboard): ?>
    </main>
<?php endif; ?>

<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <a href="<?= e(app_url('index.php')) ?>" class="footer-logo">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 28 28" fill="none">
                        <rect width="28" height="28" rx="8" fill="#4F46E5"/>
                        <circle cx="12.5" cy="12.5" r="5" stroke="#FFFFFF" stroke-width="2.2"/>
                        <path d="M16.5 16.5L21 21" stroke="#FFFFFF" stroke-width="2.2" stroke-linecap="round"/>
                        <circle cx="12.5" cy="12.5" r="1.8" fill="#A5B4FC"/>
                    </svg>
                </span>
                <span><strong><?= e($siteName) ?></strong></span>
            </a>
            <p class="footer-desc">
                The centralized lost and found recovery network for <strong><?= e($campusName) ?></strong>. Built to connect students, faculty, and campus security safely.
            </p>
        </div>

        <div class="footer-col">
            <h4>Explore Board</h4>
            <ul>
                <li><a href="<?= e(app_url('lost-items.php')) ?>">Lost Items</a></li>
                <li><a href="<?= e(app_url('found-items.php')) ?>">Found Items</a></li>
                <li><a href="<?= e(app_url('search.php')) ?>">Search Directory</a></li>
                <li><a href="<?= e(app_url('report-lost.php')) ?>">Report Lost Item</a></li>
                <li><a href="<?= e(app_url('report-found.php')) ?>">Report Found Item</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h4>Campus Portal</h4>
            <ul>
                <li><a href="<?= e(app_url('about.php')) ?>">About &amp; How It Works</a></li>
                <li><a href="<?= e(app_url('user/dashboard.php')) ?>">User Dashboard</a></li>
                <li><a href="<?= e(app_url('login.php')) ?>">Student / Faculty Login</a></li>
                <li><a href="<?= e(app_url('register.php')) ?>">Create Account</a></li>
                <li><a href="<?= e(app_url('admin/login.php')) ?>">Administrator Portal</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h4>Campus Help Desk</h4>
            <ul class="footer-contact">
                <li><?= icon('map-pin') ?> <span><?= e($deskLocation) ?></span></li>
                <li><?= icon('clock') ?> <span><?= e($deskHours) ?></span></li>
                <li><?= icon('mail') ?> <a href="mailto:<?= e($supportEmail) ?>"><?= e($supportEmail) ?></a></li>
                <li><?= icon('phone') ?> <span><?= e($supportPhone) ?></span></li>
                <li><a href="<?= e(app_url('contact.php')) ?>" class="footer-cta-link">Send a Support Message &rarr;</a></li>
            </ul>
        </div>
    </div>

    <div class="footer-bottom">
        <div class="container footer-bottom-inner">
            <span>&copy; <?= date('Y') ?> <?= e($siteName) ?> — <?= e($campusName) ?>. All rights reserved.</span>
            <span>Privacy-first recovery • Verified campus claims</span>
        </div>
    </div>
</footer>

<script src="<?= e(asset_url('js/main.js')) ?>"></script>
</body>
</html>
