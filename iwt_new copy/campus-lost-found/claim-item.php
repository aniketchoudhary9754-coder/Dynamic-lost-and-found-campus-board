<?php
/**
 * Submit Ownership / Recovery Claim
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = require_login(true);
$itemId = (int)($_GET['item_id'] ?? $_POST['item_id'] ?? 0);

if ($itemId <= 0) {
    set_flash('error', 'Please select an item to claim.');
    redirect('search.php');
}

$db = getDB();
$stmt = $db->prepare(
    "SELECT i.*, c.name AS category_name, u.full_name AS reporter_name
     FROM items i
     INNER JOIN categories c ON c.id = i.category_id
     INNER JOIN users u ON u.id = i.user_id
     WHERE i.id = ? AND i.approval_status = 'approved'
     LIMIT 1"
);
$stmt->execute([$itemId]);
$item = $stmt->fetch();

if (!$item) {
    set_flash('error', 'This item could not be found or is not open for claims.');
    redirect('search.php');
}

if ((int)$item['user_id'] === (int)$user['id']) {
    set_flash('warning', 'You cannot submit an ownership claim on your own post.');
    redirect('item-details.php?id=' . $itemId);
}

if (in_array($item['status'], ['returned', 'closed'], true)) {
    set_flash('warning', 'This item has already been ' . $item['status'] . '.');
    redirect('item-details.php?id=' . $itemId);
}

// Block duplicate active claim
$dupStmt = $db->prepare(
    "SELECT id, status FROM claims WHERE item_id = ? AND claimant_id = ? AND status IN ('pending','approved','returned') LIMIT 1"
);
$dupStmt->execute([$itemId, (int)$user['id']]);
if ($dupStmt->fetch()) {
    set_flash('info', 'You already have an active or approved claim for this item.');
    redirect('user/my-claims.php');
}

$errors = [];
$form = [
    'claim_description' => '',
    'ownership_proof'   => '',
    'additional_info'   => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Security verification failed. Please try again.';
    }

    $form['claim_description'] = trim((string)($_POST['claim_description'] ?? ''));
    $form['ownership_proof'] = trim((string)($_POST['ownership_proof'] ?? ''));
    $form['additional_info'] = trim((string)($_POST['additional_info'] ?? ''));

    if (mb_strlen($form['claim_description']) < 15) {
        $errors[] = 'Please describe why this item belongs to you (at least 15 characters).';
    }
    if (mb_strlen($form['ownership_proof']) < 10) {
        $errors[] = 'Please provide specific ownership proof (e.g., serial digits, wallpaper, contents, markings).';
    }

    $proofPath = null;
    if (isset($_FILES['proof_image'])) {
        $uploadErr = null;
        $proofPath = handle_image_upload($_FILES['proof_image'], 'proofs', $uploadErr);
        if ($uploadErr !== null) {
            $errors[] = $uploadErr;
        }
    }

    if ($errors === []) {
        $ins = $db->prepare(
            'INSERT INTO claims (item_id, claimant_id, claim_description, ownership_proof, proof_image_path, additional_info, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([
            $itemId,
            (int)$user['id'],
            $form['claim_description'],
            $form['ownership_proof'],
            $proofPath,
            $form['additional_info'] !== '' ? $form['additional_info'] : null,
            'pending',
        ]);

        // Notify item owner
        create_notification(
            (int)$item['user_id'],
            'New Claim Submitted',
            $user['full_name'] . ' submitted an ownership claim for "' . $item['title'] . '".',
            'user/review-claims.php?item_id=' . $itemId,
            'claim'
        );

        // Notify admins
        $admins = $db->query("SELECT id FROM users WHERE role = 'admin' AND status = 'active'")->fetchAll();
        foreach ($admins as $adm) {
            if ((int)$adm['id'] !== (int)$item['user_id']) {
                create_notification(
                    (int)$adm['id'],
                    'New Ownership Claim to Moderate',
                    $user['full_name'] . ' claimed "' . $item['title'] . '".',
                    'admin/manage-claims.php',
                    'claim'
                );
            }
        }

        set_flash('success', 'Your claim has been submitted! Track review status in My Claims.');
        redirect('user/my-claims.php');
    } elseif ($proofPath !== null) {
        delete_uploaded_file($proofPath);
    }
}

$pageTitle = 'Claim Item';
$activeNav = $item['type'] === 'lost' ? 'lost' : 'found';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container page-banner-inner">
        <div>
            <h1><?= $item['type'] === 'found' ? 'Submit Ownership Claim' : 'Submit Recovery Match Claim' ?></h1>
            <p>Provide accurate identifying details so the reporter or Campus Security Admin can verify ownership safely.</p>
        </div>
        <a href="<?= e(app_url('item-details.php?id=' . $itemId)) ?>" class="btn btn-outline">&larr; Back to Item</a>
    </div>
</section>

<section class="section" style="padding-top:34px;">
    <div class="container detail-grid">
        <div class="surface-card">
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

            <form method="post" action="<?= e(app_url('claim-item.php?item_id=' . $itemId)) ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="item_id" value="<?= $itemId ?>">

                <div class="form-group">
                    <label for="claim_description" class="form-label">Claim Description <span class="req">*</span></label>
                    <textarea
                        id="claim_description"
                        name="claim_description"
                        class="form-textarea"
                        required
                        placeholder="<?= $item['type'] === 'found'
                            ? 'Explain when and where you likely misplaced this item and describe anything unique about it...'
                            : 'Explain where you found this item, its condition, and how it matches the lost listing...'
                        ?>"
                    ><?= e($form['claim_description']) ?></textarea>
                </div>

                <div class="form-group">
                    <label for="ownership_proof" class="form-label">Ownership / Verification Proof <span class="req">*</span></label>
                    <textarea
                        id="ownership_proof"
                        name="ownership_proof"
                        class="form-textarea"
                        required
                        placeholder="Provide proof only the owner or finder would know (e.g., last 4 serial characters, wallpaper, inside contents, student ID number, stickers)..."
                    ><?= e($form['ownership_proof']) ?></textarea>
                </div>

                <div class="form-group">
                    <label for="additional_info" class="form-label">Additional Information &amp; Preferred Campus Pickup Time</label>
                    <textarea id="additional_info" name="additional_info" class="form-textarea" style="min-height:84px;" placeholder="e.g., Available between 12 PM – 4 PM near Library or Security Desk..."><?= e($form['additional_info']) ?></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Optional Supporting Proof Image (Invoice, Photo, ID)</label>
                    <div class="upload-dropzone" data-image-upload>
                        <input type="file" name="proof_image" accept="image/jpeg,image/png,image/webp">
                        <div style="color:var(--indigo-600);margin-bottom:4px;"><?= icon('upload') ?></div>
                        <strong>Upload optional photo proof</strong>
                        <p style="font-size:12.5px;color:var(--slate-500);margin-top:3px;">Visible only to the item reporter and campus administrators.</p>
                        <div class="upload-preview">
                            <img src="" alt="Proof preview">
                            <div style="flex:1;">
                                <strong data-file-name style="display:block;font-size:13px;"></strong>
                                <span data-file-meta style="font-size:12px;color:var(--slate-500);"></span>
                            </div>
                            <button type="button" class="btn btn-outline btn-xs" data-clear-upload>Remove</button>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg btn-block">
                    <?= icon('shield') ?> Submit Verification Claim
                </button>
            </form>
        </div>

        <aside class="surface-card">
            <h2 style="font-size:17px;margin-bottom:14px;">Item Being Claimed</h2>
            <div style="border:1px solid var(--border-light);border-radius:var(--radius-md);overflow:hidden;margin-bottom:14px;">
                <img src="<?= e(item_image_url($item['image_path'])) ?>" alt="<?= e($item['title']) ?>" style="width:100%;height:190px;object-fit:cover;">
            </div>
            <div style="margin-bottom:8px;"><?= status_badge((string)$item['status'], (string)$item['type']) ?></div>
            <h3 style="font-size:18px;margin-bottom:10px;"><?= e($item['title']) ?></h3>
            <div class="item-card-details" style="margin-bottom:14px;">
                <div class="detail-row"><?= icon('tag') ?> <span><?= e($item['category_name']) ?></span></div>
                <div class="detail-row"><?= icon('map-pin') ?> <span><?= e($item['location']) ?></span></div>
                <div class="detail-row"><?= icon('calendar') ?> <span><?= e(format_date($item['incident_date'])) ?></span></div>
                <div class="detail-row"><?= icon('user') ?> <span>Reported by <?= e($item['reporter_name']) ?></span></div>
            </div>
            <div class="privacy-note" style="margin:0;">
                <?= icon('lock') ?>
                <div>Your phone number &amp; email stay hidden unless this claim is approved.</div>
            </div>
        </aside>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
