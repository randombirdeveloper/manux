<?php

declare(strict_types=1);
?>

<div class="admin-page-container" id="migration-wizard-app" data-run-uuid="<?= sanitize((string)($uuid ?? '')) ?>">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-wand-magic-sparkles text-brand-400 text-2xl"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('migration.wizard_title')) ?></span>
                </h1>
                <p class="text-sm text-dark-muted mt-1">
                    <?= sanitize(__('migration.wizard_subtitle')) ?>
                </p>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <a href="<?= route('admin.migration') ?>" class="admin-btn admin-btn--secondary">
                <i class="fa-solid fa-arrow-left mr-1.5"></i>
                <span><?= sanitize(__('migration.back_to_dashboard')) ?></span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-5 gap-3 mt-6 mb-8" id="wizard-steps-indicator">
        <div class="p-3.5 rounded-xl border border-brand-500/30 bg-brand-500/10 text-brand-400 flex items-center gap-3" data-step-nav="1">
            <span class="w-7 h-7 rounded-full bg-brand-500 text-white font-bold text-xs flex items-center justify-center">1</span>
            <span class="text-xs font-semibold"><?= sanitize(__('migration.step1_source')) ?></span>
        </div>
        <div class="p-3.5 rounded-xl border border-dark-border bg-dark-card text-dark-muted flex items-center gap-3" data-step-nav="2">
            <span class="w-7 h-7 rounded-full bg-dark-border text-dark-muted font-bold text-xs flex items-center justify-center">2</span>
            <span class="text-xs font-semibold"><?= sanitize(__('migration.step2_analysis')) ?></span>
        </div>
        <div class="p-3.5 rounded-xl border border-dark-border bg-dark-card text-dark-muted flex items-center gap-3" data-step-nav="3">
            <span class="w-7 h-7 rounded-full bg-dark-border text-dark-muted font-bold text-xs flex items-center justify-center">3</span>
            <span class="text-xs font-semibold"><?= sanitize(__('migration.step3_mapping')) ?></span>
        </div>
        <div class="p-3.5 rounded-xl border border-dark-border bg-dark-card text-dark-muted flex items-center gap-3" data-step-nav="4">
            <span class="w-7 h-7 rounded-full bg-dark-border text-dark-muted font-bold text-xs flex items-center justify-center">4</span>
            <span class="text-xs font-semibold"><?= sanitize(__('migration.step4_execution')) ?></span>
        </div>
        <div class="p-3.5 rounded-xl border border-dark-border bg-dark-card text-dark-muted flex items-center gap-3" data-step-nav="5">
            <span class="w-7 h-7 rounded-full bg-dark-border text-dark-muted font-bold text-xs flex items-center justify-center">5</span>
            <span class="text-xs font-semibold"><?= sanitize(__('migration.step5_cutover')) ?></span>
        </div>
    </div>

    <div class="admin-card p-6" id="wizard-step-1">
        <h2 class="text-lg font-bold text-white mb-4"><?= sanitize(__('migration.select_platform_source')) ?></h2>
        <form id="form-step-1" class="space-y-4">
            <div>
                <label class="block text-xs font-semibold text-dark-muted uppercase mb-2"><?= sanitize(__('migration.source_platform')) ?></label>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <label class="p-4 rounded-xl border border-dark-border bg-dark-bg cursor-pointer hover:border-brand-500 transition-all flex flex-col items-center gap-2 text-center">
                        <input type="radio" name="platform" value="mybb" checked class="text-brand-500">
                        <span class="font-bold text-sm text-white"><?= sanitize(__('migration.platform_mybb')) ?></span>
                    </label>
                    <label class="p-4 rounded-xl border border-dark-border bg-dark-bg cursor-pointer hover:border-brand-500 transition-all flex flex-col items-center gap-2 text-center">
                        <input type="radio" name="platform" value="xenforo" class="text-brand-500">
                        <span class="font-bold text-sm text-white"><?= sanitize(__('migration.platform_xenforo')) ?></span>
                    </label>
                    <label class="p-4 rounded-xl border border-dark-border bg-dark-bg cursor-pointer hover:border-brand-500 transition-all flex flex-col items-center gap-2 text-center">
                        <input type="radio" name="platform" value="vbulletin34" class="text-brand-500">
                        <span class="font-bold text-sm text-white"><?= sanitize(__('migration.platform_vbulletin34')) ?></span>
                    </label>
                    <label class="p-4 rounded-xl border border-dark-border bg-dark-bg cursor-pointer hover:border-brand-500 transition-all flex flex-col items-center gap-2 text-center">
                        <input type="radio" name="platform" value="vbulletin56" class="text-brand-500">
                        <span class="font-bold text-sm text-white"><?= sanitize(__('migration.platform_vbulletin56')) ?></span>
                    </label>
                </div>
            </div>

            <div class="pt-3">
                <label class="block text-xs font-semibold text-dark-muted uppercase mb-2"><?= sanitize(__('migration.migration_mode')) ?></label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="p-4 rounded-xl border border-dark-border bg-dark-bg cursor-pointer hover:border-brand-500 transition-all">
                        <div class="flex items-center gap-2">
                            <input type="radio" name="mode" value="one_off" checked class="text-brand-500">
                            <span class="font-bold text-sm text-white"><?= sanitize(__('migration.mode_one_off')) ?></span>
                        </div>
                        <p class="text-xs text-dark-muted mt-2"><?= sanitize(__('migration.mode_one_off_desc')) ?></p>
                    </label>
                    <label class="p-4 rounded-xl border border-dark-border bg-dark-bg cursor-pointer hover:border-brand-500 transition-all">
                        <div class="flex items-center gap-2">
                            <input type="radio" name="mode" value="low_downtime" class="text-brand-500">
                            <span class="font-bold text-sm text-white"><?= sanitize(__('migration.mode_low_downtime')) ?></span>
                        </div>
                        <p class="text-xs text-dark-muted mt-2"><?= sanitize(__('migration.mode_low_downtime_desc')) ?></p>
                    </label>
                </div>
            </div>

            <div class="pt-3 grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-dark-muted mb-1"><?= sanitize(__('migration.db_host')) ?></label>
                    <input type="text" name="host" value="127.0.0.1" class="admin-input w-full">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-dark-muted mb-1"><?= sanitize(__('migration.db_port')) ?></label>
                    <input type="number" name="port" value="3306" class="admin-input w-full">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-dark-muted mb-1"><?= sanitize(__('migration.db_name')) ?></label>
                    <input type="text" name="database" placeholder="<?= sanitize(__('migration.placeholder_db_name')) ?>" class="admin-input w-full">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-dark-muted mb-1"><?= sanitize(__('migration.db_user')) ?></label>
                    <input type="text" name="username" value="root" class="admin-input w-full">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-dark-muted mb-1"><?= sanitize(__('migration.db_password')) ?></label>
                    <input type="password" name="password" class="admin-input w-full">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-dark-muted mb-1"><?= sanitize(__('migration.table_prefix')) ?></label>
                    <input type="text" name="table_prefix" placeholder="<?= sanitize(__('migration.placeholder_table_prefix')) ?>" class="admin-input w-full">
                </div>
            </div>

            <div class="pt-4 flex justify-end">
                <button type="button" id="btn-submit-step-1" class="admin-btn admin-btn--primary">
                    <span><?= sanitize(__('migration.start_analysis')) ?></span>
                    <i class="fa-solid fa-arrow-right ml-1.5"></i>
                </button>
            </div>
        </form>
    </div>

    <div class="admin-card p-6 hidden" id="wizard-step-2">
        <h2 class="text-lg font-bold text-white mb-4"><?= sanitize(__('migration.step2_analysis')) ?></h2>
        <div id="analysis-results" class="space-y-4"></div>
        <div class="pt-4 flex justify-between">
            <button type="button" id="btn-back-step-2" class="admin-btn admin-btn--secondary">
                <i class="fa-solid fa-arrow-left mr-1.5"></i>
                <span><?= sanitize(__('admin.common.back')) ?></span>
            </button>
            <button type="button" id="btn-next-step-2" class="admin-btn admin-btn--primary">
                <span><?= sanitize(__('admin.common.next')) ?></span>
                <i class="fa-solid fa-arrow-right ml-1.5"></i>
            </button>
        </div>
    </div>

    <div class="admin-card p-6 hidden" id="wizard-step-3">
        <h2 class="text-lg font-bold text-white mb-4"><?= sanitize(__('migration.step3_mapping')) ?></h2>
        <div id="mapping-options" class="space-y-4"></div>
        <div class="pt-4 flex justify-between">
            <button type="button" id="btn-back-step-3" class="admin-btn admin-btn--secondary">
                <i class="fa-solid fa-arrow-left mr-1.5"></i>
                <span><?= sanitize(__('admin.common.back')) ?></span>
            </button>
            <button type="button" id="btn-start-migration" class="admin-btn admin-btn--primary">
                <span><?= sanitize(__('migration.start_migration_btn')) ?></span>
                <i class="fa-solid fa-play ml-1.5"></i>
            </button>
        </div>
    </div>

    <div class="admin-card p-6 hidden" id="wizard-step-4">
        <h2 class="text-lg font-bold text-white mb-4"><?= sanitize(__('migration.migration_in_progress')) ?></h2>
        <div id="progress-container" class="space-y-4"></div>
    </div>

    <div class="admin-card p-6 hidden" id="wizard-step-5">
        <h2 class="text-lg font-bold text-white mb-4"><?= sanitize(__('migration.verification_and_cutover')) ?></h2>
        <div id="cutover-container" class="space-y-4"></div>
    </div>
</div>
