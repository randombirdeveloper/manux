<?php

declare(strict_types=1);

?>
<div class="space-y-6">
    <div class="flex items-center justify-between pb-4 border-b border-dark-border">
        <div>
            <h1 class="text-2xl font-bold text-white tracking-tight"><?= htmlspecialchars(__('admin.modules.system.title')) ?></h1>
            <p class="text-xs text-dark-muted mt-1"><?= htmlspecialchars(__('admin.modules.system.server_info')) ?></p>
        </div>
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <?= htmlspecialchars(__('admin.modules.system.opcache_enabled')) ?>
            </span>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-dark-surface border border-dark-border rounded-2xl p-5 shadow-sm space-y-2">
            <div class="flex items-center justify-between text-dark-muted text-xs">
                <span><?= htmlspecialchars(__('admin.modules.system.php_version')) ?></span>
                <i class="fa-brands fa-php text-brand-400 text-lg"></i>
            </div>
            <div class="text-2xl font-extrabold text-white"><?= htmlspecialchars((string)($metrics['php_version'] ?? '')) ?></div>
            <div class="text-xs text-dark-muted truncate"><?= htmlspecialchars((string)($metrics['server_software'] ?? '')) ?></div>
        </div>

        <div class="bg-dark-surface border border-dark-border rounded-2xl p-5 shadow-sm space-y-2">
            <div class="flex items-center justify-between text-dark-muted text-xs">
                <span><?= htmlspecialchars(__('admin.modules.system.memory_usage')) ?></span>
                <i class="fa-solid fa-memory text-purple-400 text-lg"></i>
            </div>
            <div class="text-2xl font-extrabold text-white"><?= htmlspecialchars((string)($metrics['memory_usage'] ?? '')) ?></div>
            <div class="text-xs text-dark-muted"><?= htmlspecialchars(__('admin.modules.system.memory_peak')) ?>: <?= htmlspecialchars((string)($metrics['memory_peak'] ?? '')) ?></div>
        </div>

        <div class="bg-dark-surface border border-dark-border rounded-2xl p-5 shadow-sm space-y-2">
            <div class="flex items-center justify-between text-dark-muted text-xs">
                <span><?= htmlspecialchars(__('admin.modules.system.disk_free')) ?></span>
                <i class="fa-solid fa-hard-drive text-amber-400 text-lg"></i>
            </div>
            <div class="text-2xl font-extrabold text-white"><?= htmlspecialchars((string)($metrics['disk_free'] ?? '')) ?></div>
            <div class="text-xs text-dark-muted"><?= htmlspecialchars(__('admin.modules.system.disk_total')) ?>: <?= htmlspecialchars((string)($metrics['disk_total'] ?? '')) ?></div>
        </div>

        <div class="bg-dark-surface border border-dark-border rounded-2xl p-5 shadow-sm space-y-2">
            <div class="flex items-center justify-between text-dark-muted text-xs">
                <span><?= htmlspecialchars(__('admin.modules.system.database_size')) ?></span>
                <i class="fa-solid fa-database text-emerald-400 text-lg"></i>
            </div>
            <div class="text-2xl font-extrabold text-white"><?= htmlspecialchars((string)($metrics['database_size'] ?? '')) ?></div>
            <div class="text-xs text-dark-muted"><?= htmlspecialchars(__('admin.modules.system.database_driver')) ?>: <?= htmlspecialchars((string)($metrics['database_driver'] ?? '')) ?></div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-dark-surface border border-dark-border rounded-2xl p-5 shadow-sm space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-dark-border">
                <h3 class="font-bold text-white text-sm flex items-center gap-2">
                    <i class="fa-solid fa-bolt text-brand-400"></i>
                    <?= htmlspecialchars(__('admin.modules.system.opcache_title')) ?>
                </h3>
                <span class="text-xs font-semibold <?= !empty($metrics['opcache']['enabled']) ? 'text-emerald-400' : 'text-dark-muted' ?>">
                    <?= !empty($metrics['opcache']['enabled']) ? htmlspecialchars(__('admin.modules.system.opcache_enabled')) : htmlspecialchars(__('admin.modules.announcements.inactive')) ?>
                </span>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div class="bg-dark-bg/60 p-3.5 rounded-xl border border-dark-border/50">
                    <div class="text-xs text-dark-muted"><?= htmlspecialchars(__('admin.modules.system.opcache_hit_rate')) ?></div>
                    <div class="text-xl font-extrabold text-white mt-1"><?= htmlspecialchars((string)($metrics['opcache']['hit_rate'] ?? 0)) ?>%</div>
                </div>
                <div class="bg-dark-bg/60 p-3.5 rounded-xl border border-dark-border/50">
                    <div class="text-xs text-dark-muted"><?= htmlspecialchars(__('admin.modules.system.opcache_used_memory')) ?></div>
                    <div class="text-xl font-extrabold text-white mt-1"><?= round((int)($metrics['opcache']['used_memory'] ?? 0) / (1024 * 1024), 2) . ' MB' ?></div>
                </div>
            </div>
        </div>

        <div class="bg-dark-surface border border-dark-border rounded-2xl p-5 shadow-sm space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-dark-border">
                <h3 class="font-bold text-white text-sm flex items-center gap-2">
                    <i class="fa-solid fa-puzzle-piece text-purple-400"></i>
                    <?= htmlspecialchars(__('admin.modules.system.extensions_loaded')) ?>
                </h3>
                <span class="text-xs text-dark-muted"><?= count((array)($metrics['extensions'] ?? [])) ?> <?= htmlspecialchars(__('admin.modules.announcements.active')) ?></span>
            </div>
            <div class="flex flex-wrap gap-1.5 max-h-44 overflow-y-auto pr-1">
                <?php foreach ((array)($metrics['extensions'] ?? []) as $ext): ?>
                    <span class="px-2 py-1 text-[11px] font-mono font-medium rounded-lg bg-dark-bg border border-dark-border/60 text-dark-muted hover:text-white transition-colors">
                        <?= htmlspecialchars((string)$ext) ?>
                    </span>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="bg-dark-surface border border-dark-border rounded-2xl overflow-hidden shadow-sm">
        <div class="p-4 bg-dark-bg/40 border-b border-dark-border flex items-center justify-between">
            <h3 class="font-bold text-white text-sm flex items-center gap-2">
                <i class="fa-solid fa-table-list text-emerald-400"></i>
                <?= htmlspecialchars(__('admin.modules.system.db_tables')) ?>
            </h3>
            <span class="text-xs text-dark-muted"><?= count((array)($metrics['tables'] ?? [])) ?> <?= htmlspecialchars(__('admin.modules.system.db_tables')) ?></span>
        </div>
        <div class="overflow-x-auto max-h-96 overflow-y-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-dark-bg/80 text-dark-muted uppercase tracking-wider font-bold text-xs border-b border-dark-border sticky top-0">
                    <tr>
                        <th class="px-6 py-3.5"><?= htmlspecialchars(__('admin.modules.system.table_name')) ?></th>
                        <th class="px-6 py-3.5 text-right"><?= htmlspecialchars(__('admin.modules.system.table_rows')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dark-border">
                    <?php foreach ((array)($metrics['tables'] ?? []) as $tbl): ?>
                        <tr class="hover:bg-dark-hover/50 transition-colors">
                            <td class="px-6 py-3 font-mono text-xs text-brand-400 font-semibold"><?= htmlspecialchars((string)($tbl['name'] ?? '')) ?></td>
                            <td class="px-6 py-3 text-right font-medium text-white text-xs"><?= number_format((int)($tbl['rows'] ?? 0)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
