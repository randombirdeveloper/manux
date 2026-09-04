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
                        <div class="custom-select-container relative" data-custom-select data-select-name="type" data-select-value='["info"]'>
                            <input type="hidden" name="type" value="info" data-select-hidden-input>
                            <button type="button" class="custom-select-trigger appearance-none w-full bg-dark-bg border border-dark-border rounded-xl px-3.5 py-2.5 text-xs text-white text-left cursor-pointer focus:border-brand-500 outline-none transition-all flex items-center gap-2 relative" data-select-trigger>
                                <span class="flex-1 truncate" data-select-display>
                                    <span class="flex items-center gap-2">
                                        <svg class="w-4 h-4 text-blue-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                        <span><?= htmlspecialchars(__('admin.modules.announcements.type_info')) ?></span>
                                    </span>
                                </span>
                                <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-dark-muted text-xs pointer-events-none transition-transform custom-select-chevron"><i class="fa-solid fa-chevron-down"></i></span>
                            </button>
                            <div class="custom-select-dropdown hidden absolute z-50 w-full mt-1.5 bg-dark-surface border border-dark-border rounded-xl shadow-2xl shadow-black/60 overflow-hidden" data-select-dropdown>
                                <ul class="custom-select-options max-h-52 overflow-y-auto py-1" data-select-options-list>
                                    <li class="custom-select-option custom-select-option-active flex items-center justify-between gap-2 px-3.5 py-2.5 text-xs text-white cursor-pointer hover:bg-dark-hover transition-colors" data-select-option data-option-value="info" data-option-label="<?= htmlspecialchars(__('admin.modules.announcements.type_info')) ?>" data-option-icon-html='<svg class="w-4 h-4 text-blue-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>'>
                                        <span class="flex items-center gap-2 truncate">
                                            <svg class="w-4 h-4 text-blue-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                            <span><?= htmlspecialchars(__('admin.modules.announcements.type_info')) ?></span>
                                        </span>
                                        <span class="custom-select-check" data-select-check><i class="fa-solid fa-check text-[10px] text-brand-500"></i></span>
                                    </li>
                                    <li class="custom-select-option flex items-center justify-between gap-2 px-3.5 py-2.5 text-xs text-white cursor-pointer hover:bg-dark-hover transition-colors" data-select-option data-option-value="warning" data-option-label="<?= htmlspecialchars(__('admin.modules.announcements.type_warning')) ?>" data-option-icon-html='<svg class="w-4 h-4 text-amber-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>'>
                                        <span class="flex items-center gap-2 truncate">
                                            <svg class="w-4 h-4 text-amber-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                            <span><?= htmlspecialchars(__('admin.modules.announcements.type_warning')) ?></span>
                                        </span>
                                        <span class="custom-select-check opacity-0" data-select-check><i class="fa-solid fa-check text-[10px] text-brand-500"></i></span>
                                    </li>
                                    <li class="custom-select-option flex items-center justify-between gap-2 px-3.5 py-2.5 text-xs text-white cursor-pointer hover:bg-dark-hover transition-colors" data-select-option data-option-value="danger" data-option-label="<?= htmlspecialchars(__('admin.modules.announcements.type_danger')) ?>" data-option-icon-html='<svg class="w-4 h-4 text-rose-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>'>
                                        <span class="flex items-center gap-2 truncate">
                                            <svg class="w-4 h-4 text-rose-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                            <span><?= htmlspecialchars(__('admin.modules.announcements.type_danger')) ?></span>
                                        </span>
                                        <span class="custom-select-check opacity-0" data-select-check><i class="fa-solid fa-check text-[10px] text-brand-500"></i></span>
                                    </li>
                                    <li class="custom-select-option flex items-center justify-between gap-2 px-3.5 py-2.5 text-xs text-white cursor-pointer hover:bg-dark-hover transition-colors" data-select-option data-option-value="success" data-option-label="<?= htmlspecialchars(__('admin.modules.announcements.type_success')) ?>" data-option-icon-html='<svg class="w-4 h-4 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>'>
                                        <span class="flex items-center gap-2 truncate">
                                            <svg class="w-4 h-4 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                            <span><?= htmlspecialchars(__('admin.modules.announcements.type_success')) ?></span>
                                        </span>
                                        <span class="custom-select-check opacity-0" data-select-check><i class="fa-solid fa-check text-[10px] text-brand-500"></i></span>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted mb-1.5"><?= htmlspecialchars(__('admin.modules.announcements.target_audience')) ?></label>
                        <div class="custom-select-container relative" data-custom-select data-select-name="target_audience" data-select-value='["all"]'>
                            <input type="hidden" name="target_audience" value="all" data-select-hidden-input>
                            <button type="button" class="custom-select-trigger appearance-none w-full bg-dark-bg border border-dark-border rounded-xl px-3.5 py-2.5 text-xs text-white text-left cursor-pointer focus:border-brand-500 outline-none transition-all flex items-center gap-2 relative" data-select-trigger>
                                <span class="flex-1 truncate" data-select-display>
                                    <span class="flex items-center gap-2">
                                        <svg class="w-4 h-4 text-brand-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5 5 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                                        <span><?= htmlspecialchars(__('admin.modules.announcements.audience_all')) ?></span>
                                    </span>
                                </span>
                                <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-dark-muted text-xs pointer-events-none transition-transform custom-select-chevron"><i class="fa-solid fa-chevron-down"></i></span>
                            </button>
                            <div class="custom-select-dropdown hidden absolute z-50 w-full mt-1.5 bg-dark-surface border border-dark-border rounded-xl shadow-2xl shadow-black/60 overflow-hidden" data-select-dropdown>
                                <ul class="custom-select-options max-h-52 overflow-y-auto py-1" data-select-options-list>
                                    <li class="custom-select-option custom-select-option-active flex items-center justify-between gap-2 px-3.5 py-2.5 text-xs text-white cursor-pointer hover:bg-dark-hover transition-colors" data-select-option data-option-value="all" data-option-label="<?= htmlspecialchars(__('admin.modules.announcements.audience_all')) ?>" data-option-icon-html='<svg class="w-4 h-4 text-brand-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5 5 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>'>
                                        <span class="flex items-center gap-2 truncate">
                                            <svg class="w-4 h-4 text-brand-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5 5 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                                            <span><?= htmlspecialchars(__('admin.modules.announcements.audience_all')) ?></span>
                                        </span>
                                        <span class="custom-select-check" data-select-check><i class="fa-solid fa-check text-[10px] text-brand-500"></i></span>
                                    </li>
                                    <li class="custom-select-option flex items-center justify-between gap-2 px-3.5 py-2.5 text-xs text-white cursor-pointer hover:bg-dark-hover transition-colors" data-select-option data-option-value="guests" data-option-label="<?= htmlspecialchars(__('admin.modules.announcements.audience_guests')) ?>" data-option-icon-html='<svg class="w-4 h-4 text-amber-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>'>
                                        <span class="flex items-center gap-2 truncate">
                                            <svg class="w-4 h-4 text-amber-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                                            <span><?= htmlspecialchars(__('admin.modules.announcements.audience_guests')) ?></span>
                                        </span>
                                        <span class="custom-select-check opacity-0" data-select-check><i class="fa-solid fa-check text-[10px] text-brand-500"></i></span>
                                    </li>
                                    <li class="custom-select-option flex items-center justify-between gap-2 px-3.5 py-2.5 text-xs text-white cursor-pointer hover:bg-dark-hover transition-colors" data-select-option data-option-value="members" data-option-label="<?= htmlspecialchars(__('admin.modules.announcements.audience_members')) ?>" data-option-icon-html='<svg class="w-4 h-4 text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>'>
                                        <span class="flex items-center gap-2 truncate">
                                            <svg class="w-4 h-4 text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                                            <span><?= htmlspecialchars(__('admin.modules.announcements.audience_members')) ?></span>
                                        </span>
                                        <span class="custom-select-check opacity-0" data-select-check><i class="fa-solid fa-check text-[10px] text-brand-500"></i></span>
                                    </li>
                                </ul>
                            </div>
                        </div>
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
