<?php
/**
 * My Claims — Track Submitted Ownership Claims & Handover Details
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';

$user = require_login(true);
$uid = (int)$user['id'];
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Security verification failed.');
        redirect('user/my-claims.php');
    }

    $action = (string)($_POST['action'] ?? '');
    $claimId = (int)($_POST['claim_id'] ?? 0);

    if ($action === 'withdraw') {
        $stmt = $db->prepare("SELECT * FROM claims WHERE id = ? AND claimant_id = ? AND status = 'pending' LIMIT 1");
        $stmt->execute([$claimId, $uid]);
        $claim = $stmt->fetch();

        if ($claim) {
            delete_uploaded_file($claim['proof_image_path']);
            $db->prepare('DELETE FROM claims WHERE id = ?')->execute([$claimId]);
            set_flash('info', 'Your pending claim has been withdrawn.');
        } else {
            set_flash('error', 'Only pending claims can be withdrawn.');
        }
        redirect('user/my-claims.php');
    }
}

$sql = "SELECT cl.*, i.title AS item_title, i.type AS item_type, i.location AS item_location,
               i.image_path AS item_image, i.contact_preference, i.status AS item_status,
               owner.full_name AS owner_name, owner.email AS owner_email, owner.phone AS owner_phone,
               rev.full_name AS reviewer_name
        FROM claims cl
        INNER JOIN items i ON i.id = cl.item_id
        INNER JOIN users owner ON owner.id = i.user_id
        LEFT JOIN users rev ON rev.id = cl.reviewer_id
        WHERE cl.claimant_id = ?
        ORDER BY cl.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute([$uid]);
$claims = $stmt->fetchAll();

$pageTitle = 'My Claims';
$isDashboard = true;
$userSidebarActive = 'claims';

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/dashboard-sidebar.php';
?>

<div class="dash-header">
    <div>
        <h1>My Submitted Claims</h1>
        <p>Track verification progress for items you claimed. Contact details unlock automatically once approved.</p>
    </div>
    <div class="dash-actions">
        <a href="<?= e(app_url('found-items.php')) ?>" class="btn btn-primary btn-sm"><?= icon('search') ?> Browse Found Items</a>
    </div>
</div>

<?php if ($claims === []): ?>
    <div class="panel-card">
        <div class="panel-body">
            <div class="empty-state">
                <span class="empty-state-icon"><?= icon('check-circle') ?></span>
                <h3>No claims submitted yet</h3>
                <p>When you locate an item that belongs to you on the Found Items board, submit an ownership claim to recover it.</p>
                <a href="<?= e(app_url('found-items.php')) ?>" class="btn btn-primary">Explore Found Items</a>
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
                                <?= e($cl['item_location']) ?> • Claimed <?= e(time_ago($cl['created_at'])) ?>
                            </div>
                        </div>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;">
                        <?= status_badge((string)$cl['status']) ?>
                    </div>
                </div>

                <div class="panel-body">
                    <div class="grid-2" style="gap:18px;">
                        <div>
                            <div class="spec-box" style="margin-bottom:12px;">
                                <small>Your Claim Statement</small>
                                <p style="font-size:13.5px;color:var(--slate-700);margin-top:4px;"><?= e($cl['claim_description']) ?></p>
                            </div>
                            <div class="spec-box">
                                <small>Your Ownership Proof</small>
                                <p style="font-size:13.5px;color:var(--navy-900);margin-top:4px;"><?= e($cl['ownership_proof']) ?></p>
                            </div>
                        </div>

                        <div>
                            <?php if (!empty($cl['reviewer_notes'])): ?>
                                <div class="spec-box" style="margin-bottom:12px;">
                                    <small>Reviewer Notes<?= !empty($cl['reviewer_name']) ? ' (' . e($cl['reviewer_name']) . ')' : '' ?></small>
                                    <p style="font-size:13.5px;color:var(--navy-900);margin-top:4px;"><?= e($cl['reviewer_notes']) ?></p>
                                </div>
                            <?php endif; ?>

                            <?php if (in_array($cl['status'], ['approved', 'returned'], true)): ?>
                                <div class="alert alert-success">
                                    <span class="alert-icon"><?= icon('check-circle') ?></span>
                                    <div class="alert-body">
                                        <strong>Verified Handover Information</strong><br>
                                        <?php if ($cl['contact_preference'] === 'campus_desk'): ?>
                                            Collect from: <strong><?= e(get_setting('security_desk_location', 'Student Center Room 104')) ?></strong><br>
                                            Hours: <?= e(get_setting('security_desk_hours', 'Mon–Sat, 8:00 AM – 8:00 PM')) ?><br>
                                        <?php endif; ?>
                                        Reporter: <?= e($cl['owner_name']) ?><br>
                                        Email: <?= e($cl['owner_email']) ?><br>
                                        Phone: <?= e($cl['owner_phone'] ?: 'Not provided') ?>
                                    </div>
                                </div>
                            <?php elseif ($cl['status'] === 'pending'): ?>
                                <div class="alert alert-info" style="margin-bottom:12px;">
                                    <span class="alert-icon"><?= icon('clock') ?></span>
                                    <div class="alert-body">Awaiting review by <?= e($cl['owner_name']) ?> or Campus Administration. Contact details remain private until approved.</div>
                                </div>
                                <form method="post" action="<?= e(app_url('user/my-claims.php')) ?>" data-confirm="Withdraw this pending claim?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="withdraw">
                                    <input type="hidden" name="claim_id" value="<?= (int)$cl['id'] ?>">
                                    <button type="submit" class="btn btn-outline btn-sm">Withdraw Claim</button>
                                </form>
                            <?php else: ?>
                                <div class="alert alert-warning">
                                    <span class="alert-icon"><?= icon('alert') ?></span>
                                    <div class="alert-body">This claim was not approved. If you have stronger proof, you may inspect the item details or contact the campus desk.</div>
                                </div>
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
