<div class="flex flex-col gap-4">
    <div class="flex justify-between items-center">
        <h3 class="text-xl font-bold m-0 text-white flex items-center gap-2">
            <i class="fa-solid fa-puzzle-piece text-brand-600"></i>
            <span><?= __('admin.modules.plugins.title') ?></span>
        </h3>
        <button type="button" class="bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-4 py-2 rounded-full shadow-lg shadow-brand-600/30 flex items-center gap-2 transition-all">
            <i class="fa-solid fa-plus"></i>
            <span><?= __('admin.common.create') ?></span>
        </button>
    </div>
    <?= $tableHtml ?>
</div>
