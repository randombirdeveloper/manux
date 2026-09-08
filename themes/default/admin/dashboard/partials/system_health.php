<?php

declare(strict_types=1);

$healthData = $health ?? ($stats['health'] ?? [
    'percentage' => 100,
    'status' => 'operational',
    'database' => ['status' => true, 'name' => 'database_adapter'],
    'cache' => ['status' => true, 'name' => 'queue_adapter'],
    'storage' => ['status' => true, 'name' => 'storage_adapter'],
    'search' => ['status' => true, 'name' => 'search_adapter'],
    'checked_at' => date('Y-m-d H:i:s'),
]);

$healthPct = (int)($healthData['percentage'] ?? 100);
$statusLabel = ($healthPct >= 100)
    ? (string)__('admin.dashboard.status_operational')
    : (string)__('admin.dashboard.requires_review');
$statusColorClass = ($healthPct >= 100) ? 'text-brand-400' : 'text-amber-400';
$ringBorderClass = ($healthPct >= 100) ? 'border-t-brand-600 border-r-brand-600' : 'border-t-amber-500 border-r-amber-500';
$dbStatus = !empty($healthData['database']['status']);
$cacheStatus = !empty($healthData['cache']['status']);
$storageStatus = !empty($healthData['storage']['status']);
$searchStatus = !empty($healthData['search']['status']);
$dbStatusLabel = $dbStatus ? (string)__('admin.common.active') : (string)__('admin.common.inactive');
$cacheStatusLabel = $cacheStatus ? (string)__('admin.common.active') : (string)__('admin.common.inactive');
$storageStatusLabel = $storageStatus ? (string)__('admin.common.active') : (string)__('admin.common.inactive');
$searchStatusLabel = $searchStatus ? (string)__('admin.common.active') : (string)__('admin.common.inactive');
$checkedAt = (string)($healthData['checked_at'] ?? date('Y-m-d H:i:s'));
?>

<div class="bg-dark-surface border border-dark-border rounded-xl p-6 flex flex-col justify-between shadow-md">
    <div>
        <div class="flex items-center justify-between mb-2">
            <div>
                <h3 class="text-base font-bold text-white m-0"><?= htmlspecialchars((string)__('admin.dashboard.system_health'), ENT_QUOTES, 'UTF-8') ?></h3>
                <p class="text-xs text-dark-muted m-0 mt-1"><?= htmlspecialchars((string)__('admin.dashboard.balance_subtitle'), ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars($checkedAt, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <a href="<?= route('admin.system') ?>" class="text-xs font-semibold text-brand-600 hover:text-brand-500 transition-colors flex items-center gap-1.5 no-underline">
                <span><?= htmlspecialchars((string)__('admin.common.details'), ENT_QUOTES, 'UTF-8') ?></span>
                <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
        </div>

        <a href="<?= route('admin.system') ?>" class="py-6 flex flex-col items-center justify-center relative group no-underline">
            <div class="w-40 h-40 rounded-full border-8 border-dark-border <?= $ringBorderClass ?> flex flex-col items-center justify-center shadow-lg shadow-brand-600/20 group-hover:scale-105 transition-all">
                <span class="text-2xl font-bold text-white" data-health-percentage><?= $healthPct ?>%</span>
                <span class="text-[10px] <?= $statusColorClass ?> group-hover:text-brand-400 transition-colors"><?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </a>
    </div>

    <div class="space-y-2 pt-4 border-t border-dark-border">
        <a href="<?= route('admin.system') ?>" class="flex items-center justify-between p-2.5 bg-dark-bg/60 hover:bg-dark-bg rounded-lg border border-transparent hover:border-dark-border transition-all no-underline">
            <div>
                <p class="text-xs font-semibold text-white m-0"><?= htmlspecialchars((string)__('admin.dashboard.database_adapter'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <span class="text-xs font-bold <?= $dbStatus ? 'text-emerald-400' : 'text-rose-400' ?>"><?= htmlspecialchars($dbStatusLabel, ENT_QUOTES, 'UTF-8') ?></span>
        </a>
        <a href="<?= route('admin.system') ?>" class="flex items-center justify-between p-2.5 bg-dark-bg/60 hover:bg-dark-bg rounded-lg border border-transparent hover:border-dark-border transition-all no-underline">
            <div>
                <p class="text-xs font-semibold text-white m-0"><?= htmlspecialchars((string)__('admin.dashboard.queue_adapter'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <span class="text-xs font-bold <?= $cacheStatus ? 'text-emerald-400' : 'text-rose-400' ?>"><?= htmlspecialchars($cacheStatusLabel, ENT_QUOTES, 'UTF-8') ?></span>
        </a>
        <a href="<?= route('admin.system') ?>" class="flex items-center justify-between p-2.5 bg-dark-bg/60 hover:bg-dark-bg rounded-lg border border-transparent hover:border-dark-border transition-all no-underline">
            <div>
                <p class="text-xs font-semibold text-white m-0"><?= htmlspecialchars((string)__('admin.dashboard.storage_adapter'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <span class="text-xs font-bold <?= $storageStatus ? 'text-emerald-400' : 'text-rose-400' ?>"><?= htmlspecialchars($storageStatusLabel, ENT_QUOTES, 'UTF-8') ?></span>
        </a>
        <a href="<?= route('admin.system') ?>" class="flex items-center justify-between p-2.5 bg-dark-bg/60 hover:bg-dark-bg rounded-lg border border-transparent hover:border-dark-border transition-all no-underline">
            <div>
                <p class="text-xs font-semibold text-white m-0"><?= htmlspecialchars((string)__('admin.dashboard.search_adapter'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <span class="text-xs font-bold <?= $searchStatus ? 'text-emerald-400' : 'text-rose-400' ?>"><?= htmlspecialchars($searchStatusLabel, ENT_QUOTES, 'UTF-8') ?></span>
        </a>
    </div>
</div>
