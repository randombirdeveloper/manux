<?php

declare(strict_types=1);

?>
<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-server"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title"><?= sanitize(__('admin.modules.system.title')) ?></h1>
                <p class="admin-page-hero__subtitle"><?= sanitize(__('admin.modules.system.server_info')) ?></p>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <span class="badge badge-emerald">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <?= sanitize(__('admin.modules.system.opcache_enabled')) ?>
            </span>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="stat-card">
            <div class="stat-card__body">
                <p class="stat-card__title"><?= sanitize(__('admin.modules.system.php_version')) ?></p>
                <h2 class="stat-card__value"><?= sanitize((string)($metrics['php_version'] ?? '')) ?></h2>
                <p class="stat-card__trend stat-card__trend--neutral"><?= sanitize((string)($metrics['server_software'] ?? '')) ?></p>
            </div>
            <div class="stat-card__icon-box">
                <i class="fa-brands fa-php"></i>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-card__body">
                <p class="stat-card__title"><?= sanitize(__('admin.modules.system.memory_usage')) ?></p>
                <h2 class="stat-card__value"><?= sanitize((string)($metrics['memory_usage'] ?? '')) ?></h2>
                <p class="stat-card__trend stat-card__trend--neutral"><?= sanitize(__('admin.modules.system.memory_peak')) ?>: <?= sanitize((string)($metrics['memory_peak'] ?? '')) ?></p>
            </div>
            <div class="stat-card__icon-box">
                <i class="fa-solid fa-memory"></i>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-card__body">
                <p class="stat-card__title"><?= sanitize(__('admin.modules.system.disk_free')) ?></p>
                <h2 class="stat-card__value"><?= sanitize((string)($metrics['disk_free'] ?? '')) ?></h2>
                <p class="stat-card__trend stat-card__trend--neutral"><?= sanitize(__('admin.modules.system.disk_total')) ?>: <?= sanitize((string)($metrics['disk_total'] ?? '')) ?></p>
            </div>
            <div class="stat-card__icon-box">
                <i class="fa-solid fa-hard-drive"></i>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-card__body">
                <p class="stat-card__title"><?= sanitize(__('admin.modules.system.database_size')) ?></p>
                <h2 class="stat-card__value"><?= sanitize((string)($metrics['database_size'] ?? '')) ?></h2>
                <p class="stat-card__trend stat-card__trend--neutral"><?= sanitize(__('admin.modules.system.database_driver')) ?>: <?= sanitize((string)($metrics['database_driver'] ?? '')) ?></p>
            </div>
            <div class="stat-card__icon-box">
                <i class="fa-solid fa-database"></i>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="admin-panel">
            <div class="admin-panel__header">
                <h3 class="admin-panel__title flex items-center gap-2">
                    <i class="fa-solid fa-bolt text-brand-400"></i>
                    <?= sanitize(__('admin.modules.system.opcache_title')) ?>
                </h3>
                <span class="text-xs font-semibold <?= !empty($metrics['opcache']['enabled']) ? 'text-emerald-400' : 'text-dark-muted' ?> ml-auto">
                    <?= !empty($metrics['opcache']['enabled']) ? sanitize(__('admin.modules.system.opcache_enabled')) : sanitize(__('admin.modules.announcements.inactive')) ?>
                </span>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div class="bg-dark-bg/60 p-3.5 rounded-xl border border-dark-border/50">
                    <div class="text-xs text-dark-muted"><?= sanitize(__('admin.modules.system.opcache_hit_rate')) ?></div>
                    <div class="text-xl font-extrabold text-white mt-1"><?= sanitize((string)($metrics['opcache']['hit_rate'] ?? 0)) ?>%</div>
                </div>
                <div class="bg-dark-bg/60 p-3.5 rounded-xl border border-dark-border/50">
                    <div class="text-xs text-dark-muted"><?= sanitize(__('admin.modules.system.opcache_used_memory')) ?></div>
                    <div class="text-xl font-extrabold text-white mt-1"><?= round((int)($metrics['opcache']['used_memory'] ?? 0) / (1024 * 1024), 2) . ' MB' ?></div>
                </div>
            </div>
        </div>

        <div class="admin-panel">
            <div class="admin-panel__header">
                <h3 class="admin-panel__title flex items-center gap-2">
                    <i class="fa-solid fa-puzzle-piece text-purple-400"></i>
                    <?= sanitize(__('admin.modules.system.extensions_loaded')) ?>
                </h3>
                <span class="text-xs text-dark-muted ml-auto"><?= count((array)($metrics['extensions'] ?? [])) ?> <?= sanitize(__('admin.modules.announcements.active')) ?></span>
            </div>
            <div class="flex flex-wrap gap-1.5 max-h-44 overflow-y-auto pr-1">
                <?php foreach ((array)($metrics['extensions'] ?? []) as $ext): ?>
                    <span class="px-2 py-1 text-[11px] font-mono font-medium rounded-lg bg-dark-bg border border-dark-border/60 text-dark-muted hover:text-white transition-colors">
                        <?= sanitize((string)$ext) ?>
                    </span>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="admin-panel p-0 overflow-hidden">
        <div class="p-4 bg-dark-bg/40 border-b border-dark-border flex items-center justify-between">
            <h3 class="admin-panel__title flex items-center gap-2">
                <i class="fa-solid fa-table-list text-emerald-400"></i>
                <?= sanitize(__('admin.modules.system.db_tables')) ?>
            </h3>
            <span class="text-xs text-dark-muted"><?= count((array)($metrics['tables'] ?? [])) ?> <?= sanitize(__('admin.modules.system.db_tables')) ?></span>
        </div>
        <div class="admin-table-scroll max-h-96">
            <table class="admin-table">
                <thead class="admin-table__head sticky top-0">
                    <tr>
                        <th scope="col" class="admin-table__cell"><?= sanitize(__('admin.modules.system.table_name')) ?></th>
                        <th scope="col" class="admin-table__cell text-right"><?= sanitize(__('admin.modules.system.table_rows')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ((array)($metrics['tables'] ?? []) as $tbl): ?>
                        <tr class="admin-table__row">
                            <td class="admin-table__cell font-mono text-xs text-brand-400 font-semibold"><?= sanitize((string)($tbl['name'] ?? '')) ?></td>
                            <td class="admin-table__cell text-right font-medium text-white text-xs"><?= number_format((int)($tbl['rows'] ?? 0)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
