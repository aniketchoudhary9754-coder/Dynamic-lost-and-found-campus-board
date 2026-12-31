<?php
/**
 * Unified Search Results Page — Search Across Lost & Found Items
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Search Results';
$activeNav = '';

$filters = [
    'type'        => in_array($_GET['type'] ?? '', ['lost', 'found'], true) ? $_GET['type'] : '',
    'q'           => trim((string)($_GET['q'] ?? '')),
    'category_id' => (int)($_GET['category'] ?? 0),
    'location'    => trim((string)($_GET['location'] ?? '')),
    'status'      => in_array($_GET['status'] ?? '', ['open', 'claimed', 'returned'], true) ? $_GET['status'] : '',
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
            <h1>Search Campus Board</h1>
            <p>
                <?php if ($filters['q'] !== ''): ?>
                    Showing results for <strong>&ldquo;<?= e($filters['q']) ?>&rdquo;</strong> across Lost &amp; Found reports.
                <?php else: ?>
                    Filter across all lost and found listings by item name, category, campus building, status, and date.
                <?php endif; ?>
            </p>
        </div>
        <div class="hero-cta-row">
            <a href="<?= e(app_url('report-lost.php')) ?>" class="btn btn-navy btn-sm">Report Lost</a>
            <a href="<?= e(app_url('report-found.php')) ?>" class="btn btn-primary btn-sm">Report Found</a>
        </div>
    </div>
</section>

<section class="section" style="padding-top:34px;">
    <div class="container">
        <form method="get" action="<?= e(app_url('search.php')) ?>" class="filter-panel">
            <div class="filter-grid">
                <div>
                    <label for="q" class="form-label">Item Name / Description</label>
                    <input type="text" id="q" name="q" class="form-control" value="<?= e($filters['q']) ?>" placeholder="Search keyword...">
                </div>
                <div>
                    <label for="type" class="form-label">Listing Type</label>
                    <select id="type" name="type" class="form-select">
                        <option value="">Lost &amp; Found</option>
                        <option value="lost" <?= $filters['type'] === 'lost' ? 'selected' : '' ?>>Lost Only</option>
                        <option value="found" <?= $filters['type'] === 'found' ? 'selected' : '' ?>>Found Only</option>
                    </select>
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
                    <label for="sort" class="form-label">Sort By</label>
                    <select id="sort" name="sort" class="form-select">
                        <option value="latest" <?= $filters['sort'] === 'latest' ? 'selected' : '' ?>>Latest First</option>
                        <option value="oldest" <?= $filters['sort'] === 'oldest' ? 'selected' : '' ?>>Oldest First</option>
                    </select>
                </div>
                <div style="display:flex;gap:8px;">
                    <button type="submit" class="btn btn-primary"><?= icon('search') ?> Search</button>
                    <a href="<?= e(app_url('search.php')) ?>" class="btn btn-outline">Reset</a>
                </div>
            </div>

            <div class="filter-grid-extended">
                <div>
                    <label for="status" class="form-label">Recovery Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">Any Status</option>
                        <option value="open" <?= $filters['status'] === 'open' ? 'selected' : '' ?>>Open</option>
                        <option value="claimed" <?= $filters['status'] === 'claimed' ? 'selected' : '' ?>>Claim In Progress</option>
                        <option value="returned" <?= $filters['status'] === 'returned' ? 'selected' : '' ?>>Returned</option>
                    </select>
                </div>
                <div>
                    <label for="date_from" class="form-label">Incident Date From</label>
                    <input type="date" id="date_from" name="date_from" class="form-control" value="<?= e($filters['date_from']) ?>">
                </div>
                <div>
                    <label for="date_to" class="form-label">Incident Date To</label>
                    <input type="date" id="date_to" name="date_to" class="form-control" value="<?= e($filters['date_to']) ?>">
                </div>
            </div>
        </form>

        <div class="results-toolbar">
            <span>Found <strong><?= number_format($total) ?></strong> matching <?= $total === 1 ? 'listing' : 'listings' ?></span>
        </div>

        <?php if ($items === []): ?>
            <div class="empty-state">
                <span class="empty-state-icon"><?= icon('search') ?></span>
                <h3>No matching items found</h3>
                <p>No campus listings matched your search criteria. Try broadening your keywords or post a lost/found report.</p>
                <div class="hero-cta-row" style="justify-content:center;">
                    <a href="<?= e(app_url('search.php')) ?>" class="btn btn-outline">Reset Search</a>
                    <a href="<?= e(app_url('report-lost.php')) ?>" class="btn btn-primary">Report Lost Item</a>
                </div>
            </div>
        <?php else: ?>
            <div class="items-grid">
                <?php foreach ($items as $item): ?>
                    <?php include __DIR__ . '/includes/item-card.php'; ?>
                <?php endforeach; ?>
            </div>
            <?= render_pagination($total, $perPage, $page, 'search.php') ?>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
