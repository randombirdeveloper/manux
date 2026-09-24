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

<div class="admin-panel admin-health-panel">
    <div>
        <div class="admin-panel__header">
            <div>
                <h3 class="admin-panel__title"><?= sanitize((string)__('admin.dashboard.system_health')) ?></h3>
                <p class="admin-panel__subtitle"><?= sanitize((string)__('admin.dashboard.balance_subtitle')) ?> &bull; <?= sanitize($checkedAt) ?></p>
            </div>
            <a href="<?= route('admin.system') ?>" class="admin-panel__link">
                <span><?= sanitize((string)__('admin.common.details')) ?></span>
                <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>

        <a href="<?= route('admin.system') ?>" class="admin-health-ring-wrap">
            <div class="admin-health-ring <?= ($healthPct >= 100) ? 'admin-health-ring--operational' : 'admin-health-ring--review' ?>">
                <span class="admin-health-ring__val" data-health-percentage><?= $healthPct ?>%</span>
                <span class="admin-health-ring__lbl <?= ($healthPct >= 100) ? 'text-brand-400' : 'text-amber-400' ?>"><?= sanitize($statusLabel) ?></span>
            </div>
        </a>
    </div>

    <div class="admin-health-list">
        <a href="<?= route('admin.system') ?>" class="admin-health-item">
            <p class="admin-health-item__label"><?= sanitize((string)__('admin.dashboard.database_adapter')) ?></p>
            <span class="admin-health-item__status <?= $dbStatus ? 'admin-health-item__status--active' : 'admin-health-item__status--inactive' ?>"><?= sanitize($dbStatusLabel) ?></span>
        </a>
        <a href="<?= route('admin.system') ?>" class="admin-health-item">
            <p class="admin-health-item__label"><?= sanitize((string)__('admin.dashboard.queue_adapter')) ?></p>
            <span class="admin-health-item__status <?= $cacheStatus ? 'admin-health-item__status--active' : 'admin-health-item__status--inactive' ?>"><?= sanitize($cacheStatusLabel) ?></span>
        </a>
        <a href="<?= route('admin.system') ?>" class="admin-health-item">
            <p class="admin-health-item__label"><?= sanitize((string)__('admin.dashboard.storage_adapter')) ?></p>
            <span class="admin-health-item__status <?= $storageStatus ? 'admin-health-item__status--active' : 'admin-health-item__status--inactive' ?>"><?= sanitize($storageStatusLabel) ?></span>
        </a>
        <a href="<?= route('admin.system') ?>" class="admin-health-item">
            <p class="admin-health-item__label"><?= sanitize((string)__('admin.dashboard.search_adapter')) ?></p>
            <span class="admin-health-item__status <?= $searchStatus ? 'admin-health-item__status--active' : 'admin-health-item__status--inactive' ?>"><?= sanitize($searchStatusLabel) ?></span>
        </a>
    </div>
</div>
