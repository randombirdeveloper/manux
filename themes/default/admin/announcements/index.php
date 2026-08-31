<?php

declare(strict_types=1);

?>
<div class="space-y-6">
    <div class="flex items-center justify-between pb-4 border-b border-dark-border">
        <div>
            <h1 class="text-2xl font-bold text-white tracking-tight"><?= htmlspecialchars(__('admin.modules.announcements.title')) ?></h1>
            <p class="text-xs text-dark-muted mt-1"><?= htmlspecialchars(__('admin.modules.announcements.banner_content')) ?></p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-1 bg-dark-surface border border-dark-border rounded-2xl p-5 shadow-sm space-y-4">
            <h3 class="font-bold text-white text-sm flex items-center gap-2 pb-3 border-b border-dark-border">
                <i class="fa-solid fa-bullhorn text-brand-400"></i>
                <?= htmlspecialchars(__('admin.modules.announcements.create_banner')) ?>
            </h3>
            <form method="POST" action="<?= htmlspecialchars(route('admin.announcements.create')) ?>" class="space-y-4">
                <input type="hidden" name="_token" value="<?= htmlspecialchars(\App\Http\Middlewares\CsrfMiddleware::getToken()) ?>">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted mb-1.5"><?= htmlspecialchars(__('admin.modules.announcements.banner_title')) ?></label>
                    <input type="text" name="title" required placeholder="<?= htmlspecialchars(__('admin.modules.announcements.banner_title')) ?>" class="w-full bg-dark-bg border border-dark-border rounded-xl px-3.5 py-2.5 text-sm text-white placeholder:text-dark-muted focus:border-brand-500 outline-none transition-all">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted mb-1.5"><?= htmlspecialchars(__('admin.modules.announcements.banner_content')) ?></label>
                    <textarea name="content" required rows="3" placeholder="<?= htmlspecialchars(__('admin.modules.announcements.banner_content')) ?>" class="w-full bg-dark-bg border border-dark-border rounded-xl px-3.5 py-2.5 text-sm text-white placeholder:text-dark-muted focus:border-brand-500 outline-none transition-all"></textarea>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted mb-1.5"><?= htmlspecialchars(__('admin.modules.announcements.banner_type')) ?></label>
                        <select name="type" class="w-full bg-dark-bg border border-dark-border rounded-xl px-3.5 py-2.5 text-xs text-white focus:border-brand-500 outline-none">
                            <option value="info"><?= htmlspecialchars(__('admin.modules.announcements.type_info')) ?></option>
                            <option value="warning"><?= htmlspecialchars(__('admin.modules.announcements.type_warning')) ?></option>
                            <option value="danger"><?= htmlspecialchars(__('admin.modules.announcements.type_danger')) ?></option>
                            <option value="success"><?= htmlspecialchars(__('admin.modules.announcements.type_success')) ?></option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted mb-1.5"><?= htmlspecialchars(__('admin.modules.announcements.target_audience')) ?></label>
                        <select name="target_audience" class="w-full bg-dark-bg border border-dark-border rounded-xl px-3.5 py-2.5 text-xs text-white focus:border-brand-500 outline-none">
                            <option value="all"><?= htmlspecialchars(__('admin.modules.announcements.audience_all')) ?></option>
                            <option value="guests"><?= htmlspecialchars(__('admin.modules.announcements.audience_guests')) ?></option>
                            <option value="members"><?= htmlspecialchars(__('admin.modules.announcements.audience_members')) ?></option>
                        </select>
                    </div>
                </div>
                <div class="flex items-center gap-4 pt-1">
                    <label class="flex items-center gap-2 text-xs text-dark-muted cursor-pointer">
                        <input type="checkbox" name="is_dismissable" value="1" checked class="table-checkbox rounded">
                        <span><?= htmlspecialchars(__('admin.modules.announcements.is_dismissable')) ?></span>
                    </label>
                    <label class="flex items-center gap-2 text-xs text-dark-muted cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" checked class="table-checkbox rounded">
                        <span><?= htmlspecialchars(__('admin.modules.announcements.active')) ?></span>
                    </label>
                </div>
                <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs py-3 rounded-xl transition-all shadow-md shadow-brand-600/20 cursor-pointer border-0 flex items-center justify-center gap-2">
                    <i class="fa-solid fa-plus"></i>
                    <?= htmlspecialchars(__('admin.modules.announcements.save_banner')) ?>
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 space-y-4">
            <?= $tableHtml ?? '' ?>
        </div>
    </div>
</div>
