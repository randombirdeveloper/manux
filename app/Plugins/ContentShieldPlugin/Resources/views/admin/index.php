<?php

declare(strict_types=1);

$stats = $stats ?? ['total' => 0, 'pending' => 0, 'confirmed' => 0, 'dismissed' => 0];
$incidents = $incidents ?? [];
$rulesCount = (int)($rulesCount ?? 0);
$categoriesCount = (int)($categoriesCount ?? 0);
?>
<div class="admin-page-container flex flex-col gap-6">
    <div class="flex items-center justify-between flex-wrap gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-shield-halved text-rose-500"></i>
                <span><?= sanitize((string)__('content_shield.admin_title')) ?></span>
            </h1>
            <p class="text-xs text-muted mt-1"><?= sanitize((string)__('content_shield.admin_desc')) ?></p>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="<?= sanitize(route('admin.content_shield.sandbox')) ?>" class="btn btn--outline btn--sm">
                <i class="fa-solid fa-flask-vial text-xs mr-1.5 text-amber-400"></i>
                <span><?= sanitize((string)__('content_shield.sandbox_btn')) ?></span>
            </a>
            <a href="<?= sanitize(route('admin.content_shield.whitelist')) ?>" class="btn btn--outline btn--sm">
                <i class="fa-solid fa-list-check text-xs mr-1.5 text-blue-400"></i>
                <span><?= sanitize((string)__('content_shield.whitelist_title')) ?></span>
            </a>
            <a href="<?= sanitize(route('admin.content_shield.rules')) ?>" class="btn btn--primary btn--sm">
                <i class="fa-solid fa-scale-balanced text-xs mr-1.5"></i>
                <span><?= sanitize((string)__('content_shield.rules_title')) ?></span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div class="card p-4 rounded-xl border border-white/10 bg-surface-elevated flex items-center justify-between">
            <div>
                <span class="text-xs text-muted block"><?= sanitize((string)__('content_shield.stat_pending')) ?></span>
                <span class="text-2xl font-bold text-amber-400"><?= (int)($stats['pending'] ?? 0) ?></span>
            </div>
            <div class="w-10 h-10 rounded-lg bg-amber-500/10 text-amber-400 flex items-center justify-center text-lg">
                <i class="fa-solid fa-clock"></i>
            </div>
        </div>
        <div class="card p-4 rounded-xl border border-white/10 bg-surface-elevated flex items-center justify-between">
            <div>
                <span class="text-xs text-muted block"><?= sanitize((string)__('content_shield.stat_confirmed')) ?></span>
                <span class="text-2xl font-bold text-rose-400"><?= (int)($stats['confirmed'] ?? 0) ?></span>
            </div>
            <div class="w-10 h-10 rounded-lg bg-rose-500/10 text-rose-400 flex items-center justify-center text-lg">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
        </div>
        <div class="card p-4 rounded-xl border border-white/10 bg-surface-elevated flex items-center justify-between">
            <div>
                <span class="text-xs text-muted block"><?= sanitize((string)__('content_shield.stat_dismissed')) ?></span>
                <span class="text-2xl font-bold text-slate-300"><?= (int)($stats['dismissed'] ?? 0) ?></span>
            </div>
            <div class="w-10 h-10 rounded-lg bg-white/5 text-muted flex items-center justify-center text-lg">
                <i class="fa-solid fa-ban"></i>
            </div>
        </div>
        <div class="card p-4 rounded-xl border border-white/10 bg-surface-elevated flex items-center justify-between">
            <div>
                <span class="text-xs text-muted block"><?= sanitize((string)__('content_shield.total_rules')) ?></span>
                <span class="text-2xl font-bold text-emerald-400"><?= $rulesCount ?></span>
            </div>
            <div class="w-10 h-10 rounded-lg bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-lg">
                <i class="fa-solid fa-shield"></i>
            </div>
        </div>
    </div>

    <div class="card p-0 rounded-2xl border border-white/10 bg-surface-elevated overflow-hidden">
        <div class="p-4 border-b border-white/10 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-white m-0 flex items-center gap-2">
                <i class="fa-solid fa-bell text-rose-400 text-xs"></i>
                <span><?= sanitize((string)__('content_shield.incidents_title')) ?></span>
            </h3>
            <span class="text-xs text-muted"><?= count($incidents) ?> <?= sanitize((string)__('content_shield.records')) ?></span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-white/10 bg-white/[0.02] text-muted">
                        <th scope="col" class="py-3 px-4"><?= sanitize((string)__('content_shield.id')) ?></th>
                        <th scope="col" class="py-3 px-4"><?= sanitize((string)__('content_shield.type')) ?></th>
                        <th scope="col" class="py-3 px-4"><?= sanitize((string)__('content_shield.matched_word')) ?></th>
                        <th scope="col" class="py-3 px-4"><?= sanitize((string)__('content_shield.original_snippet')) ?></th>
                        <th scope="col" class="py-3 px-4"><?= sanitize((string)__('content_shield.action_taken')) ?></th>
                        <th scope="col" class="py-3 px-4"><?= sanitize((string)__('content_shield.status')) ?></th>
                        <th scope="col" class="py-3 px-4"><?= sanitize((string)__('content_shield.date')) ?></th>
                        <th scope="col" class="py-3 px-4 text-right"><?= sanitize((string)__('content_shield.actions')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    <?php if (empty($incidents)): ?>
                        <tr>
                            <td colspan="8" class="py-12 text-center text-muted">
                                <i class="fa-solid fa-shield-cat text-2xl block mb-2 opacity-40"></i>
                                <?= sanitize((string)__('content_shield.no_incidents')) ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($incidents as $inc): ?>
                            <tr class="hover:bg-white/[0.02] transition-colors">
                                <td class="py-3 px-4 text-muted font-mono"><?= $inc->id ?></td>
                                <td class="py-3 px-4">
                                    <span class="px-2 py-0.5 rounded text-[10px] bg-white/10 text-white font-mono"><?= sanitize($inc->contentType) ?> #<?= $inc->contentId ?></span>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="font-mono text-rose-400 font-bold bg-rose-500/10 px-2 py-0.5 rounded border border-rose-500/20">
                                        <?= sanitize($inc->matchedWord) ?>
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-muted max-w-xs truncate" title="<?= sanitize($inc->originalSnippet) ?>">
                                    <?= sanitize($inc->originalSnippet) ?>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="text-[11px] text-muted"><?= sanitize($inc->actionTaken) ?></span>
                                </td>
                                <td class="py-3 px-4">
                                    <?php if ($inc->status === 'pending'): ?>
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-500/15 text-amber-400 border border-amber-500/30"><?= sanitize((string)__('content_shield.status_pending')) ?></span>
                                    <?php elseif ($inc->status === 'confirmed'): ?>
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-500/15 text-rose-400 border border-rose-500/30"><?= sanitize((string)__('content_shield.status_confirmed')) ?></span>
                                    <?php else: ?>
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-500/15 text-slate-400 border border-slate-500/30"><?= sanitize((string)__('content_shield.status_dismissed')) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-4 text-muted font-mono text-[11px]"><?= sanitize(substr($inc->createdAt, 0, 16)) ?></td>
                                <td class="py-3 px-4 text-right">
                                    <?php if ($inc->status === 'pending'): ?>
                                        <div class="inline-flex items-center gap-1.5">
                                            <form action="<?= sanitize(route('admin.content_shield.incidents.confirm', ['id' => $inc->id])) ?>" method="POST" class="inline">
                                                <button type="submit" class="btn btn--ghost btn--xs text-rose-400" title="<?= sanitize((string)__('content_shield.confirm_incident')) ?>">
                                                    <i class="fa-solid fa-check text-xs"></i>
                                                </button>
                                            </form>
                                            <form action="<?= sanitize(route('admin.content_shield.incidents.dismiss', ['id' => $inc->id])) ?>" method="POST" class="inline">
                                                <button type="submit" class="btn btn--ghost btn--xs text-muted" title="<?= sanitize((string)__('content_shield.dismiss_incident')) ?>">
                                                    <i class="fa-solid fa-xmark text-xs"></i>
                                                </button>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
