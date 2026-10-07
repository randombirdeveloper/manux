<?php

declare(strict_types=1);

?>
<div class="p-6 max-w-7xl mx-auto space-y-8">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-dark-border pb-6">
        <div>
            <h1 class="text-2xl font-bold text-white tracking-tight flex items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-brand-600/20 text-brand-400 flex items-center justify-center text-lg border border-brand-500/30 shadow-inner">
                    <i class="fa-solid fa-table-columns"></i>
                </span>
                <?= htmlspecialchars(__('plugins.forum_overview.admin_title')) ?>
            </h1>
            <p class="text-sm text-dark-muted mt-1">
                <?= htmlspecialchars(__('plugins.forum_overview.admin_subtitle')) ?>
            </p>
        </div>
        <div class="flex items-center gap-3">
            <form action="<?= route('admin.plugins.forum_overview.reset') ?>" method="POST" class="inline" data-confirm="<?= htmlspecialchars(__('plugins.forum_overview.confirm_reset')) ?>" <?= confirmation_dataset(route('admin.plugins.forum_overview.reset'), 'DELETE') ?>>
                <?= csrf_field() ?>
                <input type="hidden" name="_method" value="DELETE">
                <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-rose-500/10 text-rose-400 border border-rose-500/20 hover:bg-rose-500/20 transition-all flex items-center gap-2 cursor-pointer">
                    <i class="fa-solid fa-rotate-left"></i>
                    <?= htmlspecialchars(__('plugins.forum_overview.reset_settings')) ?>
                </button>
            </form>
        </div>
    </div>

    <form action="<?= route('admin.plugins.forum_overview.save') ?>" method="POST" class="space-y-8">
        <?= csrf_field() ?>

        <div class="bg-dark-surface/60 backdrop-blur-md rounded-2xl border border-dark-border p-6 shadow-xl space-y-6">
            <h2 class="text-base font-bold text-white flex items-center gap-2 border-b border-dark-border pb-3">
                <i class="fa-solid fa-sliders text-brand-400"></i>
                <?= htmlspecialchars(__('plugins.forum_overview.section_general')) ?>
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-xs font-semibold text-dark-muted mb-2 uppercase tracking-wider">
                        <?= htmlspecialchars(__('plugins.forum_overview.mode')) ?>
                    </label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="flex items-center gap-3 p-3 rounded-xl border border-dark-border bg-dark-bg/50 hover:bg-dark-bg cursor-pointer transition-all">
                            <input type="radio" name="mode" value="tabs" <?= $settings->mode->value === 'tabs' ? 'checked' : '' ?> class="text-brand-600 focus:ring-brand-500">
                            <span class="text-sm font-medium text-white"><?= htmlspecialchars(__('plugins.forum_overview.mode_tabs')) ?></span>
                        </label>
                        <label class="flex items-center gap-3 p-3 rounded-xl border border-dark-border bg-dark-bg/50 hover:bg-dark-bg cursor-pointer transition-all">
                            <input type="radio" name="mode" value="columns" <?= $settings->mode->value === 'columns' ? 'checked' : '' ?> class="text-brand-600 focus:ring-brand-500">
                            <span class="text-sm font-medium text-white"><?= htmlspecialchars(__('plugins.forum_overview.mode_columns')) ?></span>
                        </label>
                    </div>
                </div>

                <div class="space-y-3">
                    <label class="flex items-center gap-3 pt-2 cursor-pointer">
                        <input type="checkbox" name="auto_home_placement" value="1" <?= $settings->autoHomePlacement ? 'checked' : '' ?> class="rounded text-brand-600 focus:ring-brand-500">
                        <div>
                            <span class="text-sm font-semibold text-white"><?= htmlspecialchars(__('plugins.forum_overview.auto_home_placement')) ?></span>
                            <p class="text-xs text-dark-muted"><?= htmlspecialchars(__('plugins.forum_overview.auto_home_placement_hint')) ?></p>
                        </div>
                    </label>
                    <label class="flex items-center gap-3 cursor-pointer">
                        <input type="checkbox" name="show_title" value="1" <?= $settings->showTitle ? 'checked' : '' ?> class="rounded text-brand-600 focus:ring-brand-500">
                        <span class="text-sm font-semibold text-white"><?= htmlspecialchars(__('plugins.forum_overview.show_title')) ?></span>
                    </label>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2">
                <div>
                    <label class="block text-xs font-semibold text-dark-muted mb-1">
                        <?= htmlspecialchars(__('plugins.forum_overview.custom_title_en')) ?>
                    </label>
                    <input type="text" name="titles[en]" value="<?= htmlspecialchars((string)($settings->titles['en'] ?? '')) ?>" placeholder="<?= htmlspecialchars(__('plugins.forum_overview.title', [], 'en')) ?>" class="w-full px-3 py-2 rounded-xl bg-dark-bg border border-dark-border text-white text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-dark-muted mb-1">
                        <?= htmlspecialchars(__('plugins.forum_overview.custom_title_tr')) ?>
                    </label>
                    <input type="text" name="titles[tr]" value="<?= htmlspecialchars((string)($settings->titles['tr'] ?? '')) ?>" placeholder="<?= htmlspecialchars(__('plugins.forum_overview.title', [], 'tr')) ?>" class="w-full px-3 py-2 rounded-xl bg-dark-bg border border-dark-border text-white text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-dark-muted mb-1">
                        <?= htmlspecialchars(__('plugins.forum_overview.custom_title_de')) ?>
                    </label>
                    <input type="text" name="titles[de]" value="<?= htmlspecialchars((string)($settings->titles['de'] ?? '')) ?>" placeholder="<?= htmlspecialchars(__('plugins.forum_overview.title', [], 'de')) ?>" class="w-full px-3 py-2 rounded-xl bg-dark-bg border border-dark-border text-white text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500 outline-none">
                </div>
            </div>
        </div>

        <div class="bg-dark-surface/60 backdrop-blur-md rounded-2xl border border-dark-border p-6 shadow-xl space-y-6">
            <h2 class="text-base font-bold text-white flex items-center gap-2 border-b border-dark-border pb-3">
                <i class="fa-solid fa-layer-group text-brand-400"></i>
                <?= htmlspecialchars(__('plugins.forum_overview.section_layout')) ?>
            </h2>

            <div class="space-y-6">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <label class="text-xs font-semibold text-dark-muted uppercase tracking-wider">
                            <?= htmlspecialchars(__('plugins.forum_overview.enabled_tabs')) ?>
                        </label>
                        <div class="flex items-center gap-2">
                            <span class="text-xs text-dark-muted"><?= htmlspecialchars(__('plugins.forum_overview.default_tab')) ?>:</span>
                            <select name="default_tab" class="px-3 py-1 rounded-lg bg-dark-bg border border-dark-border text-white text-xs outline-none focus:border-brand-500">
                                <?php foreach (\App\Plugins\ForumOverviewPlugin\Enums\OverviewBlock::cases() as $b): ?>
                                    <option value="<?= $b->value ?>" <?= $settings->defaultTab === $b->value ? 'selected' : '' ?>>
                                        <?= htmlspecialchars(__($b->labelKey())) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                        <?php foreach (\App\Plugins\ForumOverviewPlugin\Enums\OverviewBlock::cases() as $b): ?>
                            <label class="flex items-center gap-3 p-3 rounded-xl border border-dark-border bg-dark-bg/40 hover:bg-dark-bg cursor-pointer transition-all">
                                <input type="checkbox" name="enabled_tabs[]" value="<?= $b->value ?>" <?= in_array($b->value, $settings->enabledTabs, true) ? 'checked' : '' ?> class="rounded text-brand-600 focus:ring-brand-500">
                                <span class="w-6 h-6 rounded-lg bg-brand-600/10 text-brand-400 flex items-center justify-center text-xs">
                                    <i class="fa-solid <?= $b->icon() ?>"></i>
                                </span>
                                <span class="text-xs font-semibold text-white"><?= htmlspecialchars(__($b->labelKey())) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-4 border-t border-dark-border">
                    <div class="space-y-3">
                        <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider">
                            <?= htmlspecialchars(__('plugins.forum_overview.left_column_blocks')) ?>
                        </label>
                        <div class="space-y-2 max-h-60 overflow-y-auto p-2 border border-dark-border rounded-xl bg-dark-bg/30">
                            <?php foreach (\App\Plugins\ForumOverviewPlugin\Enums\OverviewBlock::cases() as $b): ?>
                                <label class="flex items-center gap-2 p-2 rounded-lg hover:bg-dark-bg cursor-pointer text-xs text-white">
                                    <input type="checkbox" name="left_blocks[]" value="<?= $b->value ?>" <?= in_array($b->value, $settings->leftBlocks, true) ? 'checked' : '' ?> class="rounded text-brand-600 focus:ring-brand-500">
                                    <span class="w-5 h-5 rounded flex items-center justify-center text-[10px] text-brand-400 bg-brand-600/10"><i class="fa-solid <?= $b->icon() ?>"></i></span>
                                    <span><?= htmlspecialchars(__($b->labelKey())) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider">
                            <?= htmlspecialchars(__('plugins.forum_overview.right_column_blocks')) ?>
                        </label>
                        <div class="space-y-2 max-h-60 overflow-y-auto p-2 border border-dark-border rounded-xl bg-dark-bg/30">
                            <?php foreach (\App\Plugins\ForumOverviewPlugin\Enums\OverviewBlock::cases() as $b): ?>
                                <label class="flex items-center gap-2 p-2 rounded-lg hover:bg-dark-bg cursor-pointer text-xs text-white">
                                    <input type="checkbox" name="right_blocks[]" value="<?= $b->value ?>" <?= in_array($b->value, $settings->rightBlocks, true) ? 'checked' : '' ?> class="rounded text-brand-600 focus:ring-brand-500">
                                    <span class="w-5 h-5 rounded flex items-center justify-center text-[10px] text-brand-400 bg-brand-600/10"><i class="fa-solid <?= $b->icon() ?>"></i></span>
                                    <span><?= htmlspecialchars(__($b->labelKey())) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                    <div>
                        <label class="block text-xs font-semibold text-dark-muted mb-1">
                            <?= htmlspecialchars(__('plugins.forum_overview.column_ratio')) ?>
                        </label>
                        <select name="column_ratio" class="w-full px-3 py-2 rounded-xl bg-dark-bg border border-dark-border text-white text-sm outline-none focus:border-brand-500">
                            <option value="50_50" <?= $settings->columnRatio->value === '50_50' ? 'selected' : '' ?>><?= htmlspecialchars(__('plugins.forum_overview.ratio_50_50')) ?></option>
                            <option value="60_40" <?= $settings->columnRatio->value === '60_40' ? 'selected' : '' ?>><?= htmlspecialchars(__('plugins.forum_overview.ratio_60_40')) ?></option>
                            <option value="40_60" <?= $settings->columnRatio->value === '40_60' ? 'selected' : '' ?>><?= htmlspecialchars(__('plugins.forum_overview.ratio_40_60')) ?></option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-dark-muted mb-1">
                            <?= htmlspecialchars(__('plugins.forum_overview.mobile_first_column')) ?>
                        </label>
                        <select name="mobile_first_column" class="w-full px-3 py-2 rounded-xl bg-dark-bg border border-dark-border text-white text-sm outline-none focus:border-brand-500">
                            <option value="left" <?= $settings->mobileFirstColumn === 'left' ? 'selected' : '' ?>><?= htmlspecialchars(__('plugins.forum_overview.mobile_left')) ?></option>
                            <option value="right" <?= $settings->mobileFirstColumn === 'right' ? 'selected' : '' ?>><?= htmlspecialchars(__('plugins.forum_overview.mobile_right')) ?></option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-dark-surface/60 backdrop-blur-md rounded-2xl border border-dark-border p-6 shadow-xl space-y-6">
            <h2 class="text-base font-bold text-white flex items-center gap-2 border-b border-dark-border pb-3">
                <i class="fa-solid fa-list-ol text-brand-400"></i>
                <?= htmlspecialchars(__('plugins.forum_overview.section_limits')) ?>
            </h2>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
                <?php foreach (\App\Plugins\ForumOverviewPlugin\Enums\OverviewBlock::cases() as $b): ?>
                    <div>
                        <label class="block text-xs font-medium text-dark-muted mb-1 truncate" title="<?= htmlspecialchars(__($b->labelKey())) ?>">
                            <?= htmlspecialchars(__($b->labelKey())) ?>
                        </label>
                        <input type="number" min="1" max="20" name="per_block_limits[<?= $b->value ?>]" value="<?= $settings->getLimitForBlock($b->value) ?>" class="w-full px-3 py-2 rounded-xl bg-dark-bg border border-dark-border text-white text-sm focus:border-brand-500 outline-none">
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="bg-dark-surface/60 backdrop-blur-md rounded-2xl border border-dark-border p-6 shadow-xl space-y-6">
            <h2 class="text-base font-bold text-white flex items-center gap-2 border-b border-dark-border pb-3">
                <i class="fa-solid fa-eye text-brand-400"></i>
                <?= htmlspecialchars(__('plugins.forum_overview.section_display')) ?>
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <label class="flex items-center gap-3 p-3 rounded-xl border border-dark-border bg-dark-bg/30 cursor-pointer">
                    <input type="checkbox" name="show_avatars" value="1" <?= $settings->showAvatars ? 'checked' : '' ?> class="rounded text-brand-600 focus:ring-brand-500">
                    <span class="text-xs font-semibold text-white"><?= htmlspecialchars(__('plugins.forum_overview.show_avatars')) ?></span>
                </label>
                <label class="flex items-center gap-3 p-3 rounded-xl border border-dark-border bg-dark-bg/30 cursor-pointer">
                    <input type="checkbox" name="show_author" value="1" <?= $settings->showAuthor ? 'checked' : '' ?> class="rounded text-brand-600 focus:ring-brand-500">
                    <span class="text-xs font-semibold text-white"><?= htmlspecialchars(__('plugins.forum_overview.show_author')) ?></span>
                </label>
                <label class="flex items-center gap-3 p-3 rounded-xl border border-dark-border bg-dark-bg/30 cursor-pointer">
                    <input type="checkbox" name="show_category" value="1" <?= $settings->showCategory ? 'checked' : '' ?> class="rounded text-brand-600 focus:ring-brand-500">
                    <span class="text-xs font-semibold text-white"><?= htmlspecialchars(__('plugins.forum_overview.show_category')) ?></span>
                </label>
                <label class="flex items-center gap-3 p-3 rounded-xl border border-dark-border bg-dark-bg/30 cursor-pointer">
                    <input type="checkbox" name="show_date" value="1" <?= $settings->showDate ? 'checked' : '' ?> class="rounded text-brand-600 focus:ring-brand-500">
                    <span class="text-xs font-semibold text-white"><?= htmlspecialchars(__('plugins.forum_overview.show_date')) ?></span>
                </label>
                <label class="flex items-center gap-3 p-3 rounded-xl border border-dark-border bg-dark-bg/30 cursor-pointer">
                    <input type="checkbox" name="show_views" value="1" <?= $settings->showViews ? 'checked' : '' ?> class="rounded text-brand-600 focus:ring-brand-500">
                    <span class="text-xs font-semibold text-white"><?= htmlspecialchars(__('plugins.forum_overview.show_views')) ?></span>
                </label>
                <label class="flex items-center gap-3 p-3 rounded-xl border border-dark-border bg-dark-bg/30 cursor-pointer">
                    <input type="checkbox" name="show_replies" value="1" <?= $settings->showReplies ? 'checked' : '' ?> class="rounded text-brand-600 focus:ring-brand-500">
                    <span class="text-xs font-semibold text-white"><?= htmlspecialchars(__('plugins.forum_overview.show_replies')) ?></span>
                </label>
                <label class="flex items-center gap-3 p-3 rounded-xl border border-dark-border bg-dark-bg/30 cursor-pointer">
                    <input type="checkbox" name="show_excerpt" value="1" <?= $settings->showExcerpt ? 'checked' : '' ?> class="rounded text-brand-600 focus:ring-brand-500">
                    <span class="text-xs font-semibold text-white"><?= htmlspecialchars(__('plugins.forum_overview.show_excerpt')) ?></span>
                </label>
                <label class="flex items-center gap-3 p-3 rounded-xl border border-dark-border bg-dark-bg/30 cursor-pointer">
                    <input type="checkbox" name="hide_empty_blocks" value="1" <?= $settings->hideEmptyBlocks ? 'checked' : '' ?> class="rounded text-brand-600 focus:ring-brand-500">
                    <span class="text-xs font-semibold text-white"><?= htmlspecialchars(__('plugins.forum_overview.hide_empty_blocks')) ?></span>
                </label>
                <label class="flex items-center gap-3 p-3 rounded-xl border border-dark-border bg-dark-bg/30 cursor-pointer">
                    <input type="checkbox" name="show_icons" value="1" <?= $settings->showIcons ? 'checked' : '' ?> class="rounded text-brand-600 focus:ring-brand-500">
                    <span class="text-xs font-semibold text-white"><?= htmlspecialchars(__('plugins.forum_overview.show_icons')) ?></span>
                </label>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                <div>
                    <label class="block text-xs font-semibold text-dark-muted mb-1">
                        <?= htmlspecialchars(__('plugins.forum_overview.density')) ?>
                    </label>
                    <select name="density" class="w-full px-3 py-2 rounded-xl bg-dark-bg border border-dark-border text-white text-sm outline-none focus:border-brand-500">
                        <option value="comfortable" <?= $settings->density->value === 'comfortable' ? 'selected' : '' ?>><?= htmlspecialchars(__('plugins.forum_overview.density_comfortable')) ?></option>
                        <option value="compact" <?= $settings->density->value === 'compact' ? 'selected' : '' ?>><?= htmlspecialchars(__('plugins.forum_overview.density_compact')) ?></option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-dark-muted mb-1">
                        <?= htmlspecialchars(__('plugins.forum_overview.avatar_size')) ?>
                    </label>
                    <select name="avatar_size" class="w-full px-3 py-2 rounded-xl bg-dark-bg border border-dark-border text-white text-sm outline-none focus:border-brand-500">
                        <option value="xs" <?= $settings->avatarSize === 'xs' ? 'selected' : '' ?>><?= htmlspecialchars(__('plugins.forum_overview.avatar_size_xs')) ?></option>
                        <option value="sm" <?= $settings->avatarSize === 'sm' ? 'selected' : '' ?>><?= htmlspecialchars(__('plugins.forum_overview.avatar_size_sm')) ?></option>
                        <option value="md" <?= $settings->avatarSize === 'md' ? 'selected' : '' ?>><?= htmlspecialchars(__('plugins.forum_overview.avatar_size_md')) ?></option>
                        <option value="lg" <?= $settings->avatarSize === 'lg' ? 'selected' : '' ?>><?= htmlspecialchars(__('plugins.forum_overview.avatar_size_lg')) ?></option>
                    </select>
                </div>
            </div>
        </div>

        <div class="bg-dark-surface/60 backdrop-blur-md rounded-2xl border border-dark-border p-6 shadow-xl space-y-6">
            <h2 class="text-base font-bold text-white flex items-center gap-2 border-b border-dark-border pb-3">
                <i class="fa-solid fa-filter text-brand-400"></i>
                <?= htmlspecialchars(__('plugins.forum_overview.section_filters')) ?>
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-xs font-semibold text-dark-muted mb-1">
                        <?= htmlspecialchars(__('plugins.forum_overview.category_filter_mode')) ?>
                    </label>
                    <select name="category_filter_mode" class="w-full px-3 py-2 rounded-xl bg-dark-bg border border-dark-border text-white text-sm outline-none focus:border-brand-500 mb-3">
                        <option value="all" <?= $settings->categoryFilterMode === 'all' ? 'selected' : '' ?>><?= htmlspecialchars(__('plugins.forum_overview.filter_all')) ?></option>
                        <option value="whitelist" <?= $settings->categoryFilterMode === 'whitelist' ? 'selected' : '' ?>><?= htmlspecialchars(__('plugins.forum_overview.filter_whitelist')) ?></option>
                        <option value="blacklist" <?= $settings->categoryFilterMode === 'blacklist' ? 'selected' : '' ?>><?= htmlspecialchars(__('plugins.forum_overview.filter_blacklist')) ?></option>
                    </select>
                    <label class="block text-xs font-semibold text-dark-muted mb-1">
                        <?= htmlspecialchars(__('plugins.forum_overview.select_categories')) ?>
                    </label>
                    <select name="category_filter_ids[]" multiple class="w-full h-32 px-3 py-2 rounded-xl bg-dark-bg border border-dark-border text-white text-xs outline-none focus:border-brand-500">
                        <?php foreach ($categories as $cat): ?>
                            <?php $cid = (int)($cat->id ?? $cat['id'] ?? 0);
                            $cname = localized_value($cat->name ?? ($cat['name'] ?? '')); ?>
                            <option value="<?= $cid ?>" <?= in_array($cid, $settings->categoryFilterIds, true) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cname) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-dark-muted mb-1">
                            <?= htmlspecialchars(__('plugins.forum_overview.popularity_period_days')) ?>
                        </label>
                        <input type="number" min="1" max="365" name="popularity_period_days" value="<?= $settings->popularityPeriodDays ?>" class="w-full px-3 py-2 rounded-xl bg-dark-bg border border-dark-border text-white text-sm outline-none focus:border-brand-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-dark-muted mb-1">
                            <?= htmlspecialchars(__('plugins.forum_overview.online_window_minutes')) ?>
                        </label>
                        <input type="number" min="1" max="1440" name="online_window_minutes" value="<?= $settings->onlineWindowMinutes ?>" class="w-full px-3 py-2 rounded-xl bg-dark-bg border border-dark-border text-white text-sm outline-none focus:border-brand-500">
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-dark-surface/60 backdrop-blur-md rounded-2xl border border-dark-border p-6 shadow-xl space-y-6">
            <h2 class="text-base font-bold text-white flex items-center gap-2 border-b border-dark-border pb-3">
                <i class="fa-solid fa-bolt text-brand-400"></i>
                <?= htmlspecialchars(__('plugins.forum_overview.section_performance')) ?>
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-dark-muted mb-1">
                        <?= htmlspecialchars(__('plugins.forum_overview.cache_ttl_seconds')) ?>
                    </label>
                    <input type="number" min="0" max="86400" name="cache_ttl_seconds" value="<?= $settings->cacheTtlSeconds ?>" class="w-full px-3 py-2 rounded-xl bg-dark-bg border border-dark-border text-white text-sm outline-none focus:border-brand-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-dark-muted mb-1">
                        <?= htmlspecialchars(__('plugins.forum_overview.auto_refresh_enabled')) ?>
                    </label>
                    <label class="flex items-center gap-3 pt-2 cursor-pointer">
                        <input type="checkbox" name="auto_refresh_enabled" value="1" <?= $settings->autoRefreshEnabled ? 'checked' : '' ?> class="rounded text-brand-600 focus:ring-brand-500">
                        <span class="text-sm font-semibold text-white"><?= htmlspecialchars(__('plugins.forum_overview.auto_refresh_enabled')) ?></span>
                    </label>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-dark-muted mb-1">
                        <?= htmlspecialchars(__('plugins.forum_overview.auto_refresh_interval_seconds')) ?>
                    </label>
                    <input type="number" min="30" max="3600" name="auto_refresh_interval_seconds" value="<?= $settings->autoRefreshIntervalSeconds ?>" class="w-full px-3 py-2 rounded-xl bg-dark-bg border border-dark-border text-white text-sm outline-none focus:border-brand-500">
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-4 pt-4">
            <button type="submit" class="px-6 py-2.5 rounded-xl text-sm font-bold bg-brand-600 hover:bg-brand-500 text-white shadow-lg shadow-brand-600/30 transition-all flex items-center gap-2 cursor-pointer">
                <i class="fa-solid fa-floppy-disk"></i>
                <?= htmlspecialchars(__('plugins.forum_overview.save_settings')) ?>
            </button>
        </div>
    </form>

    <div class="bg-dark-surface/60 backdrop-blur-md rounded-2xl border border-dark-border p-6 shadow-xl space-y-4">
        <div class="border-b border-dark-border pb-3">
            <h2 class="text-base font-bold text-white flex items-center gap-2">
                <i class="fa-solid fa-magnifying-glass-chart text-brand-400"></i>
                <?= htmlspecialchars(__('plugins.forum_overview.preview')) ?>
            </h2>
            <p class="text-xs text-dark-muted mt-0.5">
                <?= htmlspecialchars(__('plugins.forum_overview.preview_subtitle')) ?>
            </p>
        </div>
        <div class="p-4 rounded-xl border border-dark-border/50 bg-black/20">
            <?= $previewHtml ?>
        </div>
    </div>
</div>
