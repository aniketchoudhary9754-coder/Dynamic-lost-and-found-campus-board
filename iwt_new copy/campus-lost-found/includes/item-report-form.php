<?php
/**
 * Shared Lost/Found Item Reporting Handler & Form Template
 * Expected: $reportType ('lost' | 'found')
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

$user = require_login(true);
$reportType = $reportType === 'found' ? 'found' : 'lost';
$isLost = $reportType === 'lost';

$pageTitle = $isLost ? 'Report Lost Item' : 'Report Found Item';
$activeNav = $isLost ? 'report-lost' : 'report-found';

$categories = get_categories(true);
$locations = get_campus_locations();
$requireApproval = get_setting('require_item_approval', '0') === '1';

$errors = [];
$form = [
    'title'              => '',
    'category_id'        => '',
    'location_select'    => '',
    'custom_location'    => '',
    'incident_date'      => date('Y-m-d'),
    'brand_color'        => '',
    'description'        => '',
    'reward_or_note'     => '',
    'contact_preference' => $isLost ? 'platform_claim' : 'platform_claim',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Security verification failed. Please refresh and submit again.';
    }

    $form['title'] = trim((string)($_POST['title'] ?? ''));
    $form['category_id'] = (string)($_POST['category_id'] ?? '');
    $form['location_select'] = trim((string)($_POST['location_select'] ?? ''));
    $form['custom_location'] = trim((string)($_POST['custom_location'] ?? ''));
    $form['incident_date'] = trim((string)($_POST['incident_date'] ?? ''));
    $form['brand_color'] = trim((string)($_POST['brand_color'] ?? ''));
    $form['description'] = trim((string)($_POST['description'] ?? ''));
    $form['reward_or_note'] = trim((string)($_POST['reward_or_note'] ?? ''));
    $form['contact_preference'] = in_array($_POST['contact_preference'] ?? '', ['platform_claim', 'campus_desk'], true)
        ? $_POST['contact_preference']
        : 'platform_claim';

    $finalLocation = $form['location_select'] === '__other__'
        ? $form['custom_location']
        : $form['location_select'];

    if (mb_strlen($form['title']) < 3 || mb_strlen($form['title']) > 180) {
        $errors[] = 'Please provide an item title between 3 and 180 characters.';
    }

    $catId = (int)$form['category_id'];
    $validCatIds = array_map(fn($c) => (int)$c['id'], $categories);
    if (!in_array($catId, $validCatIds, true)) {
        $errors[] = 'Please choose a valid category.';
    }

    if ($finalLocation === '' || mb_strlen($finalLocation) > 160) {
        $errors[] = 'Please select or enter the campus location.';
    }

    if (!is_valid_date($form['incident_date']) || $form['incident_date'] > date('Y-m-d')) {
        $errors[] = 'Please enter a valid date (cannot be in the future).';
    }

    if (mb_strlen($form['description']) < 15) {
        $errors[] = 'Please describe the item clearly (at least 15 characters) so matches can be verified.';
    }

    $uploadedImage = null;
    if (isset($_FILES['item_image'])) {
        $uploadError = null;
        $uploadedImage = handle_image_upload($_FILES['item_image'], 'items', $uploadError);
        if ($uploadError !== null) {
            $errors[] = $uploadError;
        }
    }

    if ($errors === []) {
        $approvalStatus = $requireApproval && $user['role'] !== 'admin' ? 'pending' : 'approved';

        $stmt = getDB()->prepare(
            'INSERT INTO items (user_id, category_id, type, title, description, location, incident_date, image_path, brand_color, reward_or_note, contact_preference, approval_status, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            (int)$user['id'],
            $catId,
            $reportType,
            $form['title'],
            $form['description'],
            $finalLocation,
            $form['incident_date'],
            $uploadedImage,
            $form['brand_color'] !== '' ? $form['brand_color'] : null,
            $form['reward_or_note'] !== '' ? $form['reward_or_note'] : null,
            $form['contact_preference'],
            $approvalStatus,
            'open',
        ]);

        $newItemId = (int)getDB()->lastInsertId();

        if ($approvalStatus === 'pending') {
            $admins = getDB()->query("SELECT id FROM users WHERE role = 'admin' AND status = 'active'")->fetchAll();
            foreach ($admins as $adm) {
                create_notification(
                    (int)$adm['id'],
                    'New Item Report Awaiting Approval',
                    $user['full_name'] . ' submitted a ' . $reportType . ' report: "' . $form['title'] . '".',
                    'admin/manage-items.php?approval=pending',
                    'warning'
                );
            }
            set_flash('success', 'Your ' . $reportType . ' item report has been submitted and is pending administrator approval.');
            redirect('user/my-reports.php');
        }

        set_flash('success', 'Your ' . $reportType . ' item report is now live on the campus board!');
        redirect('item-details.php?id=' . $newItemId);
    } else {
        if ($uploadedImage !== null) {
            delete_uploaded_file($uploadedImage);
        }
    }
}

require_once __DIR__ . '/header.php';
?>

<section class="page-banner">
    <div class="container page-banner-inner">
        <div>
            <h1><?= e($pageTitle) ?></h1>
            <p>
                <?= $isLost
                    ? 'Share clear identifying details and the last known campus location so anyone who finds it can reach you safely.'
                    : 'Thank you for helping a campus community member! Log the found item and withhold secret proof details if needed for claim verification.'
                ?>
            </p>
        </div>
        <a href="<?= e(app_url($isLost ? 'report-found.php' : 'report-lost.php')) ?>" class="btn btn-outline">
            Switch to <?= $isLost ? 'Report Found Item' : 'Report Lost Item' ?>
        </a>
    </div>
</section>

<section class="section" style="padding-top:34px;">
    <div class="container" style="max-width:860px;">
        <?php if ($requireApproval && $user['role'] !== 'admin'): ?>
            <div class="alert alert-info" style="margin-bottom:20px;">
                <span class="alert-icon"><?= icon('info') ?></span>
                <div class="alert-body">
                    <strong>Moderation Active:</strong> New reports appear in your <strong>My Reports</strong> dashboard immediately and go public once approved by Campus Administration.
                </div>
            </div>
        <?php endif; ?>

        <?php if ($errors !== []): ?>
            <div class="alert alert-error" style="margin-bottom:20px;">
                <span class="alert-icon"><?= icon('alert') ?></span>
                <div class="alert-body">
                    <?php foreach ($errors as $err): ?>
                        <div><?= e($err) ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="surface-card">
            <form method="post" action="<?= e(app_url($isLost ? 'report-lost.php' : 'report-found.php')) ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label for="title" class="form-label">Item Title <span class="req">*</span></label>
                    <input
                        type="text"
                        id="title"
                        name="title"
                        class="form-control"
                        required
                        maxlength="180"
                        value="<?= e($form['title']) ?>"
                        placeholder="<?= $isLost ? 'e.g., Space Gray iPad Air with Apple Pencil' : 'e.g., Black Leather Wallet found near Auditorium' ?>"
                    >
                </div>

                <div class="form-row-2">
                    <div class="form-group">
                        <label for="category_id" class="form-label">Category <span class="req">*</span></label>
                        <select id="category_id" name="category_id" class="form-select" required>
                            <option value="">Select category...</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int)$cat['id'] ?>" <?= (string)$cat['id'] === $form['category_id'] ? 'selected' : '' ?>>
                                    <?= e($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="incident_date" class="form-label"><?= $isLost ? 'Date Lost' : 'Date Found' ?> <span class="req">*</span></label>
                        <input type="date" id="incident_date" name="incident_date" class="form-control" required max="<?= date('Y-m-d') ?>" value="<?= e($form['incident_date']) ?>">
                    </div>
                </div>

                <div class="form-row-2">
                    <div class="form-group">
                        <label for="location_select" class="form-label">Campus Location <span class="req">*</span></label>
                        <select id="location_select" name="location_select" class="form-select" required data-location-select="customLocationGroup">
                            <option value="">Select campus location...</option>
                            <?php foreach ($locations as $loc): ?>
                                <option value="<?= e($loc) ?>" <?= $form['location_select'] === $loc ? 'selected' : '' ?>>
                                    <?= e($loc) ?>
                                </option>
                            <?php endforeach; ?>
                            <option value="__other__" <?= $form['location_select'] === '__other__' ? 'selected' : '' ?>>Other Campus Spot (Specify)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="brand_color" class="form-label">Brand / Color / Identifier</label>
                        <input type="text" id="brand_color" name="brand_color" class="form-control" maxlength="120" value="<?= e($form['brand_color']) ?>" placeholder="e.g., Dell Silver, Navy Silicone Case">
                    </div>
                </div>

                <div class="form-group" id="customLocationGroup" style="display:none;">
                    <label for="custom_location" class="form-label">Specify Exact Location <span class="req">*</span></label>
                    <input type="text" id="custom_location" name="custom_location" class="form-control" maxlength="160" value="<?= e($form['custom_location']) ?>" placeholder="e.g., Robotics Lab Room 302">
                </div>

                <div class="form-group">
                    <label for="description" class="form-label">Detailed Description <span class="req">*</span></label>
                    <textarea
                        id="description"
                        name="description"
                        class="form-textarea"
                        required
                        placeholder="<?= $isLost
                            ? 'Describe distinguishing scratches, stickers, cover color, or contents to help someone recognize it...'
                            : 'Describe where you found it and general appearance. Tip: keep one unique detail private so the real owner can prove ownership!'
                        ?>"
                    ><?= e($form['description']) ?></textarea>
                </div>

                <div class="form-row-2">
                    <div class="form-group">
                        <label for="contact_preference" class="form-label">Handover Preference</label>
                        <select id="contact_preference" name="contact_preference" class="form-select">
                            <option value="platform_claim" <?= $form['contact_preference'] === 'platform_claim' ? 'selected' : '' ?>>
                                Verify via Platform Claim &amp; Private Messaging
                            </option>
                            <option value="campus_desk" <?= $form['contact_preference'] === 'campus_desk' ? 'selected' : '' ?>>
                                Drop-off / Pickup via Campus Security Desk (<?= e(get_setting('security_desk_location', 'Room 104')) ?>)
                            </option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="reward_or_note" class="form-label">Optional Public Note</label>
                        <input type="text" id="reward_or_note" name="reward_or_note" class="form-control" maxlength="255" value="<?= e($form['reward_or_note']) ?>" placeholder="<?= $isLost ? 'e.g., Contains important thesis notes' : 'e.g., Turned in at Block B office' ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Item Photograph (JPG, PNG, WebP — max <?= (int)get_setting('max_upload_mb', '5') ?> MB)</label>
                    <div class="upload-dropzone" data-image-upload>
                        <input type="file" name="item_image" accept="image/jpeg,image/png,image/webp">
                        <div style="color:var(--indigo-600);margin-bottom:6px;"><?= icon('upload') ?></div>
                        <strong>Click to browse or drag &amp; drop an image</strong>
                        <p style="font-size:13px;color:var(--slate-500);margin-top:4px;">Clear photos significantly speed up identification and recovery.</p>
                        <div class="upload-preview">
                            <img src="" alt="Preview">
                            <div style="flex:1;">
                                <strong data-file-name style="display:block;font-size:13.5px;"></strong>
                                <span data-file-meta style="font-size:12px;color:var(--slate-500);"></span>
                            </div>
                            <button type="button" class="btn btn-outline btn-xs" data-clear-upload>Remove</button>
                        </div>
                    </div>
                </div>

                <div style="display:flex;justify-content:flex-end;gap:12px;margin-top:24px;">
                    <a href="<?= e(app_url($isLost ? 'lost-items.php' : 'found-items.php')) ?>" class="btn btn-outline">Cancel</a>
                    <button type="submit" class="btn btn-primary btn-lg">
                        <?= icon('check-circle') ?> Submit <?= $isLost ? 'Lost' : 'Found' ?> Report
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
