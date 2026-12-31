<?php
/**
 * Lost Items Directory — Dynamic Search & Filter
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Lost Items';
$activeNav = 'lost';

$filters = [
    'type'        => 'lost',
    'q'           => trim((string)($_GET['q'] ?? '')),
    'category_id' => (int)($_GET['category'] ?? 0),
    'location'    => trim((string)($_GET['location'] ?? '')),
    'status'      => trim((string)($_GET['status'] ?? '')),
    'date_from'   => trim((string)($_GET['date_from'] ?? '')),
    'date_to'     => trim((string)($_GET['date_to'] ?? '')),
    'sort'        => ($_GET['sort'] ?? 'latest') === 'oldest' ? 'oldest' : 'latest',
];

if ($filters['date_from'] !== '' && !is_valid_date($filters['date_from'])) {
    $filters['date_from'] = '';
}
if ($filters['date_to'] !== '' && !is_valid_date($filters['date_to'])) {
    $filters['date_to'] = '';
}

$perPage = 12;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

$result = query_items($filters, true, $perPage, $offset);
$items = $result['items'];
$total = $result['total'];

$categories = get_categories(true);
$locations = get_campus_locations();

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container page-banner-inner">
        <div>
            <h1>Lost Items Board</h1>
            <p>Browse belongings reported missing across campus. Found any of these items? Open the listing to message the owner or submit a recovery note.</p>
        </div>
        <a href="<?= e(app_url('report-lost.php')) ?>" class="btn btn-navy">
            <?= icon('plus') ?> Report Lost Item
        </a>
    </div>
</section>

<section class="section" style="padding-top:34px;">
    <div class="container">
        <form method="get" action="<?= e(app_url('lost-items.php')) ?>" class="filter-panel">
            <div class="filter-grid">
                <div>
                    <label for="q" class="form-label">Item Name or Keyword</label>
                    <input type="text" id="q" name="q" class="form-control" value="<?= e($filters['q']) ?>" placeholder="e.g., iPhone, wallet, textbook...">
                </div>
                <div>
                    <label for="category" class="form-label">Category</label>
                    <select id="category" name="category" class="form-select">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int)$cat['id'] ?>" <?= $filters['category_id'] === (int)$cat['id'] ? 'selected' : '' ?>>
                                <?= e($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="location" class="form-label">Campus Location</label>
                    <select id="location" name="location" class="form-select">
                        <option value="">All Locations</option>
                        <?php foreach ($locations as $loc): ?>
                            <option value="<?= e($loc) ?>" <?= $filters['location'] === $loc ? 'selected' : '' ?>>
                                <?= e($loc) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="status" class="form-label">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">All Statuses</option>
                        <option value="open" <?= $filters['status'] === 'open' ? 'selected' : '' ?>>Still Lost</option>
                        <option value="claimed" <?= $filters['status'] === 'claimed' ? 'selected' : '' ?>>Claim In Progress</option>
                        <option value="returned" <?= $filters['status'] === 'returned' ? 'selected' : '' ?>>Returned</option>
                    </select>
                </div>
                <div>
                    <label for="sort" class="form-label">Sort Order</label>
                    <select id="sort" name="sort" class="form-select">
                        <option value="latest" <?= $filters['sort'] === 'latest' ? 'selected' : '' ?>>Latest First</option>
                        <option value="oldest" <?= $filters['sort'] === 'oldest' ? 'selected' : '' ?>>Oldest First</option>
                    </select>
                </div>
                <div style="display:flex;gap:8px;">
                    <button type="submit" class="btn btn-primary"><?= icon('search') ?> Filter</button>
                    <a href="<?= e(app_url('lost-items.php')) ?>" class="btn btn-outline">Reset</a>
                </div>
            </div>

            <div class="filter-grid-extended">
                <div>
                    <label for="date_from" class="form-label">Lost From Date</label>
                    <input type="date" id="date_from" name="date_from" class="form-control" value="<?= e($filters['date_from']) ?>">
                </div>
                <div>
                    <label for="date_to" class="form-label">Lost To Date</label>
                    <input type="date" id="date_to" name="date_to" class="form-control" value="<?= e($filters['date_to']) ?>">
                </div>
            </div>
        </form>

        <div class="results-toolbar">
            <span>Showing <strong><?= count($items) ?></strong> of <strong><?= number_format($total) ?></strong> lost item <?= $total === 1 ? 'report' : 'reports' ?></span>
            <a href="<?= e(app_url('found-items.php')) ?>" style="color:var(--indigo-600);font-weight:600;">Switch to Found Items &rarr;</a>
        </div>

        <?php if ($items === []): ?>
            <div class="empty-state">
                <span class="empty-state-icon"><?= icon('search') ?></span>
                <h3>No matching lost items found</h3>
                <p>Try clearing some filters, checking Found Items, or posting a new lost item alert.</p>
                <div class="hero-cta-row" style="justify-content:center;">
                    <a href="<?= e(app_url('lost-items.php')) ?>" class="btn btn-outline">Clear Filters</a>
                    <a href="<?= e(app_url('report-lost.php')) ?>" class="btn btn-primary">Report Lost Item</a>
                </div>
            </div>
        <?php else: ?>
            <div class="items-grid">
                <?php foreach ($items as $item): ?>
                    <?php include __DIR__ . '/includes/item-card.php'; ?>
                <?php endforeach; ?>
            </div>
            <?= render_pagination($total, $perPage, $page, 'lost-items.php') ?>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
