<?php
/**
 * Item Details Page — Full Specification, Claim Action, Private Message & Flag Listing
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$itemId = (int)($_GET['id'] ?? $_POST['item_id'] ?? 0);
if ($itemId <= 0) {
    set_flash('error', 'Invalid item identifier.');
    redirect('index.php');
}

$db = getDB();
$stmt = $db->prepare(
    'SELECT i.*, c.name AS category_name, c.icon AS category_icon,
            u.full_name AS reporter_name, u.role AS reporter_role, u.department AS reporter_department,
            u.avatar_path AS reporter_avatar
     FROM items i
     INNER JOIN categories c ON c.id = i.category_id
     INNER JOIN users u ON u.id = i.user_id
     WHERE i.id = ?
     LIMIT 1'
);
$stmt->execute([$itemId]);
$item = $stmt->fetch();

$currentUser = current_user();
$isOwner = $currentUser && (int)$currentUser['id'] === (int)($item['user_id'] ?? 0);
$isAdmin = $currentUser && $currentUser['role'] === 'admin';

if (!$item || ($item['approval_status'] !== 'approved' && !$isOwner && !$isAdmin)) {
    http_response_code(404);
    $pageTitle = 'Item Not Found';
    require_once __DIR__ . '/includes/header.php';
    echo '<section class="section"><div class="container"><div class="empty-state">'
        . '<h3>Listing Not Available</h3>'
        . '<p>This item may have been removed or is currently awaiting administrator review.</p>'
        . '<a href="' . e(app_url('index.php')) . '" class="btn btn-primary">Back to Home</a>'
        . '</div></div></section>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// Handle POST actions (Send Private Message or Flag/Report Listing)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loggedUser = require_login(true);
    if (!verify_csrf()) {
        set_flash('error', 'Security verification failed. Please try again.');
        redirect('item-details.php?id=' . $itemId);
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'send_message') {
        if ($isOwner) {
            set_flash('warning', 'You cannot send a message to your own listing.');
            redirect('item-details.php?id=' . $itemId);
        }

        $msgText = trim((string)($_POST['message'] ?? ''));
        if (mb_strlen($msgText) < 5 || mb_strlen($msgText) > 1500) {
            set_flash('error', 'Please write a message between 5 and 1500 characters.');
            redirect('item-details.php?id=' . $itemId);
        }

        $ins = $db->prepare(
            'INSERT INTO item_messages (item_id, sender_id, receiver_id, message) VALUES (?, ?, ?, ?)'
        );
        $ins->execute([$itemId, (int)$loggedUser['id'], (int)$item['user_id'], $msgText]);

        create_notification(
            (int)$item['user_id'],
            'New Private Message on Your Item',
            $loggedUser['full_name'] . ' sent you a message about "' . $item['title'] . '".',
            'user/messages.php',
            'info'
        );

        set_flash('success', 'Your private message has been sent safely without sharing personal contact info.');
        redirect('item-details.php?id=' . $itemId);
    }

    if ($action === 'flag_post') {
        $reason = trim((string)($_POST['reason'] ?? ''));
        $details = trim((string)($_POST['details'] ?? ''));
        $allowedReasons = ['Duplicate Listing', 'Spam or Misleading', 'Inappropriate Content', 'Wrong Category / Info', 'Already Resolved'];
        if (!in_array($reason, $allowedReasons, true)) {
            set_flash('error', 'Please select a valid report reason.');
            redirect('item-details.php?id=' . $itemId);
        }

        // Prevent duplicate open flag by same user
        $dupCheck = $db->prepare("SELECT id FROM post_reports WHERE item_id = ? AND reporter_id = ? AND status = 'open' LIMIT 1");
        $dupCheck->execute([$itemId, (int)$loggedUser['id']]);
        if ($dupCheck->fetch()) {
            set_flash('info', 'You have already flagged this listing for administrator review.');
            redirect('item-details.php?id=' . $itemId);
        }

        $flagStmt = $db->prepare(
            'INSERT INTO post_reports (item_id, reporter_id, reason, details) VALUES (?, ?, ?, ?)'
        );
        $flagStmt->execute([$itemId, (int)$loggedUser['id'], $reason, $details !== '' ? $details : null]);

        $admins = $db->query("SELECT id FROM users WHERE role = 'admin' AND status = 'active'")->fetchAll();
        foreach ($admins as $adm) {
            create_notification(
                (int)$adm['id'],
                'Listing Flagged for Review',
                '"' . $item['title'] . '" was flagged (' . $reason . ').',
                'admin/reported-posts.php',
                'warning'
            );
        }

        set_flash('success', 'Thank you. This listing has been reported to the Campus Administrators for review.');
        redirect('item-details.php?id=' . $itemId);
    }
}

// Increment unique view counter per session
if (!isset($_SESSION['viewed_items']) || !is_array($_SESSION['viewed_items'])) {
    $_SESSION['viewed_items'] = [];
}
if (!in_array($itemId, $_SESSION['viewed_items'], true)) {
    $db->prepare('UPDATE items SET views_count = views_count + 1 WHERE id = ?')->execute([$itemId]);
    $_SESSION['viewed_items'][] = $itemId;
    $item['views_count'] = (int)$item['views_count'] + 1;
}

// Existing claim by current user (if any)
$userClaim = null;
if ($currentUser) {
    $cStmt = $db->prepare('SELECT * FROM claims WHERE item_id = ? AND claimant_id = ? ORDER BY id DESC LIMIT 1');
    $cStmt->execute([$itemId, (int)$currentUser['id']]);
    $userClaim = $cStmt->fetch() ?: null;
}

// Pending claims count if owner
$ownerClaimsCount = 0;
if ($isOwner || $isAdmin) {
    $ocStmt = $db->prepare("SELECT COUNT(*) FROM claims WHERE item_id = ? AND status = 'pending'");
    $ocStmt->execute([$itemId]);
    $ownerClaimsCount = (int)$ocStmt->fetchColumn();
}

// Similar approved items in same category
$simStmt = $db->prepare(
    "SELECT i.*, c.name AS category_name, c.slug AS category_slug, c.icon AS category_icon,
            u.full_name AS reporter_name, u.role AS reporter_role, u.department AS reporter_department
     FROM items i
     INNER JOIN categories c ON c.id = i.category_id
     INNER JOIN users u ON u.id = i.user_id
     WHERE i.category_id = ? AND i.id <> ? AND i.approval_status = 'approved' AND i.status <> 'closed'
     ORDER BY i.created_at DESC
     LIMIT 4"
);
$simStmt->execute([(int)$item['category_id'], $itemId]);
$similarItems = $simStmt->fetchAll();

$pageTitle = $item['title'];
$activeNav = $item['type'] === 'lost' ? 'lost' : 'found';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner" style="padding:24px 0;">
    <div class="container page-banner-inner">
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;font-size:13.5px;color:var(--slate-600);">
            <a href="<?= e(app_url('index.php')) ?>">Home</a>
            <span>/</span>
            <a href="<?= e(app_url($item['type'] === 'lost' ? 'lost-items.php' : 'found-items.php')) ?>">
                <?= $item['type'] === 'lost' ? 'Lost Items' : 'Found Items' ?>
            </a>
            <span>/</span>
            <span style="color:var(--navy-900);font-weight:600;"><?= e($item['title']) ?></span>
        </div>
        <div style="display:flex;align-items:center;gap:8px;">
            <?= status_badge((string)$item['status'], (string)$item['type']) ?>
            <?php if ($item['approval_status'] !== 'approved'): ?>
                <?= approval_badge((string)$item['approval_status']) ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="section" style="padding-top:34px;">
    <div class="container">
        <div class="detail-grid">
            <div>
                <div class="detail-photo-box">
                    <img
                        src="<?= e(item_image_url($item['image_path'])) ?>"
                        alt="<?= e($item['title']) ?>"
                        data-lightbox-src="<?= e(item_image_url($item['image_path'])) ?>"
                        title="Click to enlarge photo"
                    >
                </div>

                <div class="surface-card" style="margin-top:22px;">
                    <h2 style="font-size:18px;margin-bottom:10px;">Item Description &amp; Identifying Notes</h2>
                    <p style="color:var(--slate-700);white-space:pre-line;"><?= e($item['description']) ?></p>

                    <?php if (!empty($item['reward_or_note'])): ?>
                        <div class="spec-box" style="margin-top:16px;">
                            <small>Additional Note from Reporter</small>
                            <strong><?= e($item['reward_or_note']) ?></strong>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div style="display:flex;flex-direction:column;gap:20px;">
                <div class="surface-card">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:10px;">
                        <span class="badge badge-indigo">
                            <?= icon((string)$item['category_icon']) ?> <?= e($item['category_name']) ?>
                        </span>
                        <span style="font-size:12.5px;color:var(--slate-500);">
                            <?= number_format((int)$item['views_count']) ?> views • Posted <?= e(time_ago($item['created_at'])) ?>
                        </span>
                    </div>

                    <h1 style="font-size:24px;font-weight:800;margin-bottom:10px;"><?= e($item['title']) ?></h1>

                    <div class="detail-specs">
                        <div class="spec-box">
                            <small>Campus Location</small>
                            <strong><?= e($item['location']) ?></strong>
                        </div>
                        <div class="spec-box">
                            <small><?= $item['type'] === 'lost' ? 'Date Lost' : 'Date Found' ?></small>
                            <strong><?= e(format_date($item['incident_date'])) ?></strong>
                        </div>
                        <div class="spec-box">
                            <small>Date Posted</small>
                            <strong><?= e(format_date($item['created_at'])) ?></strong>
                        </div>
                        <div class="spec-box">
                            <small>Color / Brand</small>
                            <strong><?= e($item['brand_color'] ?: 'Not specified') ?></strong>
                        </div>
                    </div>

                    <div class="spec-box" style="display:flex;align-items:center;gap:12px;margin-bottom:14px;">
                        <img src="<?= e(avatar_url($item['reporter_avatar'])) ?>" alt="" class="avatar-md">
                        <div>
                            <small>Reported By</small>
                            <strong><?= e($item['reporter_name']) ?></strong>
                            <div style="font-size:12.5px;color:var(--slate-600);">
                                <?= e(ucfirst($item['reporter_role'])) ?><?= !empty($item['reporter_department']) ? ' • ' . e($item['reporter_department']) : '' ?>
                            </div>
                        </div>
                    </div>

                    <div class="privacy-note">
                        <?= icon('lock') ?>
                        <div>
                            <strong>Privacy Protected:</strong> Personal phone numbers and email addresses are hidden publicly.
                            <?php if ($item['contact_preference'] === 'campus_desk'): ?>
                                Handover coordinated via <strong><?= e(get_setting('security_desk_location', 'Campus Security Desk')) ?></strong>.
                            <?php else: ?>
                                Use the verified Claim or Private Message form below to connect securely.
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($isOwner): ?>
                        <div style="display:flex;flex-direction:column;gap:10px;">
                            <div class="alert alert-info" style="margin-bottom:4px;">
                                <span class="alert-icon"><?= icon('info') ?></span>
                                <div class="alert-body">This is your reported item. You can edit details, review claims, or mark it returned.</div>
                            </div>
                            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                                <a href="<?= e(app_url('user/edit-item.php?id=' . $itemId)) ?>" class="btn btn-outline">
                                    <?= icon('edit') ?> Edit Listing
                                </a>
                                <a href="<?= e(app_url('user/review-claims.php?item_id=' . $itemId)) ?>" class="btn btn-primary">
                                    <?= icon('shield') ?> Review Claims (<?= $ownerClaimsCount ?>)
                                </a>
                            </div>
                        </div>
                    <?php elseif ($currentUser === null): ?>
                        <div style="display:flex;flex-direction:column;gap:10px;">
                            <a href="<?= e(app_url('login.php?next=' . urlencode($_SERVER['REQUEST_URI']))) ?>" class="btn btn-primary btn-lg btn-block">
                                <?= icon('lock') ?> Sign In to Claim or Contact Reporter
                            </a>
                            <a href="<?= e(app_url('register.php')) ?>" class="btn btn-outline btn-block">
                                Create Free Campus Account
                            </a>
                        </div>
                    <?php else: ?>
                        <?php if ($item['status'] === 'returned' || $item['status'] === 'closed'): ?>
                            <div class="alert alert-success">
                                <span class="alert-icon"><?= icon('check-circle') ?></span>
                                <div class="alert-body">
                                    This item has already been marked as <strong><?= e(ucfirst($item['status'])) ?></strong>.
                                </div>
                            </div>
                        <?php elseif ($userClaim && in_array($userClaim['status'], ['pending', 'approved', 'returned'], true)): ?>
                            <div class="alert alert-info">
                                <span class="alert-icon"><?= icon('check-circle') ?></span>
                                <div class="alert-body">
                                    You already have a <strong><?= e(ucfirst($userClaim['status'])) ?></strong> claim on this item.
                                    <a href="<?= e(app_url('user/my-claims.php')) ?>" style="text-decoration:underline;font-weight:600;">View in My Claims &rarr;</a>
                                </div>
                            </div>
                        <?php else: ?>
                            <a href="<?= e(app_url('claim-item.php?item_id=' . $itemId)) ?>" class="btn btn-primary btn-lg btn-block">
                                <?= icon('check-circle') ?>
                                <?= $item['type'] === 'found' ? 'Claim This Item' : 'I Found This / Submit Recovery Claim' ?>
                            </a>
                        <?php endif; ?>

                        <div style="margin-top:12px;display:flex;justify-content:flex-end;">
                            <button type="button" class="btn btn-ghost btn-xs" data-modal-open="flagPostModal" style="color:var(--slate-500);">
                                <?= icon('flag') ?> Report / Flag Post
                            </button>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($currentUser !== null && !$isOwner): ?>
                    <div class="surface-card">
                        <h3 style="font-size:16.5px;margin-bottom:6px;">Send a Private Message</h3>
                        <p style="font-size:13px;color:var(--slate-600);margin-bottom:14px;">
                            Have a quick tip or question for <?= e($item['reporter_name']) ?>? Send a message without exposing contact details.
                        </p>
                        <form method="post" action="<?= e(app_url('item-details.php?id=' . $itemId)) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="send_message">
                            <input type="hidden" name="item_id" value="<?= $itemId ?>">
                            <div class="form-group" style="margin-bottom:12px;">
                                <textarea name="message" class="form-textarea" style="min-height:86px;" required placeholder="Write a polite message or tip about this item..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-navy btn-sm">
                                <?= icon('message') ?> Send Secure Message
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($similarItems !== []): ?>
            <div style="margin-top:54px;">
                <div class="section-head">
                    <div>
                        <h2>Similar Items in <?= e($item['category_name']) ?></h2>
                        <p>Related campus reports you may want to inspect.</p>
                    </div>
                </div>
                <div class="items-grid">
                    <?php foreach ($similarItems as $simItem): ?>
                        <?php $item = $simItem; include __DIR__ . '/includes/item-card.php'; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Image Lightbox Modal -->
<div class="modal-backdrop" id="imageLightboxModal" role="dialog" aria-modal="true" aria-label="Enlarged item photo">
    <div class="modal-dialog" style="max-width:780px;padding:16px;">
        <div class="modal-head">
            <strong>Item Photograph</strong>
            <button type="button" class="modal-close" data-modal-close aria-label="Close">&times;</button>
        </div>
        <img id="lightboxTargetImg" src="" alt="" class="lightbox-img">
    </div>
</div>

<!-- Flag / Report Listing Modal -->
<?php if ($currentUser !== null && !$isOwner): ?>
<div class="modal-backdrop" id="flagPostModal" role="dialog" aria-modal="true" aria-labelledby="flagModalTitle">
    <div class="modal-dialog">
        <div class="modal-head">
            <h3 id="flagModalTitle" style="font-size:18px;">Flag Listing for Moderation</h3>
            <button type="button" class="modal-close" data-modal-close aria-label="Close">&times;</button>
        </div>
        <form method="post" action="<?= e(app_url('item-details.php?id=' . $itemId)) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="flag_post">
            <input type="hidden" name="item_id" value="<?= $itemId ?>">
            <div class="form-group">
                <label for="flagReason" class="form-label">Reason <span class="req">*</span></label>
                <select id="flagReason" name="reason" class="form-select" required>
                    <option value="">Select reason...</option>
                    <option value="Duplicate Listing">Duplicate Listing</option>
                    <option value="Spam or Misleading">Spam or Misleading</option>
                    <option value="Inappropriate Content">Inappropriate Content</option>
                    <option value="Wrong Category / Info">Wrong Category / Info</option>
                    <option value="Already Resolved">Already Resolved</option>
                </select>
            </div>
            <div class="form-group">
                <label for="flagDetails" class="form-label">Details (Optional)</label>
                <textarea id="flagDetails" name="details" class="form-textarea" style="min-height:86px;" placeholder="Share context for campus administrators..."></textarea>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:10px;">
                <button type="button" class="btn btn-outline" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-danger">Submit Report</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
