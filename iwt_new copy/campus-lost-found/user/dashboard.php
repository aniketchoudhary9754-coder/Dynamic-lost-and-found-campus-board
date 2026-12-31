<?php
/**
 * User Dashboard — Overview, KPIs, Recent Activity, and Quick Actions
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';

$user = require_login(true);
$uid = (int)$user['id'];
$db = getDB();

// Fetch live user stats
$statsStmt = $db->prepare(
    "SELECT
        COUNT(*) AS total_reports,
        COALESCE(SUM(type = 'lost'), 0) AS lost_reports,
        COALESCE(SUM(type = 'found'), 0) AS found_reports,
        COALESCE(SUM(status = 'returned'), 0) AS returned_reports
     FROM items
     WHERE user_id = ?"
);
$statsStmt->execute([$uid]);
$itemStats = $statsStmt->fetch() ?: ['total_reports' => 0, 'lost_reports' => 0, 'found_reports' => 0, 'returned_reports' => 0];

$claimsStmt = $db->prepare(
    "SELECT
        COALESCE(SUM(status IN ('pending', 'approved')), 0) AS active_claims,
        COALESCE(SUM(status = 'returned'), 0) AS recovered_claims
     FROM claims
     WHERE claimant_id = ?"
);
$claimsStmt->execute([$uid]);
$claimStats = $claimsStmt->fetch() ?: ['active_claims' => 0, 'recovered_claims' => 0];

$incomingClaimsStmt = $db->prepare(
    "SELECT COUNT(*) FROM claims c
     INNER JOIN items i ON i.id = c.item_id
     WHERE i.user_id = ? AND c.status = 'pending'"
);
$incomingClaimsStmt->execute([$uid]);
$incomingPending = (int)$incomingClaimsStmt->fetchColumn();

$successfulRecoveries = (int)$itemStats['returned_reports'] + (int)$claimStats['recovered_claims'];

// Recent notifications / activity
$notifStmt = $db->prepare(
    'SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 6'
);
$notifStmt->execute([$uid]);
$recentActivity = $notifStmt->fetchAll();

// Recent reports
$recentReportsStmt = $db->prepare(
    "SELECT i.*, c.name AS category_name,
            (SELECT COUNT(*) FROM claims cl WHERE cl.item_id = i.id AND cl.status = 'pending') AS pending_claims
     FROM items i
     INNER JOIN categories c ON c.id = i.category_id
     WHERE i.user_id = ?
     ORDER BY i.created_at DESC
     LIMIT 5"
);
$recentReportsStmt->execute([$uid]);
$recentReports = $recentReportsStmt->fetchAll();

// Recent submitted claims
$recentClaimsStmt = $db->prepare(
    "SELECT cl.*, i.title AS item_title, i.type AS item_type, i.image_path AS item_image
     FROM claims cl
     INNER JOIN items i ON i.id = cl.item_id
     WHERE cl.claimant_id = ?
     ORDER BY cl.created_at DESC
     LIMIT 5"
);
$recentClaimsStmt->execute([$uid]);
$recentClaims = $recentClaimsStmt->fetchAll();

$pageTitle = 'User Dashboard';
$activeNav = 'dashboard';
$isDashboard = true;
$userSidebarActive = 'dashboard';

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/dashboard-sidebar.php';
?>

<div class="dash-header">
    <div>
        <h1>Welcome back, <?= e($user['full_name']) ?></h1>
        <p>
            <?= e(ucfirst($user['role'])) ?> Portal
            <?= !empty($user['department']) ? ' • ' . e($user['department']) : '' ?>
            <?= !empty($user['campus_id']) ? ' • ID: ' . e($user['campus_id']) : '' ?>
        </p>
    </div>
    <div class="dash-actions">
        <a href="<?= e(app_url('report-lost.php')) ?>" class="btn btn-navy btn-sm"><?= icon('plus') ?> Report Lost Item</a>
        <a href="<?= e(app_url('report-found.php')) ?>" class="btn btn-primary btn-sm"><?= icon('sparkles') ?> Report Found Item</a>
        <a href="<?= e(app_url('search.php')) ?>" class="btn btn-outline btn-sm"><?= icon('search') ?> Browse Board</a>
    </div>
</div>

<?php if ($incomingPending > 0): ?>
    <div class="alert alert-info" style="margin-bottom:20px;">
        <span class="alert-icon"><?= icon('shield') ?></span>
        <div class="alert-body">
            You have <strong><?= $incomingPending ?></strong> pending ownership <?= $incomingPending === 1 ? 'claim' : 'claims' ?> waiting for review on your reported items.
            <a href="<?= e(app_url('user/review-claims.php')) ?>" style="font-weight:700;text-decoration:underline;margin-left:6px;">Review Now &rarr;</a>
        </div>
    </div>
<?php endif; ?>

<div class="kpi-grid kpi-grid-5">
    <div class="kpi-card">
        <div>
            <span class="kpi-label">Total Reports</span>
            <strong class="kpi-value"><?= (int)$itemStats['total_reports'] ?></strong>
            <span class="kpi-sub">All submissions</span>
        </div>
        <span class="kpi-icon stat-icon-navy"><?= icon('layers') ?></span>
    </div>
    <div class="kpi-card">
        <div>
            <span class="kpi-label">Lost Reported</span>
            <strong class="kpi-value"><?= (int)$itemStats['lost_reports'] ?></strong>
            <span class="kpi-sub">Missing items</span>
        </div>
        <span class="kpi-icon stat-icon-red"><?= icon('alert') ?></span>
    </div>
    <div class="kpi-card">
        <div>
            <span class="kpi-label">Found Reported</span>
            <strong class="kpi-value"><?= (int)$itemStats['found_reports'] ?></strong>
            <span class="kpi-sub">Items logged</span>
        </div>
        <span class="kpi-icon stat-icon-green"><?= icon('sparkles') ?></span>
    </div>
    <div class="kpi-card">
        <div>
            <span class="kpi-label">Active Claims</span>
            <strong class="kpi-value"><?= (int)$claimStats['active_claims'] ?></strong>
            <span class="kpi-sub"><?= $incomingPending ?> incoming to review</span>
        </div>
        <span class="kpi-icon stat-icon-indigo"><?= icon('clock') ?></span>
    </div>
    <div class="kpi-card">
        <div>
            <span class="kpi-label">Successful Recoveries</span>
            <strong class="kpi-value"><?= $successfulRecoveries ?></strong>
            <span class="kpi-sub">Items reunited</span>
        </div>
        <span class="kpi-icon stat-icon-green"><?= icon('check-circle') ?></span>
    </div>
</div>

<div class="grid-2">
    <div class="panel-card">
        <div class="panel-head">
            <h2>Recent Reports</h2>
            <a href="<?= e(app_url('user/my-reports.php')) ?>" class="btn btn-outline btn-xs">View All</a>
        </div>
        <?php if ($recentReports === []): ?>
            <div class="panel-body">
                <p style="color:var(--slate-600);font-size:14px;">You haven't posted any lost or found reports yet.</p>
                <div style="margin-top:12px;display:flex;gap:8px;">
                    <a href="<?= e(app_url('report-lost.php')) ?>" class="btn btn-navy btn-xs">Report Lost</a>
                    <a href="<?= e(app_url('report-found.php')) ?>" class="btn btn-primary btn-xs">Report Found</a>
                </div>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentReports as $rep): ?>
                            <tr>
                                <td>
                                    <div class="table-item-cell">
                                        <img src="<?= e(item_image_url($rep['image_path'])) ?>" alt="" class="table-thumb">
                                        <div>
                                            <a href="<?= e(app_url('item-details.php?id=' . (int)$rep['id'])) ?>" style="font-weight:600;display:block;">
                                                <?= e($rep['title']) ?>
                                            </a>
                                            <span style="font-size:12px;color:var(--slate-500);"><?= e($rep['category_name']) ?> • <?= e(format_date($rep['incident_date'])) ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div style="display:flex;flex-direction:column;gap:4px;align-items:flex-start;">
                                        <?= status_badge((string)$rep['status'], (string)$rep['type']) ?>
                                        <?php if ($rep['approval_status'] !== 'approved'): ?>
                                            <?= approval_badge((string)$rep['approval_status']) ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a href="<?= e(app_url('user/edit-item.php?id=' . (int)$rep['id'])) ?>" class="btn btn-outline btn-xs">Edit</a>
                                        <?php if ((int)$rep['pending_claims'] > 0): ?>
                                            <a href="<?= e(app_url('user/review-claims.php?item_id=' . (int)$rep['id'])) ?>" class="btn btn-primary btn-xs">Claims (<?= (int)$rep['pending_claims'] ?>)</a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="panel-card">
        <div class="panel-head">
            <h2>Recent Activity &amp; Alerts</h2>
            <a href="<?= e(app_url('user/messages.php')) ?>" class="btn btn-outline btn-xs">Open Inbox</a>
        </div>
        <?php if ($recentActivity === []): ?>
            <div class="panel-body">
                <p style="color:var(--slate-600);font-size:14px;">No notifications or updates yet. Activity on your reports and claims will appear here.</p>
            </div>
        <?php else: ?>
            <div class="activity-list">
                <?php foreach ($recentActivity as $act): ?>
                    <div class="activity-item <?= (int)$act['is_read'] === 0 ? 'unread' : '' ?>">
                        <span class="activity-dot"><?= icon($act['type'] === 'claim' ? 'shield' : ($act['type'] === 'success' ? 'check-circle' : 'bell')) ?></span>
                        <div class="activity-body">
                            <strong><?= e($act['title']) ?></strong>
                            <p><?= e($act['message']) ?></p>
                            <?php if (!empty($act['link'])): ?>
                                <a href="<?= e(app_url((string)$act['link'])) ?>" style="font-size:12.5px;color:var(--indigo-600);font-weight:600;display:inline-block;margin-top:4px;">View &rarr;</a>
                            <?php endif; ?>
                        </div>
                        <span class="activity-time"><?= e(time_ago($act['created_at'])) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="panel-card">
    <div class="panel-head">
        <h2>My Recent Submitted Claims</h2>
        <a href="<?= e(app_url('user/my-claims.php')) ?>" class="btn btn-outline btn-xs">Manage Claims</a>
    </div>
    <?php if ($recentClaims === []): ?>
        <div class="panel-body">
            <p style="color:var(--slate-600);font-size:14px;">You have not submitted any ownership claims yet. Spot a lost item on the <a href="<?= e(app_url('found-items.php')) ?>" style="color:var(--indigo-600);font-weight:600;">Found Items Board</a> to submit a claim.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Submitted</th>
                        <th>Claim Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentClaims as $cl): ?>
                        <tr>
                            <td>
                                <div class="table-item-cell">
                                    <img src="<?= e(item_image_url($cl['item_image'])) ?>" alt="" class="table-thumb">
                                    <strong><?= e($cl['item_title']) ?></strong>
                                </div>
                            </td>
                            <td><?= e(time_ago($cl['created_at'])) ?></td>
                            <td><?= status_badge((string)$cl['status']) ?></td>
                            <td>
                                <a href="<?= e(app_url('user/my-claims.php')) ?>" class="btn btn-outline btn-xs">Details</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php
require_once dirname(__DIR__) . '/includes/dashboard-end.php';
require_once dirname(__DIR__) . '/includes/footer.php';
?>
