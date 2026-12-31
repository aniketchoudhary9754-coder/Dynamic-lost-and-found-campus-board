<?php
/**
 * Home Page — Dynamic Lost & Found Campus Board
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Home';
$activeNav = 'home';

$db = getDB();

// Live database statistics (never hardcoded)
$stats = [
    'lost'     => (int)$db->query("SELECT COUNT(*) FROM items WHERE type = 'lost' AND approval_status = 'approved'")->fetchColumn(),
    'found'    => (int)$db->query("SELECT COUNT(*) FROM items WHERE type = 'found' AND approval_status = 'approved'")->fetchColumn(),
    'returned' => (int)$db->query("SELECT COUNT(*) FROM items WHERE status = 'returned' AND approval_status = 'approved'")->fetchColumn(),
    'users'    => (int)$db->query("SELECT COUNT(*) FROM users WHERE status = 'active'")->fetchColumn(),
];

$categories = get_categories(true);

// Category counts for quick browse pills
$catCountsRows = $db->query(
    "SELECT category_id, COUNT(*) AS cnt
     FROM items
     WHERE approval_status = 'approved' AND status <> 'closed'
     GROUP BY category_id"
)->fetchAll();
$catCounts = [];
foreach ($catCountsRows as $row) {
    $catCounts[(int)$row['category_id']] = (int)$row['cnt'];
}

$recentLost = query_items(['type' => 'lost', 'sort' => 'latest'], true, 4, 0)['items'];
$recentFound = query_items(['type' => 'found', 'sort' => 'latest'], true, 4, 0)['items'];
$heroFeed = query_items(['sort' => 'latest'], true, 4, 0)['items'];

$testimonials = $db->query(
    'SELECT author_name, author_role, quote FROM testimonials WHERE is_active = 1 ORDER BY id ASC LIMIT 3'
)->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<section class="hero-section">
    <div class="container hero-grid">
        <div>
            <span class="hero-eyebrow">
                <?= icon('shield') ?>
                <?= e(get_setting('campus_name', 'Campus Community')) ?> Recovery Network
            </span>

            <h1 class="hero-title">Lost Something? <span>Let's Find It Together.</span></h1>

            <p class="hero-subtitle">
                A centralized, privacy-safe digital board where students and faculty can report lost belongings, log found items, verify ownership claims, and reunite items with their rightful owners.
            </p>

            <div class="hero-search-card">
                <form action="<?= e(app_url('search.php')) ?>" method="get" class="hero-search-form" role="search">
                    <div class="search-input-wrap">
                        <?= icon('search') ?>
                        <input type="text" name="q" placeholder="Search by item name, brand, or location..." aria-label="Search item name">
                    </div>

                    <select name="category" aria-label="Filter by category">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int)$cat['id'] ?>"><?= e($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <button type="submit" class="btn btn-primary">Search Board</button>
                </form>
            </div>

            <div class="hero-cta-row">
                <a href="<?= e(app_url('report-lost.php')) ?>" class="btn btn-navy btn-lg">
                    <?= icon('plus') ?> Report Lost Item
                </a>
                <a href="<?= e(app_url('report-found.php')) ?>" class="btn btn-outline btn-lg">
                    <?= icon('sparkles') ?> Report Found Item
                </a>
                <a href="<?= e(app_url('search.php')) ?>" class="btn btn-ghost btn-lg">
                    Browse All Listings <?= icon('arrow-right') ?>
                </a>
            </div>
        </div>

        <aside class="hero-panel" aria-label="Live Campus Board Feed">
            <div class="hero-panel-header">
                <strong>Latest Campus Activity</strong>
                <span class="live-pill"><span class="live-dot"></span> Live MySQL Feed</span>
            </div>

            <?php if ($heroFeed === []): ?>
                <p style="color:var(--slate-500);font-size:14px;">No items posted yet. Be the first to report an item.</p>
            <?php else: ?>
                <div class="hero-feed-list">
                    <?php foreach ($heroFeed as $feedItem): ?>
                        <a href="<?= e(app_url('item-details.php?id=' . (int)$feedItem['id'])) ?>" class="hero-feed-item">
                            <img src="<?= e(item_image_url($feedItem['image_path'])) ?>" alt="" class="hero-feed-thumb">
                            <div class="hero-feed-info">
                                <strong><?= e($feedItem['title']) ?></strong>
                                <span><?= e($feedItem['location']) ?> • <?= e(time_ago($feedItem['created_at'])) ?></span>
                            </div>
                            <?= status_badge((string)$feedItem['status'], (string)$feedItem['type']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </aside>
    </div>
</section>

<section class="stats-section" aria-label="Campus Board Statistics">
    <div class="container stats-grid">
        <div class="stat-tile">
            <span class="stat-icon stat-icon-red"><?= icon('alert') ?></span>
            <div>
                <strong><?= number_format($stats['lost']) ?></strong>
                <span>Total Lost Items</span>
            </div>
        </div>
        <div class="stat-tile">
            <span class="stat-icon stat-icon-green"><?= icon('sparkles') ?></span>
            <div>
                <strong><?= number_format($stats['found']) ?></strong>
                <span>Total Found Items</span>
            </div>
        </div>
        <div class="stat-tile">
            <span class="stat-icon stat-icon-indigo"><?= icon('check-circle') ?></span>
            <div>
                <strong><?= number_format($stats['returned']) ?></strong>
                <span>Successfully Returned Items</span>
            </div>
        </div>
        <div class="stat-tile">
            <span class="stat-icon stat-icon-navy"><?= icon('users') ?></span>
            <div>
                <strong><?= number_format($stats['users']) ?></strong>
                <span>Registered Users</span>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>Recently Lost Items</h2>
                <p>Help fellow students and faculty members recover missing belongings spotted around campus.</p>
            </div>
            <a href="<?= e(app_url('lost-items.php')) ?>" class="btn btn-outline">
                View All Lost Items <?= icon('arrow-right') ?>
            </a>
        </div>

        <?php if ($recentLost === []): ?>
            <div class="empty-state">
                <h3>No active lost item reports</h3>
                <p>Everything reported lost on campus has either been resolved or none are logged yet.</p>
                <a href="<?= e(app_url('report-lost.php')) ?>" class="btn btn-primary">Report a Lost Item</a>
            </div>
        <?php else: ?>
            <div class="items-grid">
                <?php foreach ($recentLost as $item): ?>
                    <?php include __DIR__ . '/includes/item-card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section section-subtle">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>Recently Found Items</h2>
                <p>Recognize something that belongs to you? Open the listing and submit an ownership claim.</p>
            </div>
            <a href="<?= e(app_url('found-items.php')) ?>" class="btn btn-outline">
                View All Found Items <?= icon('arrow-right') ?>
            </a>
        </div>

        <?php if ($recentFound === []): ?>
            <div class="empty-state">
                <h3>No found items currently listed</h3>
                <p>Found something on campus? Post it here so the owner can claim it safely.</p>
                <a href="<?= e(app_url('report-found.php')) ?>" class="btn btn-primary">Report a Found Item</a>
            </div>
        <?php else: ?>
            <div class="items-grid">
                <?php foreach ($recentFound as $item): ?>
                    <?php include __DIR__ . '/includes/item-card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head-centered">
            <h2>Browse by Campus Category</h2>
            <p>Jump straight to the category that matches your lost or found item.</p>
        </div>

        <div class="grid-4" style="gap:14px;">
            <?php foreach ($categories as $cat): ?>
                <?php $cnt = $catCounts[(int)$cat['id']] ?? 0; ?>
                <a href="<?= e(app_url('search.php?category=' . (int)$cat['id'])) ?>" class="stat-tile" style="justify-content:space-between;">
                    <div style="display:flex;align-items:center;gap:12px;">
                        <span class="stat-icon stat-icon-indigo"><?= icon((string)$cat['icon']) ?></span>
                        <div>
                            <strong style="font-size:15px;"><?= e($cat['name']) ?></strong>
                            <span><?= $cnt ?> <?= $cnt === 1 ? 'listing' : 'listings' ?></span>
                        </div>
                    </div>
                    <?= icon('arrow-right') ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-subtle">
    <div class="container">
        <div class="section-head-centered">
            <h2>How It Works</h2>
            <p>A clear, verified 4-step workflow that protects personal privacy while accelerating recovery.</p>
        </div>

        <div class="grid-4">
            <div class="step-card">
                <span class="step-num">1</span>
                <h3>Post a Lost or Found Report</h3>
                <p>Sign in with your campus account and submit item details, campus location, date, and a photograph in under a minute.</p>
            </div>
            <div class="step-card">
                <span class="step-num">2</span>
                <h3>Smart Search &amp; Filtering</h3>
                <p>Filter listings by category, building, lost or found status, and incident date to quickly spot matching items.</p>
            </div>
            <div class="step-card">
                <span class="step-num">3</span>
                <h3>Submit Ownership Claim</h3>
                <p>Found your belonging? Submit a private claim with identifying details and ownership proof—phone numbers remain hidden publicly.</p>
            </div>
            <div class="step-card">
                <span class="step-num">4</span>
                <h3>Verify &amp; Mark Returned</h3>
                <p>The item reporter or Campus Security Admin verifies the claim, coordinates handover, and marks the item as Returned.</p>
            </div>
        </div>
    </div>
</section>

<?php if ($testimonials !== []): ?>
<section class="section">
    <div class="container">
        <div class="section-head-centered">
            <h2>Trusted Across Campus</h2>
            <p>Stories from students and faculty who reunited with lost essentials through <?= e(get_setting('site_name', 'CampusTrace')) ?>.</p>
        </div>

        <div class="grid-3">
            <?php foreach ($testimonials as $t): ?>
                <blockquote class="testimonial-card" style="margin:0;">
                    <p class="testimonial-quote">&ldquo;<?= e($t['quote']) ?>&rdquo;</p>
                    <footer class="testimonial-author">
                        <strong><?= e($t['author_name']) ?></strong>
                        <span><?= e($t['author_role']) ?></span>
                    </footer>
                </blockquote>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
