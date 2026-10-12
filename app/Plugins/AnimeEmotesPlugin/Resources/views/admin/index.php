<?php

declare(strict_types=1);

$emotes = $emotes ?? [];
$categories = $categories ?? [];
$totalEmotes = (int)($totalEmotes ?? 0);
?>
<div class="admin-page-container flex flex-col gap-6">
    <div class="flex items-center justify-between flex-wrap gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-wand-magic-sparkles text-pink-400"></i>
                <span><?= sanitize((string)__('anime_emotes.admin_title')) ?></span>
            </h1>
            <p class="text-xs text-muted mt-1"><?= sanitize((string)__('anime_emotes.admin_desc')) ?></p>
        </div>
        <div class="flex items-center gap-3">
            <a href="<?= sanitize(route('admin.anime_emotes.categories')) ?>" class="btn btn--outline btn--sm">
                <i class="fa-solid fa-tags text-xs mr-1.5"></i>
                <span><?= sanitize((string)__('anime_emotes.categories_title')) ?></span>
            </a>
            <a href="<?= sanitize(route('admin.anime_emotes.create')) ?>" class="btn btn--primary btn--sm">
                <i class="fa-solid fa-plus text-xs mr-1.5"></i>
                <span><?= sanitize((string)__('anime_emotes.add_new')) ?></span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="card p-4 rounded-xl border border-white/10 bg-surface-elevated flex items-center justify-between">
            <div>
                <span class="text-xs text-muted block"><?= sanitize((string)__('anime_emotes.total_emotes')) ?></span>
                <span class="text-2xl font-bold text-white"><?= $totalEmotes ?></span>
            </div>
            <div class="w-10 h-10 rounded-lg bg-pink-500/10 text-pink-400 flex items-center justify-center text-lg">
                <i class="fa-solid fa-icons"></i>
            </div>
        </div>
        <div class="card p-4 rounded-xl border border-white/10 bg-surface-elevated flex items-center justify-between">
            <div>
                <span class="text-xs text-muted block"><?= sanitize((string)__('anime_emotes.total_categories')) ?></span>
                <span class="text-2xl font-bold text-white"><?= count($categories) ?></span>
            </div>
            <div class="w-10 h-10 rounded-lg bg-purple-500/10 text-purple-400 flex items-center justify-center text-lg">
                <i class="fa-solid fa-folder"></i>
            </div>
        </div>
        <div class="card p-4 rounded-xl border border-white/10 bg-surface-elevated flex items-center justify-between">
            <div>
                <span class="text-xs text-muted block"><?= sanitize((string)__('anime_emotes.status')) ?></span>
                <span class="text-sm font-semibold text-emerald-400 flex items-center gap-1.5 mt-1">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    <?= sanitize((string)__('anime_emotes.active_status')) ?>
                </span>
            </div>
            <div class="w-10 h-10 rounded-lg bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-lg">
                <i class="fa-solid fa-check-double"></i>
            </div>
        </div>
    </div>

    <div class="card p-0 rounded-2xl border border-white/10 bg-surface-elevated overflow-hidden">
        <div class="p-4 border-b border-white/10 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-white m-0"><?= sanitize((string)__('anime_emotes.emotes_list')) ?></h3>
            <span class="text-xs text-muted"><?= count($emotes) ?> <?= sanitize((string)__('anime_emotes.items')) ?></span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-white/10 bg-white/[0.02] text-muted">
                        <th scope="col" class="py-3 px-4"><?= sanitize((string)__('anime_emotes.preview')) ?></th>
                        <th scope="col" class="py-3 px-4"><?= sanitize((string)__('anime_emotes.code')) ?></th>
                        <th scope="col" class="py-3 px-4"><?= sanitize((string)__('anime_emotes.name')) ?></th>
                        <th scope="col" class="py-3 px-4"><?= sanitize((string)__('anime_emotes.type')) ?></th>
                        <th scope="col" class="py-3 px-4"><?= sanitize((string)__('anime_emotes.category')) ?></th>
                        <th scope="col" class="py-3 px-4 text-center"><?= sanitize((string)__('anime_emotes.status')) ?></th>
                        <th scope="col" class="py-3 px-4 text-right"><?= sanitize((string)__('anime_emotes.actions')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    <?php if (empty($emotes)): ?>
                        <tr>
                            <td colspan="7" class="py-12 text-center text-muted">
                                <i class="fa-regular fa-face-smile text-2xl block mb-2 opacity-40"></i>
                                <?= sanitize((string)__('anime_emotes.no_emotes_found')) ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($emotes as $emote): ?>
                            <tr class="hover:bg-white/[0.02] transition-colors">
                                <td class="py-3 px-4">
                                    <div class="w-10 h-10 rounded-lg bg-surface border border-white/10 flex items-center justify-center p-1">
                                        <img src="<?= sanitize($emote->thumbnailUrl ?? $emote->url) ?>" alt="<?= sanitize($emote->name) ?>" class="max-w-full max-h-full object-contain" loading="lazy" />
                                    </div>
                                </td>
                                <td class="py-3 px-4 font-mono font-semibold text-pink-300">
                                    <?= sanitize($emote->code) ?>
                                </td>
                                <td class="py-3 px-4 text-white font-medium">
                                    <?= sanitize($emote->name) ?>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-white/10 text-white">
                                        <?= sanitize(strtoupper($emote->type)) ?>
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-muted">
                                    <?= $emote->categoryId ? sanitize((string)$emote->categoryId) : '-' ?>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <?php if ($emote->isActive): ?>
                                        <span class="px-2 py-0.5 rounded text-[10px] bg-emerald-500/15 text-emerald-400 border border-emerald-500/20 font-bold"><?= sanitize((string)__('anime_emotes.active')) ?></span>
                                    <?php else: ?>
                                        <span class="px-2 py-0.5 rounded text-[10px] bg-rose-500/15 text-rose-400 border border-rose-500/20 font-bold"><?= sanitize((string)__('anime_emotes.inactive')) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="<?= sanitize(route('admin.anime_emotes.edit', ['id' => $emote->id])) ?>" class="btn btn--ghost btn--xs" title="<?= sanitize((string)__('anime_emotes.edit')) ?>">
                                            <i class="fa-solid fa-pen-to-square text-xs"></i>
                                        </a>
                                        <form action="<?= sanitize(route('admin.anime_emotes.delete', ['id' => $emote->id])) ?>" method="POST" class="inline" data-confirm="<?= sanitize((string)__('anime_emotes.delete_confirm_title')) ?>" <?= confirmation_dataset(route('admin.anime_emotes.delete', ['id' => $emote->id]), 'DELETE') ?>>
                                            <button type="submit" class="btn btn--ghost btn--xs text-danger hover:text-red-400" title="<?= sanitize((string)__('anime_emotes.delete')) ?>">
                                                <i class="fa-solid fa-trash-can text-xs"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
