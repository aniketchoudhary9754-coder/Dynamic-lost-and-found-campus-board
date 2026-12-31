<?php
/**
 * Admin — Website Settings Management
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';

$admin = require_admin();
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Security verification failed.');
        redirect('admin/settings.php');
    }

    $updates = [
        'site_name'              => trim((string)($_POST['site_name'] ?? 'CampusTrace')),
        'campus_name'            => trim((string)($_POST['campus_name'] ?? 'Campus Community')),
        'support_email'          => trim((string)($_POST['support_email'] ?? 'lostfound@campus.edu')),
        'support_phone'          => trim((string)($_POST['support_phone'] ?? '')),
        'security_desk_location' => trim((string)($_POST['security_desk_location'] ?? '')),
        'security_desk_hours'    => trim((string)($_POST['security_desk_hours'] ?? '')),
        'require_item_approval'  => !empty($_POST['require_item_approval']) ? '1' : '0',
        'allow_registration'     => !empty($_POST['allow_registration']) ? '1' : '0',
        'max_upload_mb'          => (string)max(1, min(15, (int)($_POST['max_upload_mb'] ?? 5))),
        'announcement_banner'    => trim((string)($_POST['announcement_banner'] ?? '')),
    ];

    if ($updates['site_name'] === '' || !filter_var($updates['support_email'], FILTER_VALIDATE_EMAIL)) {
        set_flash('error', 'Site Name and a valid Support Email are required.');
        redirect('admin/settings.php');
    }

    $stmt = $db->prepare(
        'INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    foreach ($updates as $k => $v) {
        $stmt->execute([$k, $v]);
    }

    set_flash('success', 'Website settings updated and applied across the campus board.');
    redirect('admin/settings.php');
}

$settings = get_all_settings(true);

$pageTitle = 'Website Settings';
$isDashboard = true;
$adminSidebarActive = 'settings';

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/admin-sidebar.php';
?>

<div class="dash-header">
    <div>
        <h1>Website Settings</h1>
        <p>Configure campus identity, security desk info, moderation behavior, and upload limits.</p>
    </div>
</div>

<div class="panel-card">
    <div class="panel-head">
        <h2>General &amp; Campus Desk Configuration</h2>
    </div>
    <div class="panel-body">
        <form method="post" action="<?= e(app_url('admin/settings.php')) ?>">
            <?= csrf_field() ?>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="site_name" class="form-label">Platform Name <span class="req">*</span></label>
                    <input type="text" id="site_name" name="site_name" class="form-control" required value="<?= e($settings['site_name']) ?>">
                </div>
                <div class="form-group">
                    <label for="campus_name" class="form-label">College / Campus Name <span class="req">*</span></label>
                    <input type="text" id="campus_name" name="campus_name" class="form-control" required value="<?= e($settings['campus_name']) ?>">
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="support_email" class="form-label">Support Email <span class="req">*</span></label>
                    <input type="email" id="support_email" name="support_email" class="form-control" required value="<?= e($settings['support_email']) ?>">
                </div>
                <div class="form-group">
                    <label for="support_phone" class="form-label">Support Phone</label>
                    <input type="text" id="support_phone" name="support_phone" class="form-control" value="<?= e($settings['support_phone']) ?>">
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="security_desk_location" class="form-label">Security Desk Location</label>
                    <input type="text" id="security_desk_location" name="security_desk_location" class="form-control" value="<?= e($settings['security_desk_location']) ?>">
                </div>
                <div class="form-group">
                    <label for="security_desk_hours" class="form-label">Security Desk Hours</label>
                    <input type="text" id="security_desk_hours" name="security_desk_hours" class="form-control" value="<?= e($settings['security_desk_hours']) ?>">
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="max_upload_mb" class="form-label">Max Upload Image Size (MB)</label>
                    <input type="number" id="max_upload_mb" name="max_upload_mb" class="form-control" min="1" max="15" value="<?= (int)$settings['max_upload_mb'] ?>">
                </div>
                <div class="form-group">
                    <label for="announcement_banner" class="form-label">Top Announcement Banner (leave blank to hide)</label>
                    <input type="text" id="announcement_banner" name="announcement_banner" class="form-control" value="<?= e($settings['announcement_banner']) ?>">
                </div>
            </div>

            <div class="form-row-2" style="margin-top:8px;">
                <label class="spec-box" style="display:flex;align-items:flex-start;gap:10px;cursor:pointer;">
                    <input type="checkbox" name="require_item_approval" value="1" <?= $settings['require_item_approval'] === '1' ? 'checked' : '' ?> style="margin-top:3px;">
                    <div>
                        <strong>Require Admin Approval Before Publishing</strong>
                        <div style="font-size:12.5px;color:var(--slate-600);margin-top:2px;">When enabled, student/faculty reports enter Pending Review queue before going public.</div>
                    </div>
                </label>

                <label class="spec-box" style="display:flex;align-items:flex-start;gap:10px;cursor:pointer;">
                    <input type="checkbox" name="allow_registration" value="1" <?= $settings['allow_registration'] === '1' ? 'checked' : '' ?> style="margin-top:3px;">
                    <div>
                        <strong>Allow New User Registrations</strong>
                        <div style="font-size:12.5px;color:var(--slate-600);margin-top:2px;">Allow students and faculty to sign up on the Registration page.</div>
                    </div>
                </label>
            </div>

            <div style="margin-top:22px;display:flex;justify-content:flex-end;">
                <button type="submit" class="btn btn-primary btn-lg">Save Website Settings</button>
            </div>
        </form>
    </div>
</div>

<?php
require_once dirname(__DIR__) . '/includes/dashboard-end.php';
require_once dirname(__DIR__) . '/includes/footer.php';
?>
