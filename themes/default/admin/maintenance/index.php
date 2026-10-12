<?php

declare(strict_types=1);

$config = $config ?? [];
$posters = (array)($posters ?? []);
$csrfToken = class_exists(\App\Http\Middlewares\CsrfMiddleware::class)
    ? \App\Http\Middlewares\CsrfMiddleware::getToken()
    : '';

$mode = !empty($config['mode']);
$title = (string)($config['title'] ?? '');
$message = (string)($config['message'] ?? '');
$startAt = (string)($config['start_at'] ?? '');
$estimatedEndAt = (string)($config['estimated_end_at'] ?? '');
$allowedIps = (string)($config['allowed_ips'] ?? '');
$overlayOpacity = isset($config['overlay_opacity']) ? (float)$config['overlay_opacity'] : 0.82;
$animSpeed = (string)($config['animation_speed'] ?? 'normal');
$sakuraEnabled = !isset($config['sakura_enabled']) || !empty($config['sakura_enabled']);
$status = (string)($config['status'] ?? ($mode ? 'active' : 'off'));
$resetUrl = route('admin.maintenance.poster.reset');
$deleteUrl = route('admin.maintenance.poster.delete');
?>
<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-wrench"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('admin.modules.maintenance.title')) ?></span>
                </h1>
                <p class="admin-page-hero__subtitle"><?= sanitize(__('admin.modules.maintenance.cache_flush_title')) ?></p>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <a href="<?= sanitize(route('admin.maintenance.preview')) ?>" target="_blank" class="admin-btn admin-btn--secondary">
                <i class="fa-solid fa-arrow-up-right-from-square"></i>
                <span><?= sanitize(__('admin.modules.maintenance.preview_btn')) ?></span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="admin-panel space-y-4">
            <h3 class="font-bold text-white text-sm flex items-center gap-2 pb-3 border-b border-dark-border">
                <i class="fa-solid fa-broom text-brand-400"></i>
                <span><?= sanitize(__('admin.modules.maintenance.cache_flush_title')) ?></span>
            </h3>
            <form method="POST" action="<?= sanitize(route('admin.maintenance.cache')) ?>">
                <input type="hidden" name="_token" value="<?= sanitize($csrfToken) ?>">
                <button type="submit" class="admin-btn admin-btn--primary w-full">
                    <i class="fa-solid fa-rotate"></i>
                    <span><?= sanitize(__('admin.modules.maintenance.clear_all')) ?></span>
                </button>
            </form>
        </div>

        <div class="admin-panel space-y-4">
            <h3 class="font-bold text-white text-sm flex items-center gap-2 pb-3 border-b border-dark-border">
                <i class="fa-solid fa-wrench text-amber-400"></i>
                <span><?= sanitize(__('admin.modules.maintenance.db_tools')) ?></span>
            </h3>
            <form method="POST" action="<?= sanitize(route('admin.maintenance.optimize')) ?>">
                <input type="hidden" name="_token" value="<?= sanitize($csrfToken) ?>">
                <button type="submit" class="admin-btn admin-btn--primary w-full">
                    <i class="fa-solid fa-database"></i>
                    <span><?= sanitize(__('admin.modules.maintenance.vacuum_db')) ?></span>
                </button>
            </form>
        </div>

        <div class="admin-panel space-y-4">
            <h3 class="font-bold text-white text-sm flex items-center gap-2 pb-3 border-b border-dark-border">
                <i class="fa-solid fa-scissors text-purple-400"></i>
                <span><?= sanitize(__('admin.modules.maintenance.data_pruning')) ?></span>
            </h3>
            <div class="space-y-2">
                <form method="POST" action="<?= sanitize(route('admin.maintenance.prune')) ?>">
                    <input type="hidden" name="_token" value="<?= sanitize($csrfToken) ?>">
                    <input type="hidden" name="type" value="audit_logs">
                    <button type="submit" class="admin-btn admin-btn--secondary w-full">
                        <i class="fa-solid fa-trash-can text-purple-400"></i>
                        <span><?= sanitize(__('admin.modules.maintenance.prune_audit_logs')) ?></span>
                    </button>
                </form>
                <form method="POST" action="<?= sanitize(route('admin.maintenance.prune')) ?>">
                    <input type="hidden" name="_token" value="<?= sanitize($csrfToken) ?>">
                    <input type="hidden" name="type" value="failed_jobs">
                    <button type="submit" class="admin-btn admin-btn--secondary w-full">
                        <i class="fa-solid fa-list-check text-purple-400"></i>
                        <span><?= sanitize(__('admin.modules.maintenance.prune_failed_jobs')) ?></span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="admin-panel space-y-6">
        <div class="flex items-center justify-between pb-4 border-b border-dark-border">
            <h3 class="font-bold text-white text-base flex items-center gap-2">
                <i class="fa-solid fa-power-off text-brand-400"></i>
                <span><?= sanitize(__('admin.modules.maintenance.maintenance_mode')) ?></span>
            </h3>
            <span class="badge <?= $status === 'active' ? 'badge--danger' : ($status === 'scheduled' ? 'badge--warning' : 'badge--success') ?>">
                <?= sanitize($status === 'active' ? __('maintenance.badge_active') : ($status === 'scheduled' ? __('maintenance.badge_scheduled') : __('admin.common.disabled'))) ?>
            </span>
        </div>

        <form method="POST" action="<?= sanitize(route('admin.maintenance.toggle')) ?>" class="space-y-5">
            <input type="hidden" name="_token" value="<?= sanitize($csrfToken) ?>">

            <div class="flex items-center gap-3 p-4 bg-dark-bg border border-dark-border rounded-xl">
                <input type="checkbox" id="maintenance_mode" name="maintenance_mode" value="1" <?= $mode ? 'checked' : '' ?> class="table-checkbox w-5 h-5 rounded cursor-pointer">
                <label for="maintenance_mode" class="text-sm font-bold text-white cursor-pointer select-none">
                    <?= sanitize(__('admin.modules.maintenance.maintenance_enable')) ?>
                </label>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="admin-field-group">
                    <label class="admin-field-label" for="maintenance_title"><?= sanitize(__('admin.modules.maintenance.maintenance_title_label')) ?></label>
                    <div class="admin-field-with-icon">
                        <span class="admin-field-icon" aria-hidden="true"><i class="fa-solid fa-heading"></i></span>
                        <input type="text" id="maintenance_title" name="maintenance_title" value="<?= sanitize($title) ?>" placeholder="<?= sanitize(__('admin.modules.maintenance.maintenance_title_placeholder')) ?>" class="admin-field admin-field--with-icon">
                    </div>
                </div>
                <div class="admin-field-group">
                    <label class="admin-field-label" for="maintenance_allowed_ips"><?= sanitize(__('admin.modules.maintenance.allowed_ips')) ?></label>
                    <div class="admin-field-with-icon">
                        <span class="admin-field-icon" aria-hidden="true"><i class="fa-solid fa-network-wired"></i></span>
                        <input type="text" id="maintenance_allowed_ips" name="maintenance_allowed_ips" value="<?= sanitize($allowedIps) ?>" placeholder="<?= sanitize(__('admin.modules.maintenance.allowed_ips_placeholder')) ?>" class="admin-field admin-field--with-icon">
                    </div>
                </div>
            </div>

            <div class="admin-field-group">
                <label class="admin-field-label" for="maintenance_message"><?= sanitize(__('admin.modules.maintenance.maintenance_message')) ?></label>
                <div class="admin-field-with-icon has-textarea">
                    <span class="admin-field-icon" aria-hidden="true"><i class="fa-solid fa-align-left"></i></span>
                    <textarea id="maintenance_message" name="maintenance_message" rows="3" placeholder="<?= sanitize(__('admin.modules.maintenance.maintenance_message_placeholder')) ?>" class="admin-field admin-field--with-icon"><?= sanitize($message) ?></textarea>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="admin-field-group">
                    <label class="admin-field-label" for="maintenance_start_at"><?= sanitize(__('admin.modules.maintenance.start_time')) ?></label>
                    <div class="admin-field-with-icon">
                        <span class="admin-field-icon" aria-hidden="true"><i class="fa-solid fa-calendar-days"></i></span>
                        <input type="datetime-local" id="maintenance_start_at" name="maintenance_start_at" value="<?= sanitize($startAt) ?>" class="admin-field admin-field--with-icon">
                    </div>
                </div>
                <div class="admin-field-group">
                    <label class="admin-field-label" for="maintenance_estimated_end_at"><?= sanitize(__('admin.modules.maintenance.estimated_end_time')) ?></label>
                    <div class="admin-field-with-icon">
                        <span class="admin-field-icon" aria-hidden="true"><i class="fa-solid fa-calendar-days"></i></span>
                        <input type="datetime-local" id="maintenance_estimated_end_at" name="maintenance_estimated_end_at" value="<?= sanitize($estimatedEndAt) ?>" class="admin-field admin-field--with-icon">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2">
                <div class="admin-field-group">
                    <label class="admin-field-label"><?= sanitize(__('admin.modules.maintenance.overlay_opacity')) ?> (<?= (int)($overlayOpacity * 100) ?>%)</label>
                    <div class="admin-range-field">
                        <div class="admin-range-field__value"><span><?= (int)($overlayOpacity * 100) ?>%</span></div>
                        <input type="range" name="maintenance_overlay_opacity" min="0.1" max="1.0" step="0.05" value="<?= $overlayOpacity ?>" class="designer-range-input cursor-pointer">
                    </div>
                </div>
                <div class="admin-field-group">
                    <label class="admin-field-label" for="maintenance_animation_speed"><?= sanitize(__('admin.modules.maintenance.animation_speed')) ?></label>
                    <div class="admin-select-wrap">
                        <span class="admin-field-icon" aria-hidden="true"><i class="fa-solid fa-gauge-high"></i></span>
                        <select id="maintenance_animation_speed" name="maintenance_animation_speed" class="admin-select admin-select--with-icon">
                            <option value="slow" <?= $animSpeed === 'slow' ? 'selected' : '' ?>><?= sanitize(__('admin.modules.maintenance.speed_slow')) ?></option>
                            <option value="normal" <?= $animSpeed === 'normal' ? 'selected' : '' ?>><?= sanitize(__('admin.modules.maintenance.speed_normal')) ?></option>
                            <option value="fast" <?= $animSpeed === 'fast' ? 'selected' : '' ?>><?= sanitize(__('admin.modules.maintenance.speed_fast')) ?></option>
                            <option value="off" <?= $animSpeed === 'off' ? 'selected' : '' ?>><?= sanitize(__('admin.modules.maintenance.speed_off')) ?></option>
                        </select>
                        <span class="admin-select-chevron" aria-hidden="true"><i class="fa-solid fa-chevron-down"></i></span>
                    </div>
                </div>
                <div class="flex items-center gap-3 pt-6">
                    <input type="checkbox" id="maintenance_sakura_enabled" name="maintenance_sakura_enabled" value="1" <?= $sakuraEnabled ? 'checked' : '' ?> class="table-checkbox w-5 h-5 rounded cursor-pointer">
                    <label for="maintenance_sakura_enabled" class="text-xs font-bold text-white cursor-pointer select-none">
                        <?= sanitize(__('admin.modules.maintenance.sakura_effect')) ?>
                    </label>
                </div>
            </div>

            <div class="pt-3 border-t border-dark-border flex justify-end">
                <button type="submit" class="admin-btn admin-btn--primary">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span><?= sanitize(__('admin.common.save')) ?></span>
                </button>
            </div>
        </form>
    </div>

    <div class="admin-panel space-y-5">
        <div class="flex items-center justify-between pb-4 border-b border-dark-border">
            <div>
                <h3 class="font-bold text-white text-base flex items-center gap-2">
                    <i class="fa-solid fa-images text-indigo-400"></i>
                    <span><?= sanitize(__('admin.modules.maintenance.poster_management')) ?></span>
                </h3>
                <p class="text-xs text-dark-muted mt-1"><?= sanitize(__('admin.modules.maintenance.active_posters_count')) ?>: <?= count($posters) ?></p>
            </div>
            <form method="POST" action="<?= sanitize($resetUrl) ?>" class="inline" data-confirm="<?= sanitize(__('admin.modules.maintenance.confirm_reset_posters')) ?>" <?= confirmation_dataset($resetUrl, 'POST') ?>>
                <input type="hidden" name="_token" value="<?= sanitize($csrfToken) ?>">
                <button type="submit" class="admin-btn admin-btn--secondary">
                    <i class="fa-solid fa-arrow-rotate-left text-amber-400"></i>
                    <span><?= sanitize(__('admin.modules.maintenance.reset_posters')) ?></span>
                </button>
            </form>
        </div>

        <form method="POST" action="<?= sanitize(route('admin.maintenance.poster.upload')) ?>" enctype="multipart/form-data" class="flex flex-wrap items-center gap-3 p-4 bg-dark-bg border border-dark-border rounded-xl">
            <input type="hidden" name="_token" value="<?= sanitize($csrfToken) ?>">
            <input type="file" name="file" accept="image/webp,image/png,image/jpeg" required class="text-xs text-dark-muted file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-600 file:text-white hover:file:bg-indigo-700 cursor-pointer">
            <button type="submit" class="admin-btn admin-btn--primary ml-auto">
                <i class="fa-solid fa-upload"></i>
                <span><?= sanitize(__('admin.modules.maintenance.upload_poster')) ?></span>
            </button>
        </form>

        <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 lg:grid-cols-8 gap-3 max-h-80 overflow-y-auto p-2 bg-dark-bg/50 border border-dark-border rounded-xl">
            <?php foreach ($posters as $poster): ?>
                <div class="relative group rounded-lg overflow-hidden border border-dark-border bg-dark-bg">
                    <img src="<?= sanitize((string)$poster) ?>" alt="" class="w-full h-24 object-cover">
                    <form method="POST" action="<?= sanitize($deleteUrl) ?>" class="absolute inset-0 bg-black/60 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center p-1">
                        <input type="hidden" name="_method" value="DELETE">
                        <input type="hidden" name="_token" value="<?= sanitize($csrfToken) ?>">
                        <input type="hidden" name="poster" value="<?= sanitize((string)$poster) ?>">
                        <button type="submit" class="bg-red-600 hover:bg-red-700 text-white p-2 rounded-lg border-0 cursor-pointer text-xs transition-transform hover:scale-110" title="<?= sanitize(__('admin.common.delete')) ?>">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
