<?php

declare(strict_types=1);

$csrfToken = \App\Http\Middlewares\CsrfMiddleware::getToken(); ?>
<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-images"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('admin.modules.media.presets_title')) ?></span>
                </h1>
                <p class="admin-page-hero__subtitle"><?= sanitize(__('admin.modules.media.presets_desc')) ?></p>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <button type="button" id="btn-open-add-avatar" class="admin-btn admin-btn--primary">
                <i class="fa-solid fa-plus"></i>
                <span><?= sanitize(__('admin.modules.media.add_avatar_preset')) ?></span>
            </button>
            <button type="button" id="btn-open-add-banner" class="admin-btn admin-btn--secondary">
                <i class="fa-solid fa-plus"></i>
                <span><?= sanitize(__('admin.modules.media.add_banner_preset')) ?></span>
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="stat-card">
            <div class="stat-card__body">
                <p class="stat-card__title"><?= sanitize(__('admin.modules.media.tab_avatars')) ?></p>
                <p class="stat-card__value"><?= number_format((int)($totalAvatars ?? 0)) ?></p>
            </div>
            <div class="stat-card__icon-box">
                <i class="fa-solid fa-circle-user"></i>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-card__body">
                <p class="stat-card__title"><?= sanitize(__('admin.modules.media.tab_banners')) ?></p>
                <p class="stat-card__value text-brand-600"><?= number_format((int)($totalBanners ?? 0)) ?></p>
            </div>
            <div class="stat-card__icon-box">
                <i class="fa-solid fa-panorama"></i>
            </div>
        </div>
    </div>

    <div class="flex items-center gap-2 border-b border-dark-border pb-2" role="tablist">
        <button type="button" id="tab-btn-avatars" class="admin-preset-tab-btn px-4 py-2 rounded-xl text-xs font-semibold transition-all cursor-pointer bg-brand-600 text-white" data-target="pane-avatars">
            <i class="fa-solid fa-circle-user mr-1.5"></i>
            <span><?= sanitize(__('admin.modules.media.tab_avatars')) ?></span>
            <span class="ml-1.5 px-2 py-0.5 rounded-full bg-white/20 text-[10px]"><?= count($avatars ?? []) ?></span>
        </button>
        <button type="button" id="tab-btn-banners" class="admin-preset-tab-btn px-4 py-2 rounded-xl text-xs font-semibold transition-all cursor-pointer text-dark-muted hover:text-white bg-dark-surface border border-dark-border" data-target="pane-banners">
            <i class="fa-solid fa-panorama mr-1.5"></i>
            <span><?= sanitize(__('admin.modules.media.tab_banners')) ?></span>
            <span class="ml-1.5 px-2 py-0.5 rounded-full bg-dark-border text-[10px]"><?= count($banners ?? []) ?></span>
        </button>
    </div>

    <div id="pane-avatars" class="admin-preset-pane space-y-4">
        <div class="flex items-center justify-between gap-4">
            <div class="admin-field-with-icon max-w-sm">
                <span class="admin-field-icon" aria-hidden="true"><i class="fa-solid fa-magnifying-glass"></i></span>
                <input type="text" id="admin-avatar-search" placeholder="<?= sanitize(__('theme.profile.search_avatars')) ?>" aria-label="<?= sanitize(__('theme.profile.search_avatars')) ?>" class="admin-field admin-field--with-icon" autocomplete="off" /></div>
        </div>

        <div class="overflow-x-auto bg-dark-surface border border-dark-border rounded-2xl shadow-sm">
            <table class="w-full text-left border-collapse" id="admin-avatars-table">
                <thead>
                    <tr class="border-b border-dark-border text-[11px] font-bold uppercase tracking-wider text-dark-muted bg-white/[0.02]">
                        <th scope="col" class="py-3 px-4"><?= sanitize(__('admin.modules.media.preview')) ?></th>
                        <th scope="col" class="py-3 px-4"><?= sanitize(__('admin.modules.media.character_name')) ?></th>
                        <th scope="col" class="py-3 px-4"><?= sanitize(__('admin.modules.media.preset_slug')) ?></th>
                        <th scope="col" class="py-3 px-4"><?= sanitize(__('admin.modules.media.gender')) ?></th>
                        <th scope="col" class="py-3 px-4"><?= sanitize(__('admin.modules.media.status')) ?></th>
                        <th scope="col" class="py-3 px-4 text-right"><?= sanitize(__('admin.common.actions')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dark-border/50 text-xs">
                    <?php foreach ($avatars as $slug => $item): ?>
                        <tr class="hover:bg-white/[0.02] transition-colors avatar-row" data-name="<?= sanitize(mb_strtolower((string)($item['name'] ?? ''), 'UTF-8')) ?>" data-slug="<?= sanitize($slug) ?>">
                            <td class="py-3 px-4">
                                <img src="<?= sanitize((string)($item['url'] ?? '')) ?>" alt="<?= sanitize((string)($item['name'] ?? '')) ?>" class="w-10 h-10 rounded-full object-cover border border-dark-border bg-dark-bg" loading="lazy" />
                            </td>
                            <td class="py-3 px-4 font-semibold text-white">
                                <?= sanitize((string)($item['name'] ?? '')) ?>
                            </td>
                            <td class="py-3 px-4 font-mono text-dark-muted">
                                <?= sanitize($slug) ?>
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-medium bg-dark-bg border border-dark-border text-dark-muted inline-flex items-center gap-1.5">
                                    <i class="fa-solid <?= sanitize((string)($item['icon'] ?? 'fa-circle-dot')) ?>"></i>
                                    <span><?= sanitize(ucfirst((string)($item['gender'] ?? 'other'))) ?></span>
                                </span>
                            </td>
                            <td class="py-3 px-4">
                                <?php if (!empty($item['is_active'])): ?>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-400 border border-emerald-500/30"><?= sanitize(__('admin.modules.media.active')) ?></span>
                                <?php else: ?>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/20 text-rose-400 border border-rose-500/30"><?= sanitize(__('admin.modules.media.inactive')) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <?php if (!empty($item['id'])): ?>
                                        <form method="POST" action="<?= sanitize(route('admin.media.presets.toggle')) ?>" class="inline">
                                            <input type="hidden" name="_token" value="<?= sanitize($csrfToken) ?>">
                                            <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg text-xs bg-dark-bg border border-dark-border text-dark-muted hover:text-white hover:border-brand-500/40 transition-all cursor-pointer" aria-label="<?= sanitize(__('admin.common.status')) ?>">
                                                <i class="fa-solid fa-power-off"></i>
                                            </button>
                                        </form>
                                        <form method="POST" action="<?= sanitize(route('admin.media.presets.delete')) ?>" class="inline" data-confirm="<?= sanitize(__('admin.modules.media.preset_confirm_delete')) ?>" <?= confirmation_dataset(route('admin.media.presets.delete'), 'delete') ?>>
                                            <input type="hidden" name="_token" value="<?= sanitize($csrfToken) ?>">
                                            <input type="hidden" name="_method" value="DELETE">
                                            <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg text-xs bg-rose-600/20 text-rose-400 hover:bg-rose-600 hover:text-white transition-all cursor-pointer" aria-label="<?= sanitize(__('admin.common.delete')) ?>">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-[11px] text-dark-muted italic"><?= sanitize(__('admin.modules.media.system_preset')) ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div id="pane-banners" class="admin-preset-pane space-y-4 hidden">
        <div class="flex items-center justify-between gap-4">
            <div class="admin-field-with-icon max-w-sm">
                <span class="admin-field-icon" aria-hidden="true"><i class="fa-solid fa-magnifying-glass"></i></span>
                <input type="text" id="admin-banner-search" placeholder="<?= sanitize(__('theme.profile.search_banners')) ?>" aria-label="<?= sanitize(__('theme.profile.search_banners')) ?>" class="admin-field admin-field--with-icon" autocomplete="off" /></div>
        </div>

        <div class="overflow-x-auto bg-dark-surface border border-dark-border rounded-2xl shadow-sm">
            <table class="w-full text-left border-collapse" id="admin-banners-table">
                <thead>
                    <tr class="border-b border-dark-border text-[11px] font-bold uppercase tracking-wider text-dark-muted bg-white/[0.02]">
                        <th scope="col" class="py-3 px-4"><?= sanitize(__('admin.modules.media.preview')) ?></th>
                        <th scope="col" class="py-3 px-4"><?= sanitize(__('admin.modules.media.banner_title')) ?></th>
                        <th scope="col" class="py-3 px-4"><?= sanitize(__('admin.modules.media.preset_slug')) ?></th>
                        <th scope="col" class="py-3 px-4"><?= sanitize(__('admin.modules.media.category')) ?></th>
                        <th scope="col" class="py-3 px-4"><?= sanitize(__('admin.modules.media.status')) ?></th>
                        <th scope="col" class="py-3 px-4 text-right"><?= sanitize(__('admin.common.actions')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dark-border/50 text-xs">
                    <?php foreach ($banners as $slug => $item): ?>
                        <tr class="hover:bg-white/[0.02] transition-colors banner-row" data-title="<?= sanitize(mb_strtolower((string)($item['title'] ?? ''), 'UTF-8')) ?>" data-slug="<?= sanitize($slug) ?>">
                            <td class="py-3 px-4">
                                <img src="<?= sanitize((string)($item['url'] ?? '')) ?>" alt="" class="w-24 h-10 rounded-lg object-cover border border-dark-border bg-dark-bg" loading="lazy" />
                            </td>
                            <td class="py-3 px-4 font-semibold text-white">
                                <?= sanitize((string)($item['title'] ?? '')) ?>
                            </td>
                            <td class="py-3 px-4 font-mono text-dark-muted">
                                <?= sanitize($slug) ?>
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-medium bg-dark-bg border border-dark-border text-dark-muted inline-flex items-center gap-1.5">
                                    <i class="fa-solid fa-tag text-[10px]"></i>
                                    <span><?= sanitize(ucfirst((string)($item['category'] ?? 'anime'))) ?></span>
                                </span>
                            </td>
                            <td class="py-3 px-4">
                                <?php if (!empty($item['is_active'])): ?>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-400 border border-emerald-500/30"><?= sanitize(__('admin.modules.media.active')) ?></span>
                                <?php else: ?>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/20 text-rose-400 border border-rose-500/30"><?= sanitize(__('admin.modules.media.inactive')) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <?php if (!empty($item['id'])): ?>
                                        <form method="POST" action="<?= sanitize(route('admin.media.presets.toggle')) ?>" class="inline">
                                            <input type="hidden" name="_token" value="<?= sanitize($csrfToken) ?>">
                                            <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg text-xs bg-dark-bg border border-dark-border text-dark-muted hover:text-white hover:border-brand-500/40 transition-all cursor-pointer">
                                                <i class="fa-solid fa-power-off"></i>
                                            </button>
                                        </form>
                                        <form method="POST" action="<?= sanitize(route('admin.media.presets.delete')) ?>" class="inline" data-confirm="<?= sanitize(__('admin.modules.media.preset_confirm_delete')) ?>" <?= confirmation_dataset(route('admin.media.presets.delete'), 'delete') ?>>
                                            <input type="hidden" name="_token" value="<?= sanitize($csrfToken) ?>">
                                            <input type="hidden" name="_method" value="DELETE">
                                            <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg text-xs bg-rose-600/20 text-rose-400 hover:bg-rose-600 hover:text-white transition-all cursor-pointer">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-[11px] text-dark-muted italic"><?= sanitize(__('admin.modules.media.system_preset')) ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div id="modal-add-avatar" class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm hidden" hidden inert aria-hidden="true" role="dialog">
    <div class="bg-dark-surface border border-dark-border rounded-2xl w-full max-w-md p-6 shadow-2xl relative space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-dark-border">
            <h3 class="text-sm font-bold text-white flex items-center gap-2">
                <i class="fa-solid fa-circle-user text-brand-400"></i>
                <span><?= sanitize(__('admin.modules.media.add_avatar_preset')) ?></span>
            </h3>
            <button type="button" class="btn-close-modal text-dark-muted hover:text-white cursor-pointer p-1">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>
        <form method="POST" action="<?= sanitize(route('admin.media.presets.store')) ?>" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="_token" value="<?= sanitize($csrfToken) ?>">
            <input type="hidden" name="type" value="avatar">
            <div class="admin-field-group">
                <label class="admin-field-label"><?= sanitize(__('admin.modules.media.character_name')) ?></label>
                <input type="text" name="name" required placeholder="<?= sanitize(__('admin.modules.media.name_placeholder')) ?>" class="admin-field" />
            </div>
            <div class="admin-field-group">
                <label class="admin-field-label"><?= sanitize(__('admin.modules.media.gender')) ?></label>
                <select name="category" class="admin-select">
                    <option value="male"><?= sanitize(__('theme.profile.gender_male')) ?></option>
                    <option value="female"><?= sanitize(__('theme.profile.gender_female')) ?></option>
                    <option value="other"><?= sanitize(__('theme.profile.gender_other')) ?></option>
                </select>
            </div>
            <div class="admin-field-group">
                <label class="admin-field-label"><?= sanitize(__('admin.modules.media.preset_slug')) ?></label>
                <input type="text" name="slug" placeholder="<?= sanitize(__('admin.modules.media.slug_placeholder')) ?>" class="admin-field" />
            </div>
            <div class="admin-field-group">
                <label class="admin-field-label"><?= sanitize(__('admin.modules.media.image_file')) ?></label>
                <input type="file" name="file" required accept="image/*" class="admin-field" />
            </div>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-dark-border">
                <button type="button" class="btn-close-modal admin-btn admin-btn--secondary cursor-pointer"><?= sanitize(__('admin.common.cancel')) ?></button>
                <button type="submit" class="admin-btn admin-btn--primary cursor-pointer"><?= sanitize(__('admin.common.save')) ?></button>
            </div>
        </form>
    </div>
</div>

<div id="modal-add-banner" class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm hidden" hidden inert aria-hidden="true" role="dialog">
    <div class="bg-dark-surface border border-dark-border rounded-2xl w-full max-w-md p-6 shadow-2xl relative space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-dark-border">
            <h3 class="text-sm font-bold text-white flex items-center gap-2">
                <i class="fa-solid fa-panorama text-brand-400"></i>
                <span><?= sanitize(__('admin.modules.media.add_banner_preset')) ?></span>
            </h3>
            <button type="button" class="btn-close-modal text-dark-muted hover:text-white cursor-pointer p-1">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>
        <form method="POST" action="<?= sanitize(route('admin.media.presets.store')) ?>" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="_token" value="<?= sanitize($csrfToken) ?>">
            <input type="hidden" name="type" value="banner">
            <div class="admin-field-group">
                <label class="admin-field-label"><?= sanitize(__('admin.modules.media.banner_title')) ?></label>
                <input type="text" name="name" required placeholder="<?= sanitize(__('admin.modules.media.title_placeholder')) ?>" class="admin-field" />
            </div>
            <div class="admin-field-group">
                <label class="admin-field-label"><?= sanitize(__('admin.modules.media.category')) ?></label>
                <select name="category" class="admin-select">
                    <option value="anime"><?= sanitize(__('theme.profile.category_anime')) ?></option>
                    <option value="manga"><?= sanitize(__('theme.profile.category_manga')) ?></option>
                    <option value="manhwa"><?= sanitize(__('theme.profile.category_manhwa')) ?></option>
                    <option value="donghua"><?= sanitize(__('theme.profile.category_donghua')) ?></option>
                </select>
            </div>
            <div class="admin-field-group">
                <label class="admin-field-label"><?= sanitize(__('admin.modules.media.preset_slug')) ?></label>
                <input type="text" name="slug" placeholder="<?= sanitize(__('admin.modules.media.slug_placeholder')) ?>" class="admin-field" />
            </div>
            <div class="admin-field-group">
                <label class="admin-field-label"><?= sanitize(__('admin.modules.media.image_file')) ?></label>
                <input type="file" name="file" required accept="image/*" class="admin-field" />
            </div>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-dark-border">
                <button type="button" class="btn-close-modal admin-btn admin-btn--secondary cursor-pointer"><?= sanitize(__('admin.common.cancel')) ?></button>
                <button type="submit" class="admin-btn admin-btn--primary cursor-pointer"><?= sanitize(__('admin.common.save')) ?></button>
            </div>
        </form>
    </div>
</div>

<script src="/themes/default/assets/js/media-presets.js" defer></script>
