<?php

declare(strict_types=1);

$rules = $rules ?? [];
$categories = $categories ?? [];
?>
<div class="admin-page-container flex flex-col gap-6">
    <div class="flex items-center justify-between flex-wrap gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-scale-balanced text-rose-500"></i>
                <span><?= sanitize((string)__('content_shield.rules_title')) ?></span>
            </h1>
            <p class="text-xs text-muted mt-1"><?= sanitize((string)__('content_shield.rules_desc')) ?></p>
        </div>
        <a href="<?= sanitize(route('admin.content_shield.index')) ?>" class="btn btn--outline btn--sm">
            <i class="fa-solid fa-arrow-left text-xs mr-1.5"></i>
            <span><?= sanitize((string)__('content_shield.back_to_dashboard')) ?></span>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-1">
            <form action="<?= sanitize(route('admin.content_shield.rules.store')) ?>" method="POST" class="card p-5 rounded-2xl border border-white/10 bg-surface-elevated flex flex-col gap-4">
                <h3 class="text-sm font-semibold text-white m-0 flex items-center gap-2">
                    <i class="fa-solid fa-plus text-xs text-rose-400"></i>
                    <span><?= sanitize((string)__('content_shield.add_rules_btn')) ?></span>
                </h3>

                <div class="form-group flex flex-col gap-1.5">
                    <label for="patterns" class="text-xs font-semibold text-white"><?= sanitize((string)__('content_shield.patterns_label')) ?> <span class="text-danger">*</span></label>
                    <textarea id="patterns" name="patterns" rows="5" required placeholder="<?= htmlspecialchars((string)__('content_shield.rules_placeholder'), ENT_QUOTES, 'UTF-8') ?>" class="form-textarea w-full text-xs font-mono"></textarea>
                    <p class="text-[11px] text-muted m-0"><?= sanitize((string)__('content_shield.patterns_hint')) ?></p>
                </div>

                <div class="form-group flex flex-col gap-1.5">
                    <label for="category_id" class="text-xs font-semibold text-white"><?= sanitize((string)__('content_shield.category_label')) ?></label>
                    <select id="category_id" name="category_id" class="form-select w-full text-xs">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat->id ?>"><?= sanitize($cat->name) . ' (' . sanitize((string)__('content_shield.severity')) . ': ' . $cat->severity . ')' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group flex flex-col gap-1.5">
                    <label for="match_type" class="text-xs font-semibold text-white"><?= sanitize((string)__('content_shield.match_type_label')) ?></label>
                    <select id="match_type" name="match_type" class="form-select w-full text-xs">
                        <option value="normalized"><?= sanitize((string)__('content_shield.match_type_normalized')) ?></option>
                        <option value="exact"><?= sanitize((string)__('content_shield.match_type_exact')) ?></option>
                        <option value="regex"><?= sanitize((string)__('content_shield.match_type_regex')) ?></option>
                    </select>
                </div>

                <button type="submit" class="btn btn--primary btn--sm inline-flex items-center justify-center gap-2 mt-2">
                    <i class="fa-solid fa-plus text-xs"></i>
                    <span><?= sanitize((string)__('content_shield.save_rules_btn')) ?></span>
                </button>
            </form>
        </div>

        <div class="lg:col-span-2">
            <div class="card p-0 rounded-2xl border border-white/10 bg-surface-elevated overflow-hidden">
                <div class="p-4 border-b border-white/10 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-white m-0"><?= sanitize((string)__('content_shield.active_rules')) ?></h3>
                    <span class="text-xs text-muted"><?= count($rules) ?> <?= sanitize((string)__('content_shield.rules_count')) ?></span>
                </div>
                <div class="overflow-x-auto max-h-[600px] overflow-y-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-white/10 bg-white/[0.02] text-muted sticky top-0 bg-surface">
                                <th scope="col" class="py-3 px-4"><?= sanitize((string)__('content_shield.pattern')) ?></th>
                                <th scope="col" class="py-3 px-4"><?= sanitize((string)__('content_shield.type')) ?></th>
                                <th scope="col" class="py-3 px-4"><?= sanitize((string)__('content_shield.category')) ?></th>
                                <th scope="col" class="py-3 px-4 text-right"><?= sanitize((string)__('content_shield.actions')) ?></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/5">
                            <?php if (empty($rules)): ?>
                                <tr>
                                    <td colspan="4" class="py-12 text-center text-muted">
                                        <?= sanitize((string)__('content_shield.no_rules_found')) ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($rules as $r): ?>
                                    <tr class="hover:bg-white/[0.02] transition-colors">
                                        <td class="py-2.5 px-4 font-mono font-semibold text-rose-300">
                                            <?= sanitize($r->pattern) ?>
                                        </td>
                                        <td class="py-2.5 px-4">
                                            <span class="px-2 py-0.5 rounded text-[10px] bg-white/10 text-white font-mono"><?= sanitize($r->matchType) ?></span>
                                        </td>
                                        <td class="py-2.5 px-4 text-muted">
                                            <?= '#' . $r->categoryId ?>
                                        </td>
                                        <td class="py-2.5 px-4 text-right">
                                            <form action="<?= sanitize(route('admin.content_shield.rules.delete', ['id' => $r->id])) ?>" method="POST" class="inline" data-confirm="<?= sanitize((string)__('content_shield.delete_rule_title')) ?>" <?= confirmation_dataset(route('admin.content_shield.rules.delete', ['id' => $r->id]), 'DELETE') ?>>
                                                <button type="submit" class="btn btn--ghost btn--xs text-danger hover:text-red-400">
                                                    <i class="fa-solid fa-trash-can text-xs"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
