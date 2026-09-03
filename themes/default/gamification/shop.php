<?php

declare(strict_types=1);
?>
<div class="reputation-shop-container">
    <div class="shop-header">
        <h1 class="page-title"><?= htmlspecialchars(__('gamification.shop.title')) ?></h1>
    </div>

    <div class="shop-items-grid">
        <?php if (empty($items)): ?>
            <div class="empty-state">
                <p><?= htmlspecialchars(__('gamification.shop.no_results')) ?></p>
            </div>
        <?php else: ?>
            <?php foreach ($items as $item): ?>
                <div class="shop-card" id="shop-item-<?= (int)$item['id'] ?>">
                    <div class="shop-card-body">
                        <span class="shop-item-type badge"><?= htmlspecialchars($item['type']) ?></span>
                        <h3 class="shop-item-name"><?= htmlspecialchars($item['name']) ?></h3>
                        <div class="shop-item-cost">
                            <span class="cost-value"><?= (int)$item['cost'] ?></span>
                            <span class="cost-label"><?= htmlspecialchars(__('gamification.shop.cost')) ?></span>
                        </div>
                    </div>
                    <div class="shop-card-footer">
                        <button type="button"
                                class="btn btn-primary"
                                data-endpoint="/shop/purchase/<?= (int)$item['id'] ?>"
                                data-method="POST"
                                data-csrf="<?= htmlspecialchars(\App\Http\Middlewares\CsrfMiddleware::getToken(), ENT_QUOTES, 'UTF-8') ?>"
                                data-swal-confirm-yes="<?= htmlspecialchars(__('admin.common.confirm_yes')) ?>"
                                data-swal-confirm-no="<?= htmlspecialchars(__('admin.common.confirm_no')) ?>">
                            <?= htmlspecialchars(__('gamification.shop.buy')) ?>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
