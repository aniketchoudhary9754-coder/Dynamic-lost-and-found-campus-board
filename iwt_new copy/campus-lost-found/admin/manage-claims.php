<?php
/**
 * Admin — Manage & Verify Ownership Claims
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';

$admin = require_admin();
$adminId = (int)$admin['id'];
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Security verification failed.');
        redirect('admin/manage-claims.php');
    }

    $claimId = (int)($_POST['claim_id'] ?? 0);
    $action = (string)($_POST['action'] ?? '');
    $notes = trim((string)($_POST['reviewer_notes'] ?? ''));

    $cStmt = $db->prepare(
        'SELECT cl.*, i.title AS item_title, i.user_id AS item_owner_id
         FROM claims cl
         INNER JOIN items i ON i.id = cl.item_id
         WHERE cl.id = ? LIMIT 1'
    );
    $cStmt->execute([$claimId]);
    $claim = $cStmt->fetch();

    if (!$claim) {
        set_flash('error', 'Claim not found.');
        redirect('admin/manage-claims.php');
    }

    if ($action === 'approve') {
        $db->prepare(
            "UPDATE claims SET status = 'approved', reviewer_id = ?, reviewer_notes = ?, reviewed_at = NOW() WHERE id = ?"
        )->execute([$adminId, $notes !== '' ? $notes : 'Verified by Campus Administration.', $claimId]);
        $db->prepare("UPDATE items SET status = 'claimed' WHERE id = ? AND status = 'open'")->execute([(int)$claim['item_id']]);

        create_notification(
            (int)$claim['claimant_id'],
            'Ownership Claim Approved',
            'Campus Admin approved your claim for "' . $claim['item_title'] . '". View handover instructions in My Claims.',
            'user/my-claims.php',
            'success'
        );
        create_notification(
            (int)$claim['item_owner_id'],
            'Claim Verified by Admin',
            'An ownership claim on "' . $claim['item_title'] . '" was approved by Campus Administration.',
            'user/review-claims.php?item_id=' . (int)$claim['item_id'],
            'info'
        );
        set_flash('success', 'Claim #' . $claimId . ' approved.');
    } elseif ($action === 'reject') {
        $db->prepare(
            "UPDATE claims SET status = 'rejected', reviewer_id = ?, reviewer_notes = ?, reviewed_at = NOW() WHERE id = ?"
        )->execute([$adminId, $notes !== '' ? $notes : 'Insufficient ownership proof provided.', $claimId]);

        create_notification(
            (int)$claim['claimant_id'],
            'Claim Decision Update',
            'Your claim for "' . $claim['item_title'] . '" was rejected by Campus Administration.',
            'user/my-claims.php',
            'warning'
        );
        set_flash('info', 'Claim #' . $claimId . ' rejected.');
    } elseif ($action === 'returned') {
        $db->prepare(
            "UPDATE claims SET status = 'returned', reviewer_id = ?, reviewer_notes = COALESCE(NULLIF(?, ''), reviewer_notes), reviewed_at = COALESCE(reviewed_at, NOW()), returned_at = NOW() WHERE id = ?"
        )->execute([$adminId, $notes, $claimId]);
        $db->prepare("UPDATE items SET status = 'returned' WHERE id = ?")->execute([(int)$claim['item_id']]);

        create_notification(
            (int)$claim['claimant_id'],
            'Item Returned!',
            'Recovery complete! "' . $claim['item_title'] . '" has been marked as Successfully Returned.',
            'user/my-claims.php',
            'success'
        );
        set_flash('success', 'Claim #' . $claimId . ' and item marked as Successfully Returned.');
    } elseif ($action === 'delete') {
        delete_uploaded_file($claim['proof_image_path']);
        $db->prepare('DELETE FROM claims WHERE id = ?')->execute([$claimId]);
        set_flash('success', 'Claim deleted.');
    }

    redirect('admin/manage-claims.php');
}

$statusFilter = in_array($_GET['status'] ?? '', ['pending', 'approved', 'rejected', 'returned'], true) ? $_GET['status'] : '';
$q = trim((string)($_GET['q'] ?? ''));

$where = [];
$params = [];
if ($statusFilter !== '') {
    $where[] = 'cl.status = ?';
    $params[] = $statusFilter;
}
if ($q !== '') {
    $kw = '%' . $q . '%';
    $where[] = '(i.title LIKE ? OR claimant.full_name LIKE ? OR claimant.email LIKE ? OR cl.ownership_proof LIKE ?)';
    array_push($params, $kw, $kw, $kw, $kw);
}
$whereSql = $where !== [] ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmt = $db->prepare(
    "SELECT cl.*, i.title AS item_title, i.type AS item_type, i.image_path AS item_image,
            claimant.full_name AS claimant_name, claimant.email AS claimant_email, claimant.campus_id AS claimant_campus_id,
            owner.full_name AS owner_name, owner.email AS owner_email
     FROM claims cl
     INNER JOIN items i ON i.id = cl.item_id
     INNER JOIN users claimant ON claimant.id = cl.claimant_id
     INNER JOIN users owner ON owner.id = i.user_id
     {$whereSql}
     ORDER BY FIELD(cl.status, 'pending', 'approved', 'returned', 'rejected'), cl.created_at DESC"
);
$stmt->execute($params);
$claims = $stmt->fetchAll();

$pageTitle = 'Manage Claims';
$isDashboard = true;
$adminSidebarActive = 'claims';

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/admin-sidebar.php';
?>

<div class="dash-header">
    <div>
        <h1>Manage Ownership Claims (<?= count($claims) ?>)</h1>
        <p>Verify ownership proofs, approve valid claims, and finalize item returns.</p>
    </div>
</div>

<div class="panel-card">
    <div class="panel-head">
        <h2>All Claims</h2>
        <form method="get" action="<?= e(app_url('admin/manage-claims.php')) ?>" class="inline-filter-bar">
            <input type="text" name="q" class="form-control" value="<?= e($q) ?>" placeholder="Search item, claimant, proof...">
            <select name="status" class="form-select">
                <option value="">All Statuses</option>
                <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="approved" <?= $statusFilter === 'approved' ? 'selected' : '' ?>>Approved</option>
                <option value="returned" <?= $statusFilter === 'returned' ? 'selected' : '' ?>>Returned</option>
                <option value="rejected" <?= $statusFilter === 'rejected' ? 'selected' : '' ?>>Rejected</option>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
            <a href="<?= e(app_url('admin/manage-claims.php')) ?>" class="btn btn-outline btn-sm">Reset</a>
        </form>
    </div>
</div>

<?php if ($claims === []): ?>
    <div class="panel-card">
        <div class="panel-body">
            <div class="empty-state">
                <h3>No matching claims</h3>
                <p>Claims submitted by users will appear here for review.</p>
            </div>
        </div>
    </div>
<?php else: ?>
    <div style="display:flex;flex-direction:column;gap:16px;">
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
                                Claim #<?= (int)$cl['id'] ?> • Reporter: <?= e($cl['owner_name']) ?> • Submitted <?= e(time_ago($cl['created_at'])) ?>
                            </div>
                        </div>
                    </div>
                    <?= status_badge((string)$cl['status']) ?>
                </div>

                <div class="panel-body">
                    <div class="grid-2" style="gap:18px;">
                        <div>
                            <div class="spec-box" style="margin-bottom:10px;">
                                <small>Claimant</small>
                                <strong><?= e($cl['claimant_name']) ?></strong>
                                <div style="font-size:12.5px;color:var(--slate-600);">
                                    <?= e($cl['claimant_email']) ?><?= !empty($cl['claimant_campus_id']) ? ' • ID: ' . e($cl['claimant_campus_id']) : '' ?>
                                </div>
                            </div>
                            <div class="spec-box" style="margin-bottom:10px;">
                                <small>Claim Description</small>
                                <p style="font-size:13.5px;color:var(--slate-700);margin-top:4px;"><?= e($cl['claim_description']) ?></p>
                            </div>
                            <div class="spec-box">
                                <small>Ownership Proof</small>
                                <p style="font-size:13.5px;color:var(--navy-900);margin-top:4px;"><?= e($cl['ownership_proof']) ?></p>
                                <?php if (!empty($cl['additional_info'])): ?>
                                    <p style="font-size:12.5px;color:var(--slate-500);margin-top:6px;">Additional: <?= e($cl['additional_info']) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div>
                            <?php if (!empty($cl['proof_image_path'])): ?>
                                <div style="margin-bottom:12px;">
                                    <span class="form-label">Proof Image</span>
                                    <img src="<?= e(item_image_url($cl['proof_image_path'])) ?>" alt="Claim proof" style="max-height:170px;border-radius:8px;border:1px solid var(--border-light);">
                                </div>
                            <?php endif; ?>

                            <form method="post" action="<?= e(app_url('admin/manage-claims.php')) ?>" class="spec-box">
                                <?= csrf_field() ?>
                                <input type="hidden" name="claim_id" value="<?= (int)$cl['id'] ?>">
                                <div class="form-group" style="margin-bottom:10px;">
                                    <label class="form-label">Admin Verification Notes</label>
                                    <input type="text" name="reviewer_notes" class="form-control" value="<?= e((string)$cl['reviewer_notes']) ?>" placeholder="Add verification notes or pickup instructions...">
                                </div>
                                <div class="table-actions">
                                    <?php if ($cl['status'] === 'pending'): ?>
                                        <button type="submit" name="action" value="approve" class="btn btn-success btn-xs">Approve Claim</button>
                                        <button type="submit" name="action" value="reject" class="btn btn-danger btn-xs">Reject Claim</button>
                                    <?php endif; ?>
                                    <?php if (in_array($cl['status'], ['pending', 'approved'], true)): ?>
                                        <button type="submit" name="action" value="returned" class="btn btn-primary btn-xs">Approve &amp; Mark Returned</button>
                                    <?php endif; ?>
                                    <button type="submit" name="action" value="delete" class="btn btn-outline btn-xs" onclick="return confirm('Delete this claim record?');">Delete</button>
                                </div>
                            </form>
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
