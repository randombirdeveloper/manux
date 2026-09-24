<?php

declare(strict_types=1);

\App\View\Theme\StyleLoader::getInstance()->enqueueShop();

$items = $items ?? [];
?>
<div class="site-container py-6">
    <div class="page-header mb-6">
        <h1 class="page-title"><?= sanitize(__('gamification.shop.title')) ?></h1>
    </div>

    <?php if (empty($items)): ?>
        <div class="card p-12 text-center">
            <i class="fa-solid fa-store-slash text-3xl mb-3 text-muted"></i>
            <p class="text-sm m-0"><?= sanitize(__('gamification.shop.no_results')) ?></p>
        </div>
    <?php else: ?>
        <div class="shop-grid">
            <?php foreach ($items as $item): ?>
                <?php
                $itemId = (int)($item['id'] ?? 0);
                $rawName = (string)($item['name'] ?? '');
                $displayName = str_starts_with($rawName, 'seed.') || str_starts_with($rawName, 'gamification.') || str_starts_with($rawName, 'plugins.')
                    ? __($rawName)
                    : $rawName;
                $itemType = (string)($item['type'] ?? 'item');
                $typeKey = 'plugins.reputation_store.' . $itemType;
                $typeLabel = __($typeKey);
                if ($typeLabel === $typeKey) {
                    $typeLabel = ucfirst(str_replace('_', ' ', $itemType));
                }
                $itemCost = (int)($item['cost'] ?? 0);
                $purchaseEndpoint = route('shop.purchase', ['id' => (string)$itemId]);
                ?>
                <div class="shop-card" id="shop-item-<?= $itemId ?>">
                    <div class="shop-card__icon">
                        <i class="fa-solid fa-gem"></i>
                    </div>
                    <span class="badge badge--primary"><?= sanitize($typeLabel) ?></span>
                    <h3 class="shop-card__title"><?= sanitize($displayName) ?></h3>
                    <div class="shop-card__price">
                        <i class="fa-solid fa-coins"></i>
                        <span><?= $itemCost ?></span>
                        <span class="shop-card__currency"><?= sanitize(__('gamification.shop.cost')) ?></span>
                    </div>
                    <div class="shop-card__action">
                        <button type="button"
                                class="btn btn--primary btn--sm btn--block"
                                data-endpoint="<?= sanitize($purchaseEndpoint) ?>"
                                data-method="POST"
                                data-csrf="<?= sanitize(\App\Http\Middlewares\CsrfMiddleware::getToken()) ?>"
                                data-confirm="<?= sanitize(__('gamification.shop.buy')) ?>: <?= sanitize($displayName) ?>">
                            <i class="fa-solid fa-cart-shopping mr-1.5"></i><?= sanitize(__('gamification.shop.buy')) ?>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
