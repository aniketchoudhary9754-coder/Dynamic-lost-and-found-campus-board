<?php
/**
 * Admin — Manage Registered Users
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';

$admin = require_admin();
$adminId = (int)$admin['id'];
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Security verification failed.');
        redirect('admin/users.php');
    }

    $action = (string)($_POST['action'] ?? '');
    $targetId = (int)($_POST['user_id'] ?? 0);

    if ($targetId <= 0) {
        set_flash('error', 'Invalid user selection.');
        redirect('admin/users.php');
    }

    if ($targetId === $adminId && in_array($action, ['suspend', 'delete', 'change_role'], true)) {
        set_flash('warning', 'You cannot suspend, demote, or delete your own active admin account.');
        redirect('admin/users.php');
    }

    if ($action === 'toggle_status') {
        $newStatus = $_POST['new_status'] === 'suspended' ? 'suspended' : 'active';
        $db->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$newStatus, $targetId]);
        set_flash('success', 'User status updated to ' . ucfirst($newStatus) . '.');
    } elseif ($action === 'change_role') {
        $newRole = in_array($_POST['role'] ?? '', ['student', 'faculty', 'admin'], true) ? $_POST['role'] : 'student';
        $db->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$newRole, $targetId]);
        set_flash('success', 'User role updated to ' . ucfirst($newRole) . '.');
    } elseif ($action === 'delete') {
        // Delete user's uploaded item images & avatar before cascade delete
        $imgStmt = $db->prepare('SELECT image_path FROM items WHERE user_id = ?');
        $imgStmt->execute([$targetId]);
        foreach ($imgStmt->fetchAll() as $row) {
            delete_uploaded_file($row['image_path']);
        }
        $uStmt = $db->prepare('SELECT avatar_path FROM users WHERE id = ?');
        $uStmt->execute([$targetId]);
        if ($uRow = $uStmt->fetch()) {
            delete_uploaded_file($uRow['avatar_path']);
        }
        $db->prepare('DELETE FROM users WHERE id = ?')->execute([$targetId]);
        set_flash('success', 'User account and associated records deleted.');
    }

    redirect('admin/users.php');
}

$q = trim((string)($_GET['q'] ?? ''));
$role = in_array($_GET['role'] ?? '', ['student', 'faculty', 'admin'], true) ? $_GET['role'] : '';
$status = in_array($_GET['status'] ?? '', ['active', 'suspended'], true) ? $_GET['status'] : '';

$where = [];
$params = [];
if ($q !== '') {
    $kw = '%' . $q . '%';
    $where[] = '(u.full_name LIKE ? OR u.email LIKE ? OR u.campus_id LIKE ? OR u.department LIKE ?)';
    array_push($params, $kw, $kw, $kw, $kw);
}
if ($role !== '') {
    $where[] = 'u.role = ?';
    $params[] = $role;
}
if ($status !== '') {
    $where[] = 'u.status = ?';
    $params[] = $status;
}

$whereSql = $where !== [] ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmt = $db->prepare(
    "SELECT u.*,
            (SELECT COUNT(*) FROM items i WHERE i.user_id = u.id) AS items_count,
            (SELECT COUNT(*) FROM claims c WHERE c.claimant_id = u.id) AS claims_count
     FROM users u
     {$whereSql}
     ORDER BY u.created_at DESC"
);
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle = 'Manage Users';
$isDashboard = true;
$adminSidebarActive = 'users';

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/admin-sidebar.php';
?>

<div class="dash-header">
    <div>
        <h1>Registered Users (<?= count($users) ?>)</h1>
        <p>Search campus members, manage roles, and activate or suspend accounts.</p>
    </div>
</div>

<div class="panel-card">
    <div class="panel-head">
        <h2>Directory</h2>
        <form method="get" action="<?= e(app_url('admin/users.php')) ?>" class="inline-filter-bar">
            <input type="text" name="q" class="form-control" value="<?= e($q) ?>" placeholder="Search name, email, ID...">
            <select name="role" class="form-select">
                <option value="">All Roles</option>
                <option value="student" <?= $role === 'student' ? 'selected' : '' ?>>Student</option>
                <option value="faculty" <?= $role === 'faculty' ? 'selected' : '' ?>>Faculty</option>
                <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Admin</option>
            </select>
            <select name="status" class="form-select">
                <option value="">All Statuses</option>
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="suspended" <?= $status === 'suspended' ? 'selected' : '' ?>>Suspended</option>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
            <a href="<?= e(app_url('admin/users.php')) ?>" class="btn btn-outline btn-sm">Reset</a>
        </form>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Member</th>
                    <th>Campus ID &amp; Dept</th>
                    <th>Activity</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($users === []): ?>
                    <tr><td colspan="7" style="text-align:center;color:var(--slate-500);padding:28px;">No matching users found.</td></tr>
                <?php else: ?>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td>
                                <div class="table-item-cell">
                                    <img src="<?= e(avatar_url($u['avatar_path'])) ?>" alt="" class="avatar-xs">
                                    <div>
                                        <strong><?= e($u['full_name']) ?></strong>
                                        <div style="font-size:12px;color:var(--slate-500);"><?= e($u['email']) ?></div>
                                        <?php if (!empty($u['phone'])): ?>
                                            <div style="font-size:12px;color:var(--slate-500);"><?= e($u['phone']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <strong><?= e($u['campus_id'] ?: '—') ?></strong>
                                <div style="font-size:12px;color:var(--slate-500);"><?= e($u['department'] ?: '—') ?></div>
                            </td>
                            <td>
                                <span><?= (int)$u['items_count'] ?> reports</span>
                                <div style="font-size:12px;color:var(--slate-500);"><?= (int)$u['claims_count'] ?> claims</div>
                            </td>
                            <td>
                                <?php if ((int)$u['id'] === $adminId): ?>
                                    <span class="badge badge-indigo">Admin (You)</span>
                                <?php else: ?>
                                    <form method="post" action="<?= e(app_url('admin/users.php')) ?>" style="display:flex;gap:6px;align-items:center;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="change_role">
                                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                        <select name="role" class="form-select" style="padding:5px 8px;font-size:12.5px;">
                                            <option value="student" <?= $u['role'] === 'student' ? 'selected' : '' ?>>Student</option>
                                            <option value="faculty" <?= $u['role'] === 'faculty' ? 'selected' : '' ?>>Faculty</option>
                                            <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                        </select>
                                        <button type="submit" class="btn btn-outline btn-xs">Set</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                            <td><?= status_badge((string)$u['status']) ?></td>
                            <td><?= e(format_date($u['created_at'])) ?></td>
                            <td>
                                <?php if ((int)$u['id'] !== $adminId): ?>
                                    <div class="table-actions">
                                        <form method="post" action="<?= e(app_url('admin/users.php')) ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                            <input type="hidden" name="new_status" value="<?= $u['status'] === 'active' ? 'suspended' : 'active' ?>">
                                            <button type="submit" class="btn btn-outline btn-xs">
                                                <?= $u['status'] === 'active' ? 'Suspend' : 'Activate' ?>
                                            </button>
                                        </form>
                                        <form method="post" action="<?= e(app_url('admin/users.php')) ?>" data-confirm="Delete user <?= e($u['full_name']) ?> and all of their posts?">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-xs">Delete</button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <span style="font-size:12px;color:var(--slate-400);">Protected</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
require_once dirname(__DIR__) . '/includes/dashboard-end.php';
require_once dirname(__DIR__) . '/includes/footer.php';
?>
