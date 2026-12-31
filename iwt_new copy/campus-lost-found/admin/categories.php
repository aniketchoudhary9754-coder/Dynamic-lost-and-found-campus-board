<?php
/**
 * Admin — Manage Item Categories
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';

$admin = require_admin();
$db = getDB();

$availableIcons = ['smartphone', 'laptop', 'wallet', 'id-card', 'book', 'key', 'bag', 'watch', 'headphones', 'package', 'tag'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Security verification failed.');
        redirect('admin/categories.php');
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'add') {
        $name = trim((string)($_POST['name'] ?? ''));
        $iconName = in_array($_POST['icon'] ?? '', $availableIcons, true) ? $_POST['icon'] : 'tag';
        $desc = trim((string)($_POST['description'] ?? ''));
        $sortOrder = (int)($_POST['sort_order'] ?? 0);

        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            set_flash('error', 'Category name must be between 2 and 100 characters.');
            redirect('admin/categories.php');
        }

        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name) ?? '', '-'));
        if ($slug === '') {
            $slug = 'cat-' . time();
        }

        $dup = $db->prepare('SELECT id FROM categories WHERE name = ? OR slug = ? LIMIT 1');
        $dup->execute([$name, $slug]);
        if ($dup->fetch()) {
            set_flash('error', 'A category with that name already exists.');
            redirect('admin/categories.php');
        }

        $db->prepare(
            'INSERT INTO categories (name, slug, icon, description, is_active, sort_order) VALUES (?, ?, ?, ?, 1, ?)'
        )->execute([$name, $slug, $iconName, $desc !== '' ? $desc : null, $sortOrder]);

        set_flash('success', 'Category "' . $name . '" created.');
    } elseif ($action === 'update') {
        $id = (int)($_POST['category_id'] ?? 0);
        $name = trim((string)($_POST['name'] ?? ''));
        $iconName = in_array($_POST['icon'] ?? '', $availableIcons, true) ? $_POST['icon'] : 'tag';
        $desc = trim((string)($_POST['description'] ?? ''));
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        $isActive = !empty($_POST['is_active']) ? 1 : 0;

        if ($id <= 0 || mb_strlen($name) < 2) {
            set_flash('error', 'Invalid category input.');
            redirect('admin/categories.php');
        }

        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name) ?? '', '-'));
        $db->prepare(
            'UPDATE categories SET name = ?, slug = ?, icon = ?, description = ?, is_active = ?, sort_order = ? WHERE id = ?'
        )->execute([$name, $slug, $iconName, $desc !== '' ? $desc : null, $isActive, $sortOrder, $id]);

        set_flash('success', 'Category updated.');
    } elseif ($action === 'delete') {
        $id = (int)($_POST['category_id'] ?? 0);
        $cntStmt = $db->prepare('SELECT COUNT(*) FROM items WHERE category_id = ?');
        $cntStmt->execute([$id]);
        if ((int)$cntStmt->fetchColumn() > 0) {
            set_flash('warning', 'Cannot delete a category that currently has items assigned. Deactivate it instead.');
        } else {
            $db->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
            set_flash('success', 'Category deleted.');
        }
    }

    redirect('admin/categories.php');
}

$categories = $db->query(
    'SELECT c.*, (SELECT COUNT(*) FROM items i WHERE i.category_id = c.id) AS items_count
     FROM categories c
     ORDER BY c.sort_order ASC, c.name ASC'
)->fetchAll();

$pageTitle = 'Manage Categories';
$isDashboard = true;
$adminSidebarActive = 'categories';

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/admin-sidebar.php';
?>

<div class="dash-header">
    <div>
        <h1>Manage Item Categories</h1>
        <p>Add, reorder, activate, or update item categories displayed in campus filters and report forms.</p>
    </div>
</div>

<div class="grid-2" style="grid-template-columns: 0.9fr 1.4fr; align-items:start;">
    <div class="panel-card">
        <div class="panel-head">
            <h2>Add New Category</h2>
        </div>
        <div class="panel-body">
            <form method="post" action="<?= e(app_url('admin/categories.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">

                <div class="form-group">
                    <label for="catName" class="form-label">Category Name <span class="req">*</span></label>
                    <input type="text" id="catName" name="name" class="form-control" required placeholder="e.g., Lab Equipment">
                </div>

                <div class="form-row-2">
                    <div class="form-group">
                        <label for="catIcon" class="form-label">Icon</label>
                        <select id="catIcon" name="icon" class="form-select">
                            <?php foreach ($availableIcons as $ic): ?>
                                <option value="<?= e($ic) ?>"><?= e(ucfirst($ic)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="catOrder" class="form-label">Sort Order</label>
                        <input type="number" id="catOrder" name="sort_order" class="form-control" value="<?= count($categories) + 1 ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="catDesc" class="form-label">Description</label>
                    <input type="text" id="catDesc" name="description" class="form-control" placeholder="Short description of items in this category">
                </div>

                <button type="submit" class="btn btn-primary btn-block"><?= icon('plus') ?> Add Category</button>
            </form>
        </div>
    </div>

    <div class="panel-card">
        <div class="panel-head">
            <h2>Existing Categories (<?= count($categories) ?>)</h2>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Items</th>
                        <th>Edit Details</th>
                        <th>Delete</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td>
                                <div style="display:flex;align-items:center;gap:10px;">
                                    <span class="stat-icon stat-icon-indigo" style="width:36px;height:36px;"><?= icon((string)$cat['icon']) ?></span>
                                    <div>
                                        <strong><?= e($cat['name']) ?></strong>
                                        <div style="font-size:12px;color:var(--slate-500);">
                                            <?= (int)$cat['is_active'] === 1 ? 'Active' : 'Inactive' ?> • Order #<?= (int)$cat['sort_order'] ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge badge-slate"><?= (int)$cat['items_count'] ?></span></td>
                            <td>
                                <form method="post" action="<?= e(app_url('admin/categories.php')) ?>" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="category_id" value="<?= (int)$cat['id'] ?>">
                                    <input type="text" name="name" class="form-control" value="<?= e($cat['name']) ?>" style="width:140px;padding:5px 8px;font-size:12.5px;" required>
                                    <select name="icon" class="form-select" style="width:105px;padding:5px 6px;font-size:12px;">
                                        <?php foreach ($availableIcons as $ic): ?>
                                            <option value="<?= e($ic) ?>" <?= $cat['icon'] === $ic ? 'selected' : '' ?>><?= e($ic) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="number" name="sort_order" value="<?= (int)$cat['sort_order'] ?>" class="form-control" style="width:58px;padding:5px 6px;font-size:12.5px;" title="Sort order">
                                    <label style="font-size:12px;display:inline-flex;align-items:center;gap:4px;">
                                        <input type="checkbox" name="is_active" value="1" <?= (int)$cat['is_active'] === 1 ? 'checked' : '' ?>> Active
                                    </label>
                                    <input type="hidden" name="description" value="<?= e((string)$cat['description']) ?>">
                                    <button type="submit" class="btn btn-outline btn-xs">Save</button>
                                </form>
                            </td>
                            <td>
                                <form method="post" action="<?= e(app_url('admin/categories.php')) ?>" data-confirm="Delete category <?= e($cat['name']) ?>?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="category_id" value="<?= (int)$cat['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-xs" <?= (int)$cat['items_count'] > 0 ? 'disabled title="Category has items"' : '' ?>>Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
require_once dirname(__DIR__) . '/includes/dashboard-end.php';
require_once dirname(__DIR__) . '/includes/footer.php';
?>
