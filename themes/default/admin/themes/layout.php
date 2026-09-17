<?php

declare(strict_types=1);

$currentMode = $currentMode ?? 'classic';
$currentVersion = (int)($currentVersion ?? 1);
$activeTheme = (string)($activeTheme ?? 'default');
$tenantId = (string)($tenantId ?? 'default');
$hasCustomHeader = !empty($hasCustomHeader);
$csrfToken = function_exists('csrf_token') ? csrf_token() : '';
?>

<div class="space-y-6 max-w-5xl mx-auto">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-table-columns text-brand-600"></i>
                <span><?= sanitize((string)__('theme.layout_selector.title')) ?></span>
            </h1>
            <p class="text-xs text-dark-muted mt-1 mb-0">
                <?= sanitize((string)__('theme.layout_selector.description')) ?>
                <span class="ml-2 font-mono text-xs px-2 py-0.5 rounded bg-dark-surface border border-dark-border text-dark-text"><?= sanitize($activeTheme) ?> (<?= sanitize($tenantId) ?>)</span>
            </p>
        </div>
        <div class="flex items-center gap-3">
            <a href="<?= route('admin.themes') ?>" class="bg-dark-surface hover:bg-dark-elevated text-dark-muted hover:text-white text-xs font-semibold px-4 py-2 rounded-lg border border-dark-border transition-all flex items-center gap-2 no-underline">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= sanitize((string)__('admin.common.back')) ?></span>
            </a>
        </div>
    </div>

    <?php if ($hasCustomHeader): ?>
        <div class="p-4 rounded-xl bg-blue-500/10 border border-blue-500/20 text-blue-400 text-xs flex items-center gap-3">
            <i class="fa-solid fa-circle-info text-base flex-shrink-0"></i>
            <span><?= sanitize((string)__('theme.layout_selector.custom_header_note')) ?></span>
        </div>
    <?php endif; ?>

    <form action="<?= route('admin.themes.layout.update') ?>" method="POST" class="space-y-6">
        <input type="hidden" name="csrf_token" value="<?= sanitize($csrfToken) ?>" />
        <input type="hidden" name="expected_version" value="<?= $currentVersion ?>" />

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <label class="cursor-pointer block">
                <input type="radio" name="mode" value="classic" class="sr-only peer" <?= $currentMode === 'classic' ? 'checked' : '' ?> />
                <div class="h-full bg-dark-surface rounded-xl border-2 border-dark-border peer-checked:border-brand-600 peer-checked:ring-2 peer-checked:ring-brand-600/20 p-5 transition-all flex flex-col justify-between hover:border-dark-hover">
                    <div>
                        <div class="flex items-center justify-between gap-3 mb-4">
                            <span class="font-bold text-white text-base flex items-center gap-2">
                                <i class="fa-solid fa-window-maximize text-brand-500"></i>
                                <?= sanitize((string)__('theme.layout_selector.classic_title')) ?>
                            </span>
                            <?php if ($currentMode === 'classic'): ?>
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400 uppercase">
                                    <?= sanitize((string)__('theme.layout_selector.active_badge')) ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="bg-dark-bg rounded-lg border border-dark-border p-3 mb-4 space-y-2">
                            <div class="h-6 rounded bg-dark-elevated border border-dark-border flex items-center px-2">
                                <div class="w-12 h-2 rounded bg-brand-600/40"></div>
                            </div>
                            <div class="grid grid-cols-12 gap-2 h-24">
                                <div class="col-span-8 rounded bg-dark-elevated/60 border border-dark-border/50 p-2 space-y-1.5">
                                    <div class="w-full h-2 rounded bg-dark-border"></div>
                                    <div class="w-3/4 h-2 rounded bg-dark-border/60"></div>
                                    <div class="w-1/2 h-2 rounded bg-dark-border/40"></div>
                                </div>
                                <div class="col-span-4 rounded bg-dark-elevated/40 border border-dark-border/40 p-2 space-y-1.5">
                                    <div class="w-full h-2 rounded bg-dark-border/80"></div>
                                    <div class="w-full h-2 rounded bg-dark-border/50"></div>
                                </div>
                            </div>
                        </div>

                        <p class="text-xs text-dark-muted leading-relaxed m-0">
                            <?= sanitize((string)__('theme.layout_selector.classic_desc')) ?>
                        </p>
                    </div>

                    <div class="mt-4 pt-3 border-t border-dark-border/60 flex items-center justify-between text-xs text-dark-muted">
                        <div class="flex items-center gap-2">
                            <span><?= sanitize((string)__('theme.layout_selector.current_selection')) ?></span>
                            <span class="font-semibold text-white"><?= $currentMode === 'classic' ? sanitize((string)__('theme.layout_selector.active_badge')) : '' ?></span>
                        </div>
                        <a href="<?= route('admin.themes.layout.preview') ?>?mode=classic" target="_blank" class="text-brand-400 hover:text-brand-300 text-xs flex items-center gap-1.5 no-underline">
                            <i class="fa-solid fa-eye"></i>
                            <span><?= sanitize((string)__('theme.layout_selector.preview_live')) ?></span>
                        </a>
                    </div>
                </div>
            </label>

            <label class="cursor-pointer block">
                <input type="radio" name="mode" value="sidebar" class="sr-only peer" <?= $currentMode === 'sidebar' ? 'checked' : '' ?> />
                <div class="h-full bg-dark-surface rounded-xl border-2 border-dark-border peer-checked:border-brand-600 peer-checked:ring-2 peer-checked:ring-brand-600/20 p-5 transition-all flex flex-col justify-between hover:border-dark-hover">
                    <div>
                        <div class="flex items-center justify-between gap-3 mb-4">
                            <span class="font-bold text-white text-base flex items-center gap-2">
                                <i class="fa-solid fa-bars-staggered text-brand-500"></i>
                                <?= sanitize((string)__('theme.layout_selector.sidebar_title')) ?>
                            </span>
                            <?php if ($currentMode === 'sidebar'): ?>
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400 uppercase">
                                    <?= sanitize((string)__('theme.layout_selector.active_badge')) ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="bg-dark-bg rounded-lg border border-dark-border p-3 mb-4 space-y-2">
                            <div class="h-4 rounded bg-dark-elevated border border-dark-border flex items-center px-2">
                                <div class="w-8 h-1.5 rounded bg-brand-600/50"></div>
                            </div>
                            <div class="grid grid-cols-12 gap-2 h-26">
                                <div class="col-span-3 rounded bg-dark-elevated/70 border border-dark-border p-1.5 space-y-1">
                                    <div class="w-full h-1.5 rounded bg-dark-border"></div>
                                    <div class="w-3/4 h-1.5 rounded bg-dark-border/70"></div>
                                    <div class="w-full h-1.5 rounded bg-dark-border/50"></div>
                                </div>
                                <div class="col-span-9 rounded bg-dark-elevated/50 border border-dark-border/40 p-2 space-y-1.5">
                                    <div class="w-full h-2 rounded bg-dark-border"></div>
                                    <div class="w-5/6 h-2 rounded bg-dark-border/60"></div>
                                    <div class="w-full h-4 rounded bg-dark-elevated/80 border border-dark-border/30 mt-2"></div>
                                </div>
                            </div>
                        </div>

                        <p class="text-xs text-dark-muted leading-relaxed m-0">
                            <?= sanitize((string)__('theme.layout_selector.sidebar_desc')) ?>
                        </p>
                    </div>

                    <div class="mt-4 pt-3 border-t border-dark-border/60 flex items-center justify-between text-xs text-dark-muted">
                        <div class="flex items-center gap-2">
                            <span><?= sanitize((string)__('theme.layout_selector.current_selection')) ?></span>
                            <span class="font-semibold text-white"><?= $currentMode === 'sidebar' ? sanitize((string)__('theme.layout_selector.active_badge')) : '' ?></span>
                        </div>
                        <a href="<?= route('admin.themes.layout.preview') ?>?mode=sidebar" target="_blank" class="text-brand-400 hover:text-brand-300 text-xs flex items-center gap-1.5 no-underline">
                            <i class="fa-solid fa-eye"></i>
                            <span><?= sanitize((string)__('theme.layout_selector.preview_live')) ?></span>
                        </a>
                    </div>
                </div>
            </label>
        </div>

        <div class="flex items-center justify-end gap-3 pt-4 border-t border-dark-border">
            <a href="<?= route('admin.themes.layout') ?>" class="bg-dark-bg hover:bg-dark-hover text-dark-muted hover:text-white text-xs font-semibold px-4 py-2.5 rounded-lg border border-dark-border transition-all no-underline">
                <?= sanitize((string)__('theme.layout_selector.reset_btn')) ?>
            </a>
            <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white text-xs font-semibold px-6 py-2.5 rounded-lg shadow-lg shadow-brand-600/20 transition-all cursor-pointer flex items-center gap-2">
                <i class="fa-solid fa-check"></i>
                <span><?= sanitize((string)__('theme.layout_selector.save_btn')) ?></span>
            </button>
        </div>
    </form>

    <?php if (!empty($revisions) && is_array($revisions)): ?>
        <div class="bg-dark-surface rounded-xl border border-dark-border p-5 space-y-4">
            <div>
                <h2 class="text-sm font-bold text-white flex items-center gap-2 m-0">
                    <i class="fa-solid fa-clock-rotate-left text-brand-500"></i>
                    <span><?= sanitize((string)__('theme.layout_selector.revisions_title')) ?></span>
                </h2>
                <p class="text-xs text-dark-muted mt-1 mb-0">
                    <?= sanitize((string)__('theme.layout_selector.revisions_desc')) ?>
                </p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-dark-text">
                    <thead>
                        <tr class="border-b border-dark-border text-dark-muted font-semibold">
                            <th class="pb-2"><?= sanitize((string)__('theme.layout_selector.version_col')) ?></th>
                            <th class="pb-2"><?= sanitize((string)__('theme.layout_selector.mode_col')) ?></th>
                            <th class="pb-2"><?= sanitize((string)__('theme.layout_selector.date_col')) ?></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-dark-border/40">
                        <?php foreach ($revisions as $rev): ?>
                            <tr>
                                <td class="py-2.5 font-mono font-bold text-white"><?= 'v' . (int)$rev->version ?></td>
                                <td class="py-2.5">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase <?= $rev->mode === 'sidebar' ? 'bg-indigo-500/15 text-indigo-400' : 'bg-brand-500/15 text-brand-400' ?>">
                                        <?= sanitize($rev->mode === 'sidebar' ? (string)__('theme.layout_selector.sidebar_title') : (string)__('theme.layout_selector.classic_title')) ?>
                                    </span>
                                </td>
                                <td class="py-2.5 text-dark-muted"><?= sanitize($rev->created_at) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>
