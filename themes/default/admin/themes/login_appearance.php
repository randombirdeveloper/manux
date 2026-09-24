<?php

declare(strict_types=1);

use App\Application\Admin\Theme\AdminLoginAppearanceConfig;
use App\View\Theme\StyleLoader;

$config = $config ?? new AdminLoginAppearanceConfig();
$seedPosters = (array)($seedPosters ?? []);
$userPosters = (array)($userPosters ?? []);
$previewUrl = (string)($previewUrl ?? route('admin.login_appearance.preview'));
$activePosters = $config->activePosters;
$allPosters = array_unique(array_merge($activePosters, $seedPosters, $userPosters));

StyleLoader::getInstance()->enqueue('admin_login_appearance_editor_js');
?>

<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon"><i class="fa-solid fa-image"></i></div>
            <div>
                <h1 class="admin-page-hero__title"><span><?= sanitize(__('admin.login_appearance.title')) ?></span></h1>
                <p class="admin-page-hero__subtitle"><?= sanitize(__('admin.login_appearance.subtitle')) ?></p>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <button type="button" id="reset-defaults-btn" data-reset-url="<?= route('admin.login_appearance.reset') ?>" data-confirm-msg="<?= sanitize(__('admin.login_appearance.reset_defaults')) ?>?" class="admin-btn admin-btn--secondary">
                <i class="fa-solid fa-rotate-left mr-1.5"></i><?= sanitize(__('admin.login_appearance.reset_defaults')) ?>
            </button>
            <button type="submit" form="login-appearance-form" class="admin-btn admin-btn--primary">
                <i class="fa-solid fa-floppy-disk mr-1.5"></i><?= sanitize(__('admin.login_appearance.save_changes')) ?>
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        <div class="xl:col-span-6 admin-panel">
            <div class="flex border-b border-dark-border gap-6 mb-6">
                <button type="button" data-tab-target="panel-appearance" class="pb-3 text-sm font-semibold border-b-2 border-brand-600 text-white transition-colors flex items-center gap-2 active">
                    <i class="fa-solid fa-palette"></i><?= sanitize(__('admin.login_appearance.tab_appearance')) ?>
                </button>
                <button type="button" data-tab-target="panel-background" class="pb-3 text-sm font-semibold border-b-2 border-transparent text-dark-muted hover:text-white transition-colors flex items-center gap-2">
                    <i class="fa-solid fa-film"></i><?= sanitize(__('admin.login_appearance.tab_background')) ?>
                </button>
                <button type="button" data-tab-target="panel-posters" class="pb-3 text-sm font-semibold border-b-2 border-transparent text-dark-muted hover:text-white transition-colors flex items-center gap-2">
                    <i class="fa-solid fa-images"></i><?= sanitize(__('admin.login_appearance.tab_posters')) ?>
                </button>
            </div>

            <form id="login-appearance-form" method="POST" action="<?= route('admin.login_appearance.update') ?>"
                  data-upload-url="<?= route('admin.login_appearance.upload_poster') ?>"
                  data-delete-url="<?= route('admin.login_appearance.delete_poster') ?>"
                  data-msg-max-posters="<?= sanitize(__('admin.login_appearance.max_posters_reached')) ?>"
                  data-msg-confirm-delete="<?= sanitize(__('admin.login_appearance.poster_delete_confirm')) ?>"
                  class="space-y-6">
                <?= csrf_field() ?>

                <div id="panel-appearance" class="appearance-tab-content space-y-5">
                    <div>
                        <label class="form-label"><?= sanitize(__('admin.login_appearance.theme_mode')) ?></label>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            <label class="admin-radio-card cursor-pointer border border-dark-border rounded-xl p-3 flex items-center gap-3 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-500/10">
                                <input type="radio" name="theme_mode" value="dark" <?= $config->themeMode === 'dark' ? 'checked' : '' ?> class="accent-brand-600">
                                <div class="text-sm font-medium text-white flex items-center gap-2"><i class="fa-solid fa-moon text-dark-muted"></i><?= sanitize(__('admin.login_appearance.mode_dark')) ?></div>
                            </label>
                            <label class="admin-radio-card cursor-pointer border border-dark-border rounded-xl p-3 flex items-center gap-3 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-500/10">
                                <input type="radio" name="theme_mode" value="light" <?= $config->themeMode === 'light' ? 'checked' : '' ?> class="accent-brand-600">
                                <div class="text-sm font-medium text-white flex items-center gap-2"><i class="fa-solid fa-sun text-dark-muted"></i><?= sanitize(__('admin.login_appearance.mode_light')) ?></div>
                            </label>
                            <label class="admin-radio-card cursor-pointer border border-dark-border rounded-xl p-3 flex items-center gap-3 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-500/10">
                                <input type="radio" name="theme_mode" value="midnight" <?= $config->themeMode === 'midnight' ? 'checked' : '' ?> class="accent-brand-600">
                                <div class="text-sm font-medium text-white flex items-center gap-2"><i class="fa-solid fa-star text-dark-muted"></i><?= sanitize(__('admin.login_appearance.mode_midnight')) ?></div>
                            </label>
                            <label class="admin-radio-card cursor-pointer border border-dark-border rounded-xl p-3 flex items-center gap-3 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-500/10">
                                <input type="radio" name="theme_mode" value="ocean" <?= $config->themeMode === 'ocean' ? 'checked' : '' ?> class="accent-brand-600">
                                <div class="text-sm font-medium text-white flex items-center gap-2"><i class="fa-solid fa-water text-dark-muted"></i><?= sanitize(__('admin.login_appearance.mode_ocean')) ?></div>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label class="form-label"><?= sanitize(__('admin.login_appearance.theme_accent')) ?></label>
                        <div class="flex items-center gap-3">
                            <?php foreach (AdminLoginAppearanceConfig::ALLOWED_ACCENTS as $acc): ?>
                                <label class="cursor-pointer">
                                    <input type="radio" name="theme_accent" value="<?= $acc ?>" <?= $config->themeAccent === $acc ? 'checked' : '' ?> class="sr-only peer">
                                    <span class="w-8 h-8 rounded-full flex items-center justify-center border-2 border-transparent peer-checked:border-white peer-checked:scale-110 transition-all shadow-md
                                        <?= $acc === 'crimson' ? 'bg-rose-600' : '' ?>
                                        <?= $acc === 'emerald' ? 'bg-emerald-600' : '' ?>
                                        <?= $acc === 'indigo' ? 'bg-indigo-600' : '' ?>
                                        <?= $acc === 'amber' ? 'bg-amber-500' : '' ?>
                                        <?= $acc === 'cyan' ? 'bg-cyan-500' : '' ?>">
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="form-label m-0"><?= sanitize(__('admin.login_appearance.card_width')) ?></label>
                            <span id="val-card-width" class="text-xs font-bold text-white px-2 py-0.5 rounded bg-dark-bg border border-dark-border"><?= (int)$config->cardWidth ?></span>
                        </div>
                        <input type="range" id="input-card-width" name="card_width" min="400" max="520" step="8" value="<?= (int)$config->cardWidth ?>" class="w-full accent-brand-600">
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="form-label"><?= sanitize(__('admin.login_appearance.card_surface')) ?></label>
                            <select name="card_surface" class="admin-select">
                                <option value="light_glass" <?= $config->cardSurface === 'light_glass' ? 'selected' : '' ?>><?= sanitize(__('admin.login_appearance.surface_light_glass')) ?></option>
                                <option value="opaque" <?= $config->cardSurface === 'opaque' ? 'selected' : '' ?>><?= sanitize(__('admin.login_appearance.surface_opaque')) ?></option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label"><?= sanitize(__('admin.login_appearance.card_corners')) ?></label>
                            <select name="card_corners" class="admin-select">
                                <option value="rounded" <?= $config->cardCorners === 'rounded' ? 'selected' : '' ?>><?= sanitize(__('admin.login_appearance.corners_rounded')) ?></option>
                                <option value="soft" <?= $config->cardCorners === 'soft' ? 'selected' : '' ?>><?= sanitize(__('admin.login_appearance.corners_soft')) ?></option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="admin-radio-card cursor-pointer border border-dark-border rounded-xl p-3.5 flex items-center justify-between has-[:checked]:border-brand-600 has-[:checked]:bg-brand-500/10">
                            <div class="flex items-center gap-3">
                                <span class="text-lg">🌸</span>
                                <div>
                                    <div class="text-sm font-semibold text-white"><?= sanitize(__('admin.login_appearance.sakura_enabled')) ?></div>
                                    <div class="text-xs text-dark-muted"><?= sanitize(__('admin.login_appearance.toggle_sakura')) ?></div>
                                </div>
                            </div>
                            <input type="checkbox" name="sakura_enabled" value="1" <?= $config->sakuraEnabled ? 'checked' : '' ?> class="custom-checkbox">
                        </label>
                    </div>
                </div>

                <div id="panel-background" class="appearance-tab-content space-y-5 hidden">
                    <div>
                        <label class="form-label"><?= sanitize(__('admin.login_appearance.bg_type')) ?></label>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                            <label class="admin-radio-card cursor-pointer border border-dark-border rounded-xl p-3 flex items-center gap-3 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-500/10">
                                <input type="radio" name="background_type" value="auto" <?= $config->backgroundType === 'auto' ? 'checked' : '' ?> class="accent-brand-600">
                                <span class="text-xs font-medium text-white"><?= sanitize(__('admin.login_appearance.bg_auto')) ?></span>
                            </label>
                            <label class="admin-radio-card cursor-pointer border border-dark-border rounded-xl p-3 flex items-center gap-3 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-500/10">
                                <input type="radio" name="background_type" value="moving_posters" <?= $config->backgroundType === 'moving_posters' ? 'checked' : '' ?> class="accent-brand-600">
                                <span class="text-xs font-medium text-white"><?= sanitize(__('admin.login_appearance.bg_moving_posters')) ?></span>
                            </label>
                            <label class="admin-radio-card cursor-pointer border border-dark-border rounded-xl p-3 flex items-center gap-3 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-500/10">
                                <input type="radio" name="background_type" value="static_posters" <?= $config->backgroundType === 'static_posters' ? 'checked' : '' ?> class="accent-brand-600">
                                <span class="text-xs font-medium text-white"><?= sanitize(__('admin.login_appearance.bg_static_posters')) ?></span>
                            </label>
                            <label class="admin-radio-card cursor-pointer border border-dark-border rounded-xl p-3 flex items-center gap-3 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-500/10">
                                <input type="radio" name="background_type" value="stars" <?= $config->backgroundType === 'stars' ? 'checked' : '' ?> class="accent-brand-600">
                                <span class="text-xs font-medium text-white"><?= sanitize(__('admin.login_appearance.bg_stars')) ?></span>
                            </label>
                            <label class="admin-radio-card cursor-pointer border border-dark-border rounded-xl p-3 flex items-center gap-3 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-500/10">
                                <input type="radio" name="background_type" value="solid" <?= $config->backgroundType === 'solid' ? 'checked' : '' ?> class="accent-brand-600">
                                <span class="text-xs font-medium text-white"><?= sanitize(__('admin.login_appearance.bg_solid')) ?></span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="form-label m-0"><?= sanitize(__('admin.login_appearance.overlay_opacity')) ?></label>
                            <span id="val-overlay-opacity" class="text-xs font-bold text-white px-2 py-0.5 rounded bg-dark-bg border border-dark-border"><?= (int)$config->overlayOpacity ?></span>
                        </div>
                        <input type="range" id="input-overlay-opacity" name="overlay_opacity" min="40" max="95" step="1" value="<?= (int)$config->overlayOpacity ?>" class="w-full accent-brand-600">
                    </div>

                    <div>
                        <label class="form-label"><?= sanitize(__('admin.login_appearance.anim_speed')) ?></label>
                        <select name="animation_speed" class="admin-select">
                            <option value="slow" <?= $config->animationSpeed === 'slow' ? 'selected' : '' ?>><?= sanitize(__('admin.login_appearance.speed_slow')) ?></option>
                            <option value="normal" <?= $config->animationSpeed === 'normal' ? 'selected' : '' ?>><?= sanitize(__('admin.login_appearance.speed_normal')) ?></option>
                            <option value="fast" <?= $config->animationSpeed === 'fast' ? 'selected' : '' ?>><?= sanitize(__('admin.login_appearance.speed_fast')) ?></option>
                        </select>
                    </div>
                </div>

                <div id="panel-posters" class="appearance-tab-content space-y-5 hidden">
                    <div id="poster-upload-area" class="border-2 border-dashed border-dark-border hover:border-brand-600 rounded-2xl p-5 text-center transition-colors cursor-pointer bg-dark-bg/40">
                        <input type="file" id="poster-file-input" accept="image/jpeg,image/png,image/webp" class="hidden">
                        <i class="fa-solid fa-cloud-arrow-up text-2xl text-dark-muted mb-2"></i>
                        <p class="text-xs font-semibold text-white m-0"><?= sanitize(__('admin.login_appearance.poster_upload')) ?></p>
                        <p class="text-[11px] text-dark-muted mt-1 m-0"><?= sanitize(__('admin.login_appearance.poster_upload_hint')) ?></p>
                    </div>

                    <div class="flex items-center justify-between">
                        <label class="form-label m-0"><?= sanitize(__('admin.login_appearance.poster_management')) ?></label>
                        <span id="active-posters-count" class="text-xs font-bold text-brand-600 px-2 py-0.5 rounded bg-brand-500/10 border border-brand-500/20"><?= count($activePosters) ?>/24</span>
                    </div>

                    <div id="poster-items-grid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 max-h-96 overflow-y-auto pr-1">
                        <?php foreach ($allPosters as $posterUrl): ?>
                            <?php
                            $isSeed = in_array($posterUrl, $seedPosters, true);
                            $isActive = in_array($posterUrl, $activePosters, true);
                            ?>
                            <div class="poster-item-card relative group rounded-xl overflow-hidden border border-dark-border bg-dark-bg/60 p-2 flex flex-col gap-2">
                                <div class="relative aspect-[2/3] w-full rounded-lg overflow-hidden bg-dark-surface">
                                    <img src="<?= sanitize($posterUrl) ?>" alt="" class="w-full h-full object-cover" loading="lazy">
                                    <span class="absolute top-1.5 left-1.5 px-1.5 py-0.5 text-[10px] font-semibold <?= $isSeed ? 'bg-slate-700 text-slate-200' : 'bg-brand-600 text-white' ?> rounded">
                                        <?= $isSeed ? sanitize(__('admin.login_appearance.poster_seed_badge')) : sanitize(__('admin.login_appearance.poster_user_badge')) ?>
                                    </span>
                                    <?php if (!$isSeed): ?>
                                        <button type="button" class="delete-poster-btn absolute top-1.5 right-1.5 w-6 h-6 rounded-full bg-rose-600/90 text-white flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity" data-poster-url="<?= sanitize($posterUrl) ?>" aria-label="<?= sanitize(__('admin.login_appearance.poster_delete')) ?>">
                                            <i class="fa-solid fa-trash text-[10px]"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                                <label class="flex items-center justify-between text-xs text-dark-muted cursor-pointer select-none">
                                    <span><?= sanitize(__('admin.login_appearance.poster_active')) ?></span>
                                    <input type="checkbox" name="active_posters[]" value="<?= sanitize($posterUrl) ?>" <?= $isActive ? 'checked' : '' ?> class="custom-checkbox">
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </form>
        </div>

        <div class="xl:col-span-6 admin-panel">
            <div class="flex items-center justify-between pb-3 border-b border-dark-border mb-4">
                <h3 class="text-sm font-bold text-white flex items-center gap-2 m-0">
                    <i class="fa-solid fa-desktop text-brand-600"></i>
                    <?= sanitize(__('admin.login_appearance.preview_title')) ?>
                </h3>
                <div class="flex items-center gap-1 bg-dark-bg p-1 rounded-lg border border-dark-border text-xs">
                    <button type="button" id="preview-btn-desktop" class="px-2.5 py-1 rounded bg-brand-600 text-white font-medium transition-colors">
                        <i class="fa-solid fa-desktop mr-1"></i><?= sanitize(__('admin.login_appearance.preview_desktop')) ?>
                    </button>
                    <button type="button" id="preview-btn-mobile" class="px-2.5 py-1 rounded bg-dark-surface text-dark-muted hover:text-white font-medium transition-colors">
                        <i class="fa-solid fa-mobile-screen mr-1"></i><?= sanitize(__('admin.login_appearance.preview_mobile')) ?>
                    </button>
                </div>
            </div>

            <div class="w-full flex justify-center items-center bg-black/40 rounded-xl p-4 min-h-[580px] overflow-hidden border border-dark-border">
                <div id="preview-iframe-wrapper" class="w-full h-[580px] transition-all duration-300 rounded-xl overflow-hidden shadow-2xl border border-dark-border bg-dark-bg">
                    <iframe id="login-preview-iframe" src="<?= sanitize($previewUrl) ?>" class="w-full h-full border-0" title="<?= sanitize(__('admin.login_appearance.preview_title')) ?>"></iframe>
                </div>
            </div>
        </div>
    </div>
</div>
