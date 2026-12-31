<?php
/**
 * Edit Item Report — Allows Owner (or Admin) to Update Listing Details
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';

$user = require_login(true);
$itemId = (int)($_GET['id'] ?? $_POST['item_id'] ?? 0);
$db = getDB();

$stmt = $db->prepare('SELECT * FROM items WHERE id = ? LIMIT 1');
$stmt->execute([$itemId]);
$item = $stmt->fetch();

if (!$item || ((int)$item['user_id'] !== (int)$user['id'] && $user['role'] !== 'admin')) {
    set_flash('error', 'You do not have permission to edit this report.');
    redirect('user/my-reports.php');
}

$categories = get_categories(false);
$locations = get_campus_locations();
$errors = [];

$isStandardLocation = in_array($item['location'], $locations, true);
$form = [
    'title'              => $item['title'],
    'type'               => $item['type'],
    'category_id'        => (string)$item['category_id'],
    'location_select'    => $isStandardLocation ? $item['location'] : '__other__',
    'custom_location'    => $isStandardLocation ? '' : $item['location'],
    'incident_date'      => $item['incident_date'],
    'brand_color'        => (string)$item['brand_color'],
    'description'        => $item['description'],
    'reward_or_note'     => (string)$item['reward_or_note'],
    'contact_preference' => $item['contact_preference'],
    'status'             => $item['status'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Security verification failed. Please try again.';
    }

    $form['title'] = trim((string)($_POST['title'] ?? ''));
    $form['type'] = in_array($_POST['type'] ?? '', ['lost', 'found'], true) ? $_POST['type'] : $item['type'];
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
    $form['status'] = in_array($_POST['status'] ?? '', ['open', 'claimed', 'returned', 'closed'], true)
        ? $_POST['status']
        : $item['status'];

    $finalLocation = $form['location_select'] === '__other__'
        ? $form['custom_location']
        : $form['location_select'];

    if (mb_strlen($form['title']) < 3 || mb_strlen($form['title']) > 180) {
        $errors[] = 'Item title must be between 3 and 180 characters.';
    }
    $catId = (int)$form['category_id'];
    $validCats = array_map(fn($c) => (int)$c['id'], $categories);
    if (!in_array($catId, $validCats, true)) {
        $errors[] = 'Please choose a valid category.';
    }
    if ($finalLocation === '') {
        $errors[] = 'Please enter a valid campus location.';
    }
    if (!is_valid_date($form['incident_date']) || $form['incident_date'] > date('Y-m-d')) {
        $errors[] = 'Please enter a valid date.';
    }
    if (mb_strlen($form['description']) < 15) {
        $errors[] = 'Description must be at least 15 characters.';
    }

    $newImagePath = $item['image_path'];
    $uploadedNew = null;
    if (isset($_FILES['item_image'])) {
        $uploadErr = null;
        $uploadedNew = handle_image_upload($_FILES['item_image'], 'items', $uploadErr);
        if ($uploadErr !== null) {
            $errors[] = $uploadErr;
        } elseif ($uploadedNew !== null) {
            $newImagePath = $uploadedNew;
        }
    }

    if (!empty($_POST['remove_image']) && $uploadedNew === null) {
        $newImagePath = null;
    }

    if ($errors === []) {
        if ($uploadedNew !== null || !empty($_POST['remove_image'])) {
            delete_uploaded_file($item['image_path']);
        }

        $upd = $db->prepare(
            'UPDATE items
             SET category_id = ?, type = ?, title = ?, description = ?, location = ?,
                 incident_date = ?, image_path = ?, brand_color = ?, reward_or_note = ?,
                 contact_preference = ?, status = ?
             WHERE id = ?'
        );
        $upd->execute([
            $catId,
            $form['type'],
            $form['title'],
            $form['description'],
            $finalLocation,
            $form['incident_date'],
            $newImagePath,
            $form['brand_color'] !== '' ? $form['brand_color'] : null,
            $form['reward_or_note'] !== '' ? $form['reward_or_note'] : null,
            $form['contact_preference'],
            $form['status'],
            $itemId,
        ]);

        if ($form['status'] === 'returned') {
            $db->prepare("UPDATE claims SET status = 'returned', returned_at = NOW() WHERE item_id = ? AND status = 'approved'")->execute([$itemId]);
        }

        set_flash('success', 'Item report updated successfully.');
        redirect($user['role'] === 'admin' && (int)$item['user_id'] !== (int)$user['id'] ? 'admin/manage-items.php' : 'user/my-reports.php');
    } elseif ($uploadedNew !== null) {
        delete_uploaded_file($uploadedNew);
    }
}

$pageTitle = 'Edit Report';
$isDashboard = true;
$userSidebarActive = 'reports';

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/dashboard-sidebar.php';
?>

<div class="dash-header">
    <div>
        <h1>Edit Report</h1>
        <p>Update item details, replace photograph, or change recovery status.</p>
    </div>
    <div class="dash-actions">
        <a href="<?= e(app_url('item-details.php?id=' . $itemId)) ?>" class="btn btn-outline btn-sm">View Public Listing</a>
        <a href="<?= e(app_url('user/my-reports.php')) ?>" class="btn btn-outline btn-sm">&larr; Back to My Reports</a>
    </div>
</div>

<?php if ($errors !== []): ?>
    <div class="alert alert-error" style="margin-bottom:18px;">
        <span class="alert-icon"><?= icon('alert') ?></span>
        <div class="alert-body">
            <?php foreach ($errors as $err): ?>
                <div><?= e($err) ?></div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<div class="panel-card">
    <div class="panel-body">
        <form method="post" action="<?= e(app_url('user/edit-item.php?id=' . $itemId)) ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="item_id" value="<?= $itemId ?>">

            <div class="form-row-3">
                <div class="form-group">
                    <label for="type" class="form-label">Report Type</label>
                    <select id="type" name="type" class="form-select">
                        <option value="lost" <?= $form['type'] === 'lost' ? 'selected' : '' ?>>Lost Item</option>
                        <option value="found" <?= $form['type'] === 'found' ? 'selected' : '' ?>>Found Item</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="category_id" class="form-label">Category <span class="req">*</span></label>
                    <select id="category_id" name="category_id" class="form-select" required>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int)$cat['id'] ?>" <?= (string)$cat['id'] === $form['category_id'] ? 'selected' : '' ?>>
                                <?= e($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="status" class="form-label">Recovery Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="open" <?= $form['status'] === 'open' ? 'selected' : '' ?>>Open</option>
                        <option value="claimed" <?= $form['status'] === 'claimed' ? 'selected' : '' ?>>Claim In Progress</option>
                        <option value="returned" <?= $form['status'] === 'returned' ? 'selected' : '' ?>>Returned</option>
                        <option value="closed" <?= $form['status'] === 'closed' ? 'selected' : '' ?>>Closed</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="title" class="form-label">Item Title <span class="req">*</span></label>
                <input type="text" id="title" name="title" class="form-control" required maxlength="180" value="<?= e($form['title']) ?>">
            </div>

            <div class="form-row-3">
                <div class="form-group">
                    <label for="location_select" class="form-label">Campus Location <span class="req">*</span></label>
                    <select id="location_select" name="location_select" class="form-select" required data-location-select="customLocationGroup">
                        <?php foreach ($locations as $loc): ?>
                            <option value="<?= e($loc) ?>" <?= $form['location_select'] === $loc ? 'selected' : '' ?>><?= e($loc) ?></option>
                        <?php endforeach; ?>
                        <option value="__other__" <?= $form['location_select'] === '__other__' ? 'selected' : '' ?>>Other Campus Spot</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="incident_date" class="form-label">Incident Date <span class="req">*</span></label>
                    <input type="date" id="incident_date" name="incident_date" class="form-control" required max="<?= date('Y-m-d') ?>" value="<?= e($form['incident_date']) ?>">
                </div>
                <div class="form-group">
                    <label for="brand_color" class="form-label">Brand / Color</label>
                    <input type="text" id="brand_color" name="brand_color" class="form-control" value="<?= e($form['brand_color']) ?>">
                </div>
            </div>

            <div class="form-group" id="customLocationGroup" style="display:none;">
                <label for="custom_location" class="form-label">Specify Exact Location <span class="req">*</span></label>
                <input type="text" id="custom_location" name="custom_location" class="form-control" value="<?= e($form['custom_location']) ?>">
            </div>

            <div class="form-group">
                <label for="description" class="form-label">Description <span class="req">*</span></label>
                <textarea id="description" name="description" class="form-textarea" required><?= e($form['description']) ?></textarea>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="contact_preference" class="form-label">Handover Preference</label>
                    <select id="contact_preference" name="contact_preference" class="form-select">
                        <option value="platform_claim" <?= $form['contact_preference'] === 'platform_claim' ? 'selected' : '' ?>>Platform Claim &amp; Messaging</option>
                        <option value="campus_desk" <?= $form['contact_preference'] === 'campus_desk' ? 'selected' : '' ?>>Campus Security Desk</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="reward_or_note" class="form-label">Public Note</label>
                    <input type="text" id="reward_or_note" name="reward_or_note" class="form-control" value="<?= e($form['reward_or_note']) ?>">
                </div>
            </div>

            <div class="form-row-2" style="align-items:start;">
                <div class="form-group">
                    <label class="form-label">Current Photo</label>
                    <img src="<?= e(item_image_url($item['image_path'])) ?>" alt="" style="width:100%;max-width:260px;height:170px;object-fit:cover;border-radius:10px;border:1px solid var(--border-light);">
                    <?php if (!empty($item['image_path'])): ?>
                        <label style="display:inline-flex;align-items:center;gap:6px;margin-top:10px;font-size:13px;cursor:pointer;">
                            <input type="checkbox" name="remove_image" value="1"> Remove current image
                        </label>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label class="form-label">Upload Replacement Photo</label>
                    <div class="upload-dropzone" data-image-upload>
                        <input type="file" name="item_image" accept="image/jpeg,image/png,image/webp">
                        <strong>Click or drag new image here</strong>
                        <p style="font-size:12.5px;color:var(--slate-500);margin-top:4px;">JPG, PNG, WebP up to <?= (int)get_setting('max_upload_mb', '5') ?> MB</p>
                        <div class="upload-preview">
                            <img src="" alt="Preview">
                            <div>
                                <strong data-file-name style="display:block;font-size:13px;"></strong>
                                <span data-file-meta style="font-size:12px;color:var(--slate-500);"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:16px;">
                <a href="<?= e(app_url('user/my-reports.php')) ?>" class="btn btn-outline">Cancel</a>
                <button type="submit" class="btn btn-primary btn-lg">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<?php
require_once dirname(__DIR__) . '/includes/dashboard-end.php';
require_once dirname(__DIR__) . '/includes/footer.php';
?>
