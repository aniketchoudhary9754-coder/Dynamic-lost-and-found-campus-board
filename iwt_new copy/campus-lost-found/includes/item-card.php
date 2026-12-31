<?php
/**
 * Reusable Item Card Component
 * Expects: $item (associative array joined with categories & users)
 */
if (!isset($item) || !is_array($item)) {
    return;
}
$detailHref = app_url('item-details.php?id=' . (int)$item['id']);
?>
<article class="item-card">
    <a href="<?= e($detailHref) ?>" class="item-card-media">
        <img
            src="<?= e(item_image_url($item['image_path'] ?? null)) ?>"
            alt="<?= e($item['title']) ?>"
            loading="lazy"
        >
        <div class="item-card-badges">
            <?= status_badge((string)$item['status'], (string)$item['type']) ?>
        </div>
        <span class="item-card-category">
            <?= icon((string)($item['category_icon'] ?? 'tag')) ?>
            <?= e($item['category_name'] ?? 'Item') ?>
        </span>
    </a>

    <div class="item-card-body">
        <div class="item-card-meta-top">
            <span class="meta-time"><?= e(time_ago($item['created_at'] ?? null)) ?></span>
            <?php if (!empty($item['brand_color'])): ?>
                <span class="meta-tag"><?= e($item['brand_color']) ?></span>
            <?php endif; ?>
        </div>

        <h3 class="item-card-title">
            <a href="<?= e($detailHref) ?>"><?= e($item['title']) ?></a>
        </h3>

        <p class="item-card-desc">
            <?= e(mb_strimwidth((string)$item['description'], 0, 108, '…')) ?>
        </p>

        <div class="item-card-details">
            <div class="detail-row">
                <?= icon('map-pin') ?>
                <span><?= e($item['location']) ?></span>
            </div>
            <div class="detail-row">
                <?= icon('calendar') ?>
                <span><?= $item['type'] === 'lost' ? 'Lost' : 'Found' ?> on <?= e(format_date($item['incident_date'])) ?></span>
            </div>
        </div>

        <div class="item-card-footer">
            <div class="reporter-mini">
                <span class="reporter-dot"><?= e(strtoupper(mb_substr((string)$item['reporter_name'], 0, 1))) ?></span>
                <span><?= e($item['reporter_name']) ?></span>
            </div>
            <a href="<?= e($detailHref) ?>" class="btn btn-outline btn-xs">
                View Details <?= icon('arrow-right') ?>
            </a>
        </div>
    </div>
</article>
