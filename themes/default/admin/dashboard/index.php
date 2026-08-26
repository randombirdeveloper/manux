<div class="space-y-6">
    <!-- Dashboard Top Bar -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-gauge text-brand-600"></i>
                <span><?= __('admin.dashboard.title') ?></span>
            </h1>
            <p class="text-xs text-dark-muted m-0 mt-1"><?= __('admin.dashboard.subtitle') ?></p>
        </div>
        <div class="flex items-center gap-3">
            <a href="<?= route('admin.topics') ?>" class="bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-4 py-2 rounded-full shadow-lg shadow-brand-600/30 flex items-center gap-2 transition-all">
                <i class="fa-solid fa-plus"></i>
                <span><?= __('admin.dashboard.create_new') ?></span>
            </a>
        </div>
    </div>

    <!-- 4 Primary Stat Cards Grid Partial -->
    <?php include __DIR__ . '/partials/stat_cards.php'; ?>

    <!-- Analytics & System Status Grid (Health + Recent Threads) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <?php include __DIR__ . '/partials/system_health.php'; ?>
        <?php include __DIR__ . '/partials/recent_threads.php'; ?>
    </div>

    <!-- Recent Registered Members Table Partial -->
    <?php include __DIR__ . '/partials/recent_members.php'; ?>
</div>
