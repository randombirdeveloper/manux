<?php

declare(strict_types=1);

$operations = $extensionOperations ?? [];
?>

<div class="admin-panel p-6">
    <div class="flex items-center justify-between pb-5 border-b border-dark-border/60 mb-4">
        <div>
            <h2 class="text-base font-bold text-white"><?= sanitize(__('admin.modules.plugins.operations_history')) ?></h2>
            <p class="text-xs text-dark-muted mt-0.5"><?= sanitize(__('admin.modules.plugins.operation_steps')) ?></p>
        </div>
    </div>

    <?php if (empty($operations)): ?>
        <div class="py-12 text-center text-dark-muted">
            <i class="fa-solid fa-clock-rotate-left text-4xl mb-3 text-dark-border"></i>
            <p class="text-sm font-medium"><?= sanitize(__('admin.common.no_records_found')) ?></p>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-dark-muted">
                <thead class="text-[11px] uppercase tracking-wider bg-dark-bg/60 text-dark-muted border-b border-dark-border">
                    <tr>
                        <th class="py-3 px-4"><?= sanitize(__('admin.modules.plugins.operation_uuid')) ?></th>
                        <th class="py-3 px-4"><?= sanitize(__('admin.modules.plugins.name')) ?></th>
                        <th class="py-3 px-4"><?= sanitize(__('admin.modules.plugins.operation_type')) ?></th>
                        <th class="py-3 px-4"><?= sanitize(__('admin.modules.plugins.version')) ?></th>
                        <th class="py-3 px-4"><?= sanitize(__('admin.modules.plugins.operation_status')) ?></th>
                        <th class="py-3 px-4"><?= sanitize(__('admin.modules.plugins.created_at')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dark-border/40">
                    <?php foreach ($operations as $op): ?>
                        <?php
                        $status = (string)($op['status'] ?? 'pending');
                        $statusClass = match ($status) {
                            'committed', 'success' => 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30',
                            'rolled_back', 'failed' => 'bg-rose-500/15 text-rose-400 border-rose-500/30',
                            default => 'bg-amber-500/15 text-amber-400 border-amber-500/30',
                        };
                        ?>
                        <tr class="hover:bg-dark-bg/30 transition-colors">
                            <td class="py-3 px-4 font-mono text-[11px] text-white">
                                <?= sanitize(substr((string)($op['operation_uuid'] ?? ''), 0, 12)) ?>...
                            </td>
                            <td class="py-3 px-4 font-bold text-white">
                                <?= sanitize((string)($op['extension_id'] ?? '')) ?>
                            </td>
                            <td class="py-3 px-4">
                                <span class="capitalize px-2 py-0.5 rounded bg-dark-bg border border-dark-border text-[11px]">
                                    <?= sanitize((string)($op['operation_type'] ?? '')) ?>
                                </span>
                            </td>
                            <td class="py-3 px-4 font-mono text-[11px]">
                                <?= sanitize((string)($op['from_version'] ?? '—')) ?>
                                <i class="fa-solid fa-arrow-right mx-1 text-[9px]"></i>
                                <?= sanitize((string)($op['to_version'] ?? '')) ?>
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase border <?= $statusClass ?>">
                                    <?= sanitize($status) ?>
                                </span>
                            </td>
                            <td class="py-3 px-4 text-dark-muted whitespace-nowrap">
                                <?= sanitize((string)($op['created_at'] ?? '')) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
