<?php

declare(strict_types=1);

?>
<div class="space-y-6" data-analytics-dashboard data-url="<?= htmlspecialchars($analyticsDataUrl, ENT_QUOTES, 'UTF-8') ?>" data-users-label="<?= htmlspecialchars(__('admin.analytics.users'), ENT_QUOTES, 'UTF-8') ?>" data-threads-label="<?= htmlspecialchars(__('admin.analytics.threads'), ENT_QUOTES, 'UTF-8') ?>" data-posts-label="<?= htmlspecialchars(__('admin.analytics.posts'), ENT_QUOTES, 'UTF-8') ?>">
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white m-0"><?= htmlspecialchars(__('admin.analytics.title'), ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="text-sm text-dark-muted mt-1"><?= htmlspecialchars(__('admin.analytics.description'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <a href="<?= htmlspecialchars($analyticsCsvUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn--primary"><?= htmlspecialchars(__('admin.analytics.export_csv'), ENT_QUOTES, 'UTF-8') ?></a>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="card p-5"><span class="text-xs text-dark-muted"><?= htmlspecialchars(__('admin.analytics.dau'), ENT_QUOTES, 'UTF-8') ?></span><strong class="block text-2xl text-white" data-analytics-dau>0</strong></div>
        <div class="card p-5"><span class="text-xs text-dark-muted"><?= htmlspecialchars(__('admin.analytics.mau'), ENT_QUOTES, 'UTF-8') ?></span><strong class="block text-2xl text-white" data-analytics-mau>0</strong></div>
        <div class="card p-5"><span class="text-xs text-dark-muted"><?= htmlspecialchars(__('admin.analytics.conversion'), ENT_QUOTES, 'UTF-8') ?></span><strong class="block text-2xl text-white" data-analytics-conversion>0%</strong></div>
    </div>
    <div class="card p-6"><h2 class="text-lg font-bold text-white"><?= htmlspecialchars(__('admin.analytics.activity'), ENT_QUOTES, 'UTF-8') ?></h2><div data-analytics-chart></div></div>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="card p-6"><h2 class="text-lg font-bold text-white"><?= htmlspecialchars(__('admin.analytics.search_opportunities'), ENT_QUOTES, 'UTF-8') ?></h2><div class="space-y-2" data-analytics-search></div></section>
        <section class="card p-6"><h2 class="text-lg font-bold text-white"><?= htmlspecialchars(__('admin.analytics.categories'), ENT_QUOTES, 'UTF-8') ?></h2><div class="space-y-2" data-analytics-categories></div></section>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/apexcharts@3.49.1/dist/apexcharts.min.js" integrity="sha384-LoktLSu+KN7O05Gi2Epno0XhcstpeXAu40T7IP2JC5OZ2qKi/oE9znxViQS3yYn5" crossorigin="anonymous" defer></script>
