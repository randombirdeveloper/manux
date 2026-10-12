<?php

declare(strict_types=1);

?>
<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title"><?= sanitize(__('admin.modules.security_center.title')) ?></h1>
                <p class="admin-page-hero__subtitle"><?= sanitize(__('admin.modules.security_center.firewall_rules')) ?></p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-1 admin-panel space-y-4">
            <h3 class="admin-panel__title flex items-center gap-2 pb-3 border-b border-dark-border">
                <i class="fa-solid fa-ban text-rose-400"></i>
                <?= sanitize(__('admin.modules.security_center.ban_ip')) ?>
            </h3>
            <form method="POST" action="<?= sanitize(route('admin.security.ban')) ?>" class="space-y-4">
                <input type="hidden" name="_token" value="<?= sanitize(\App\Http\Middlewares\CsrfMiddleware::getToken()) ?>">
                <div class="admin-field-group">
                    <label class="admin-field-label" for="ban_ip_address">
                        <span><?= sanitize(__('admin.modules.security_center.ip_address')) ?></span>
                        <span class="admin-field-required required-tooltip" aria-hidden="true" data-tooltip="<?= sanitize((string)__('errors.required_field')) ?>">*</span>
                    </label>
                    <div class="admin-field-with-icon">
                        <span class="admin-field-icon" aria-hidden="true"><i class="fa-solid fa-network-wired"></i></span>
                        <input type="text" id="ban_ip_address" name="ip_address" required placeholder="<?= sanitize(__('admin.modules.security_center.ip_address')) ?>" class="admin-field admin-field--with-icon">
                    </div>
                </div>
                <div class="admin-field-group">
                    <label class="admin-field-label" for="ban_reason"><?= sanitize(__('admin.modules.security_center.reason')) ?></label>
                    <div class="admin-field-with-icon">
                        <span class="admin-field-icon" aria-hidden="true"><i class="fa-solid fa-align-left"></i></span>
                        <input type="text" id="ban_reason" name="reason" placeholder="<?= sanitize(__('admin.modules.security_center.reason')) ?>" class="admin-field admin-field--with-icon">
                    </div>
                </div>
                <button type="submit" class="admin-btn admin-btn--danger w-full py-3">
                    <i class="fa-solid fa-shield-halved"></i>
                    <?= sanitize(__('admin.modules.security_center.ban_ip')) ?>
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 admin-panel space-y-4">
            <h3 class="admin-panel__title flex items-center gap-2 pb-3 border-b border-dark-border">
                <i class="fa-solid fa-list-check text-brand-400"></i>
                <?= sanitize(__('admin.modules.security_center.security_checklist')) ?>
            </h3>
            <div class="space-y-3">
                <?php foreach ((array)($checklist ?? []) as $item): ?>
                    <div class="bg-dark-bg/60 border border-dark-border/50 rounded-xl p-3.5 flex items-center justify-between gap-4">
                        <div class="space-y-0.5">
                            <div class="text-sm font-semibold text-white"><?= sanitize((string)($item['title'] ?? '')) ?></div>
                            <div class="text-xs text-dark-muted"><?= sanitize((string)($item['desc'] ?? '')) ?></div>
                        </div>
                        <?php if (!empty($item['passed'])): ?>
                            <span class="badge badge-emerald">
                                <i class="fa-solid fa-check text-[10px]"></i>
                                <?= sanitize(__('admin.modules.security_center.status_passed')) ?>
                            </span>
                        <?php else: ?>
                            <span class="badge badge-amber">
                                <i class="fa-solid fa-triangle-exclamation text-[10px]"></i>
                                <?= sanitize(__('admin.modules.security_center.status_warning')) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="space-y-4">
        <?= $tableHtml ?? '' ?>
    </div>
</div>
