<?php
/**
 * Claims to Review — Allows Item Reporters to Verify & Approve/Reject Claims on Their Reports
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';

$user = require_login(true);
$uid = (int)$user['id'];
$db = getDB();

$filterItemId = (int)($_GET['item_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Security verification failed. Please try again.');
        redirect('user/review-claims.php');
    }

    $claimId = (int)($_POST['claim_id'] ?? 0);
    $decision = (string)($_POST['decision'] ?? '');
    $notes = trim((string)($_POST['reviewer_notes'] ?? ''));

    // Verify ownership of the underlying item
    $cStmt = $db->prepare(
        'SELECT cl.*, i.user_id AS item_owner_id, i.title AS item_title, i.id AS item_id
         FROM claims cl
         INNER JOIN items i ON i.id = cl.item_id
         WHERE cl.id = ?
         LIMIT 1'
    );
    $cStmt->execute([$claimId]);
    $claim = $cStmt->fetch();

    if (!$claim || (int)$claim['item_owner_id'] !== $uid) {
        set_flash('error', 'Claim not found or permission denied.');
        redirect('user/review-claims.php');
    }

    if ($decision === 'approve') {
        $db->prepare(
            "UPDATE claims SET status = 'approved', reviewer_id = ?, reviewer_notes = ?, reviewed_at = NOW() WHERE id = ?"
        )->execute([$uid, $notes !== '' ? $notes : 'Verified by item reporter.', $claimId]);

        $db->prepare("UPDATE items SET status = 'claimed' WHERE id = ? AND status = 'open'")->execute([(int)$claim['item_id']]);

        create_notification(
            (int)$claim['claimant_id'],
            'Your Ownership Claim Was Approved!',
            'Your claim for "' . $claim['item_title'] . '" has been approved. Check My Claims for handover contact details.',
            'user/my-claims.php',
            'success'
        );

        set_flash('success', 'Claim approved! Handover contact details have been shared privately with the claimant.');
    } elseif ($decision === 'reject') {
        $db->prepare(
            "UPDATE claims SET status = 'rejected', reviewer_id = ?, reviewer_notes = ?, reviewed_at = NOW() WHERE id = ?"
        )->execute([$uid, $notes !== '' ? $notes : 'Ownership proof did not match item details.', $claimId]);

        create_notification(
            (int)$claim['claimant_id'],
            'Claim Update',
            'Your claim for "' . $claim['item_title'] . '" was not approved.',
            'user/my-claims.php',
            'warning'
        );

        set_flash('info', 'Claim rejected and claimant notified.');
    } elseif ($decision === 'returned') {
        $db->prepare(
            "UPDATE claims SET status = 'returned', reviewer_id = ?, reviewer_notes = COALESCE(NULLIF(?, ''), reviewer_notes), reviewed_at = COALESCE(reviewed_at, NOW()), returned_at = NOW() WHERE id = ?"
        )->execute([$uid, $notes, $claimId]);

        $db->prepare("UPDATE items SET status = 'returned' WHERE id = ?")->execute([(int)$claim['item_id']]);

        create_notification(
            (int)$claim['claimant_id'],
            'Item Handover Completed',
            '"' . $claim['item_title'] . '" has been marked as Successfully Returned.',
            'user/my-claims.php',
            'success'
        );

        set_flash('success', 'Recovery complete! Item marked as Successfully Returned.');
    }

    $redir = 'user/review-claims.php' . ($filterItemId > 0 ? '?item_id=' . $filterItemId : '');
    redirect($redir);
}

$where = ['i.user_id = ?'];
$params = [$uid];
if ($filterItemId > 0) {
    $where[] = 'i.id = ?';
    $params[] = $filterItemId;
}

$sql = "SELECT cl.*, i.title AS item_title, i.type AS item_type, i.image_path AS item_image, i.status AS item_status,
               u.full_name AS claimant_name, u.role AS claimant_role, u.department AS claimant_department,
               u.campus_id AS claimant_campus_id, u.email AS claimant_email, u.phone AS claimant_phone
        FROM claims cl
        INNER JOIN items i ON i.id = cl.item_id
        INNER JOIN users u ON u.id = cl.claimant_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY FIELD(cl.status, 'pending', 'approved', 'returned', 'rejected'), cl.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$claims = $stmt->fetchAll();

$pageTitle = 'Claims to Review';
$isDashboard = true;
$userSidebarActive = 'review';

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/dashboard-sidebar.php';
?>

<div class="dash-header">
    <div>
        <h1>Incoming Claims on Your Items</h1>
        <p>Verify ownership proof submitted by campus members, approve legitimate claims, and confirm handovers.</p>
    </div>
    <div class="dash-actions">
        <?php if ($filterItemId > 0): ?>
            <a href="<?= e(app_url('user/review-claims.php')) ?>" class="btn btn-outline btn-sm">Show All Items</a>
        <?php endif; ?>
        <a href="<?= e(app_url('user/my-reports.php')) ?>" class="btn btn-outline btn-sm">&larr; My Reports</a>
    </div>
</div>

<?php if ($claims === []): ?>
    <div class="panel-card">
        <div class="panel-body">
            <div class="empty-state">
                <span class="empty-state-icon"><?= icon('shield') ?></span>
                <h3>No claims to review yet</h3>
                <p>When someone claims an item you reported, their ownership proof and verification details will appear here.</p>
            </div>
        </div>
    </div>
<?php else: ?>
    <div style="display:flex;flex-direction:column;gap:18px;">
        <?php foreach ($claims as $cl): ?>
            <div class="panel-card" style="margin-bottom:0;">
                <div class="panel-head">
                    <div style="display:flex;align-items:center;gap:12px;">
                        <img src="<?= e(item_image_url($cl['item_image'])) ?>" alt="" class="table-thumb">
                        <div>
                            <a href="<?= e(app_url('item-details.php?id=' . (int)$cl['item_id'])) ?>" style="font-weight:700;font-size:15.5px;">
                                <?= e($cl['item_title']) ?>
                            </a>
                            <div style="font-size:12.5px;color:var(--slate-500);">
                                Claim #<?= (int)$cl['id'] ?> • Submitted <?= e(time_ago($cl['created_at'])) ?>
                            </div>
                        </div>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;">
                        <?= status_badge((string)$cl['status']) ?>
                    </div>
                </div>

                <div class="panel-body">
                    <div class="grid-2" style="gap:20px;">
                        <div>
                            <div class="spec-box" style="margin-bottom:12px;">
                                <small>Claimant</small>
                                <strong><?= e($cl['claimant_name']) ?></strong>
                                <div style="font-size:12.5px;color:var(--slate-600);">
                                    <?= e(ucfirst($cl['claimant_role'])) ?>
                                    <?= !empty($cl['claimant_campus_id']) ? ' • ' . e($cl['claimant_campus_id']) : '' ?>
                                    <?= !empty($cl['claimant_department']) ? ' • ' . e($cl['claimant_department']) : '' ?>
                                </div>
                            </div>

                            <div class="spec-box" style="margin-bottom:12px;">
                                <small>Claim Description</small>
                                <p style="font-size:13.5px;color:var(--slate-700);margin-top:4px;"><?= e($cl['claim_description']) ?></p>
                            </div>

                            <div class="spec-box">
                                <small>Ownership Proof Provided</small>
                                <p style="font-size:13.5px;color:var(--navy-900);font-weight:500;margin-top:4px;"><?= e($cl['ownership_proof']) ?></p>
                                <?php if (!empty($cl['additional_info'])): ?>
                                    <p style="font-size:12.5px;color:var(--slate-600);margin-top:8px;">Note: <?= e($cl['additional_info']) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div style="display:flex;flex-direction:column;justify-content:space-between;gap:14px;">
                            <?php if (!empty($cl['proof_image_path'])): ?>
                                <div>
                                    <span class="form-label">Uploaded Supporting Photo</span>
                                    <img src="<?= e(item_image_url($cl['proof_image_path'])) ?>" alt="Supporting proof" style="max-height:190px;border-radius:10px;border:1px solid var(--border-light);">
                                </div>
                            <?php endif; ?>

                            <?php if (in_array($cl['status'], ['approved', 'returned'], true)): ?>
                                <div class="alert alert-success">
                                    <span class="alert-icon"><?= icon('check-circle') ?></span>
                                    <div class="alert-body">
                                        <strong>Verified Claimant Contact:</strong><br>
                                        Email: <?= e($cl['claimant_email']) ?><br>
                                        Phone: <?= e($cl['claimant_phone'] ?: 'Not provided') ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if ($cl['status'] === 'pending'): ?>
                                <form method="post" action="<?= e(app_url('user/review-claims.php' . ($filterItemId > 0 ? '?item_id=' . $filterItemId : ''))) ?>" class="spec-box">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="claim_id" value="<?= (int)$cl['id'] ?>">
                                    <div class="form-group" style="margin-bottom:10px;">
                                        <label class="form-label">Reviewer Notes / Handover Instructions</label>
                                        <input type="text" name="reviewer_notes" class="form-control" placeholder="e.g., Verified! Meet at Library Desk at 2 PM.">
                                    </div>
                                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                        <button type="submit" name="decision" value="approve" class="btn btn-success btn-sm">
                                            <?= icon('check') ?> Approve Claim
                                        </button>
                                        <button type="submit" name="decision" value="reject" class="btn btn-danger btn-sm">
                                            <?= icon('x') ?> Reject Claim
                                        </button>
                                    </div>
                                </form>
                            <?php elseif ($cl['status'] === 'approved'): ?>
                                <form method="post" action="<?= e(app_url('user/review-claims.php' . ($filterItemId > 0 ? '?item_id=' . $filterItemId : ''))) ?>" data-confirm="Confirm item has been handed back to the owner?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="claim_id" value="<?= (int)$cl['id'] ?>">
                                    <button type="submit" name="decision" value="returned" class="btn btn-primary">
                                        <?= icon('check-circle') ?> Mark Item as Returned
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php
require_once dirname(__DIR__) . '/includes/dashboard-end.php';
require_once dirname(__DIR__) . '/includes/footer.php';
?>
