<?php
/**
 * Admin Dashboard — Campus Statistics, Recent Reports & User Registrations
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';

$admin = require_admin();
$db = getDB();

$kpis = [
    'users'          => (int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'lost_items'     => (int)$db->query("SELECT COUNT(*) FROM items WHERE type = 'lost'")->fetchColumn(),
    'found_items'    => (int)$db->query("SELECT COUNT(*) FROM items WHERE type = 'found'")->fetchColumn(),
    'pending_items'  => (int)$db->query("SELECT COUNT(*) FROM items WHERE approval_status = 'pending'")->fetchColumn(),
    'pending_claims' => (int)$db->query("SELECT COUNT(*) FROM claims WHERE status = 'pending'")->fetchColumn(),
    'returned_items' => (int)$db->query("SELECT COUNT(*) FROM items WHERE status = 'returned'")->fetchColumn(),
    'open_flags'     => (int)$db->query("SELECT COUNT(*) FROM post_reports WHERE status = 'open'")->fetchColumn(),
    'new_messages'   => (int)$db->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'new'")->fetchColumn(),
];

$recentReports = $db->query(
    'SELECT i.*, c.name AS category_name, u.full_name AS reporter_name
     FROM items i
     INNER JOIN categories c ON c.id = i.category_id
     INNER JOIN users u ON u.id = i.user_id
     ORDER BY i.created_at DESC
     LIMIT 8'
)->fetchAll();

$recentUsers = $db->query(
    'SELECT id, full_name, email, role, campus_id, department, status, created_at
     FROM users
     ORDER BY created_at DESC
     LIMIT 6'
)->fetchAll();

$pageTitle = 'Admin Dashboard';
$activeNav = 'admin';
$isDashboard = true;
$adminSidebarActive = 'dashboard';

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/admin-sidebar.php';
?>

<div class="dash-header">
    <div>
        <h1>Administration Overview</h1>
        <p>Monitor live campus lost &amp; found operations, review pending approvals, and verify claims.</p>
    </div>
    <div class="dash-actions">
        <a href="<?= e(app_url('admin/manage-items.php?approval=pending')) ?>" class="btn btn-navy btn-sm">
            Review Approvals (<?= $kpis['pending_items'] ?>)
        </a>
        <a href="<?= e(app_url('admin/manage-claims.php?status=pending')) ?>" class="btn btn-primary btn-sm">
            Verify Claims (<?= $kpis['pending_claims'] ?>)
        </a>
    </div>
</div>

<div class="kpi-grid">
    <div class="kpi-card">
        <div>
            <span class="kpi-label">Registered Users</span>
            <strong class="kpi-value"><?= number_format($kpis['users']) ?></strong>
            <span class="kpi-sub">Students, faculty &amp; staff</span>
        </div>
        <span class="kpi-icon stat-icon-navy"><?= icon('users') ?></span>
    </div>
    <div class="kpi-card">
        <div>
            <span class="kpi-label">Total Lost Items</span>
            <strong class="kpi-value"><?= number_format($kpis['lost_items']) ?></strong>
            <span class="kpi-sub">All lost reports</span>
        </div>
        <span class="kpi-icon stat-icon-red"><?= icon('alert') ?></span>
    </div>
    <div class="kpi-card">
        <div>
            <span class="kpi-label">Total Found Items</span>
            <strong class="kpi-value"><?= number_format($kpis['found_items']) ?></strong>
            <span class="kpi-sub">All found logs</span>
        </div>
        <span class="kpi-icon stat-icon-green"><?= icon('sparkles') ?></span>
    </div>
    <div class="kpi-card">
        <div>
            <span class="kpi-label">Successfully Returned</span>
            <strong class="kpi-value"><?= number_format($kpis['returned_items']) ?></strong>
            <span class="kpi-sub">Verified handovers</span>
        </div>
        <span class="kpi-icon stat-icon-indigo"><?= icon('check-circle') ?></span>
    </div>
</div>

<div class="kpi-grid">
    <div class="kpi-card">
        <div>
            <span class="kpi-label">Pending Approvals</span>
            <strong class="kpi-value"><?= number_format($kpis['pending_items']) ?></strong>
            <span class="kpi-sub"><a href="<?= e(app_url('admin/manage-items.php?approval=pending')) ?>" style="color:var(--indigo-600);font-weight:600;">Open queue &rarr;</a></span>
        </div>
        <span class="kpi-icon stat-icon-indigo"><?= icon('clock') ?></span>
    </div>
    <div class="kpi-card">
        <div>
            <span class="kpi-label">Pending Claims</span>
            <strong class="kpi-value"><?= number_format($kpis['pending_claims']) ?></strong>
            <span class="kpi-sub"><a href="<?= e(app_url('admin/manage-claims.php?status=pending')) ?>" style="color:var(--indigo-600);font-weight:600;">Verify claims &rarr;</a></span>
        </div>
        <span class="kpi-icon stat-icon-indigo"><?= icon('shield') ?></span>
    </div>
    <div class="kpi-card">
        <div>
            <span class="kpi-label">Reported / Flagged Posts</span>
            <strong class="kpi-value"><?= number_format($kpis['open_flags']) ?></strong>
            <span class="kpi-sub"><a href="<?= e(app_url('admin/reported-posts.php')) ?>" style="color:var(--indigo-600);font-weight:600;">Inspect flags &rarr;</a></span>
        </div>
        <span class="kpi-icon stat-icon-red"><?= icon('flag') ?></span>
    </div>
    <div class="kpi-card">
        <div>
            <span class="kpi-label">New Support Messages</span>
            <strong class="kpi-value"><?= number_format($kpis['new_messages']) ?></strong>
            <span class="kpi-sub"><a href="<?= e(app_url('admin/messages.php')) ?>" style="color:var(--indigo-600);font-weight:600;">Read inbox &rarr;</a></span>
        </div>
        <span class="kpi-icon stat-icon-navy"><?= icon('mail') ?></span>
    </div>
</div>

<div class="panel-card">
    <div class="panel-head">
        <h2>Recent Lost &amp; Found Reports</h2>
        <a href="<?= e(app_url('admin/manage-items.php')) ?>" class="btn btn-outline btn-xs">Manage All Items</a>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Reporter</th>
                    <th>Location</th>
                    <th>Approval</th>
                    <th>Status</th>
                    <th>Posted</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentReports as $rep): ?>
                    <tr>
                        <td>
                            <div class="table-item-cell">
                                <img src="<?= e(item_image_url($rep['image_path'])) ?>" alt="" class="table-thumb">
                                <div>
                                    <a href="<?= e(app_url('item-details.php?id=' . (int)$rep['id'])) ?>" style="font-weight:700;display:block;">
                                        <?= e($rep['title']) ?>
                                    </a>
                                    <span style="font-size:12px;color:var(--slate-500);"><?= e($rep['category_name']) ?></span>
                                </div>
                            </div>
                        </td>
                        <td><?= e($rep['reporter_name']) ?></td>
                        <td><?= e($rep['location']) ?></td>
                        <td><?= approval_badge((string)$rep['approval_status']) ?></td>
                        <td><?= status_badge((string)$rep['status'], (string)$rep['type']) ?></td>
                        <td><?= e(time_ago($rep['created_at'])) ?></td>
                        <td>
                            <a href="<?= e(app_url('admin/manage-items.php?q=' . urlencode($rep['title']))) ?>" class="btn btn-outline btn-xs">Moderate</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="panel-card">
    <div class="panel-head">
        <h2>Recent User Registrations</h2>
        <a href="<?= e(app_url('admin/users.php')) ?>" class="btn btn-outline btn-xs">Manage All Users</a>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Campus ID / Dept</th>
                    <th>Status</th>
                    <th>Joined</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentUsers as $u): ?>
                    <tr>
                        <td><strong><?= e($u['full_name']) ?></strong></td>
                        <td><?= e($u['email']) ?></td>
                        <td><span class="badge badge-indigo"><?= e(ucfirst($u['role'])) ?></span></td>
                        <td>
                            <?= e($u['campus_id'] ?: '—') ?>
                            <?= !empty($u['department']) ? '<div style="font-size:12px;color:var(--slate-500);">' . e($u['department']) . '</div>' : '' ?>
                        </td>
                        <td><?= status_badge((string)$u['status']) ?></td>
                        <td><?= e(time_ago($u['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
require_once dirname(__DIR__) . '/includes/dashboard-end.php';
require_once dirname(__DIR__) . '/includes/footer.php';
?>
