<?php

declare(strict_types=1);

$currentTenant = (string)($policy->tenant_id ?? 'default');
$rev = (int)($policy->revision ?? 1);
?>
<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                    <i class="fa-solid fa-language text-brand-600"></i>
                    <span><?= sanitize((string)__('admin.localization.title')) ?></span>
                </h1>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-mono font-bold bg-brand-600/10 text-brand-400 border border-brand-600/20">
                    <i class="fa-solid fa-code-commit text-[10px]"></i>
                    <span><?= sanitize((string)__('admin.localization.revision', ['rev' => (string)$rev])) ?></span>
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-mono font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                    <i class="fa-solid fa-building text-[10px]"></i>
                    <span><?= sanitize($currentTenant) ?></span>
                </span>
            </div>
            <p class="text-xs text-dark-muted m-0 mt-1">
                <?= sanitize((string)__('admin.localization.subtitle')) ?>
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="<?= route('admin.languages') ?>" class="btn btn-secondary text-xs flex items-center gap-2">
                <i class="fa-solid fa-earth-americas"></i>
                <span><?= sanitize((string)__('admin.localization.languages_btn')) ?></span>
            </a>
            <a href="<?= route('admin.settings') ?>" class="btn btn-secondary text-xs flex items-center gap-2">
                <i class="fa-solid fa-sliders"></i>
                <span><?= sanitize((string)__('admin.localization.settings_btn')) ?></span>
            </a>
        </div>
    </div>

    <form id="localization-form" action="<?= route('admin.localization.update') ?>" method="POST" data-preview-url="<?= route('admin.localization.preview') ?>" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <?= csrf_field() ?>
        <input type="hidden" name="revision" value="<?= $rev ?>" id="field-revision">

        <div class="lg:col-span-7 space-y-6">

            <div class="bg-dark-card border border-dark-border rounded-xl p-6 shadow-sm space-y-5">
                <div class="border-b border-dark-border pb-4 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-brand-600/10 text-brand-400 flex items-center justify-center border border-brand-600/20">
                            <i class="fa-solid fa-link text-sm"></i>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-white m-0"><?= sanitize((string)__('admin.localization.url_settings')) ?></h2>
                            <p class="text-xs text-dark-muted m-0"><?= sanitize((string)__('admin.localization.url_settings_desc')) ?></p>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label for="url_mode" class="text-xs font-semibold text-white block"><?= sanitize((string)__('admin.localization.url_mode')) ?></label>
                        <select id="url_mode" name="url_mode" class="form-input w-full bg-dark-bg border-dark-border text-white text-xs rounded-lg py-2 px-3">
                            <option value="follow_interface" <?= $policy->url_mode === 'follow_interface' ? 'selected' : '' ?>><?= sanitize((string)__('admin.localization.url_mode_follow')) ?></option>
                            <option value="fixed" <?= $policy->url_mode === 'fixed' ? 'selected' : '' ?>><?= sanitize((string)__('admin.localization.url_mode_fixed')) ?></option>
                        </select>
                        <p class="text-[11px] text-dark-muted"><?= sanitize((string)__('admin.localization.url_mode_help')) ?></p>
                    </div>

                    <div class="space-y-1.5 <?= $policy->url_mode === 'fixed' ? '' : 'hidden' ?>" id="fixed_url_lang_group">
                        <label for="url_fixed_locale" class="text-xs font-semibold text-white block"><?= sanitize((string)__('admin.localization.fixed_url_locale')) ?></label>
                        <select id="url_fixed_locale" name="url_fixed_locale" class="form-input w-full bg-dark-bg border-dark-border text-white text-xs rounded-lg py-2 px-3">
                            <?php foreach ($supportedLanguages as $code => $lang): ?>
                                <option value="<?= sanitize((string)$code) ?>" <?= $policy->url_fixed_locale === $code ? 'selected' : '' ?>>
                                    <?= sanitize((string)($lang['name'] ?? strtoupper((string)$code))) ?> (<?= strtoupper((string)$code) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="text-[11px] text-dark-muted"><?= sanitize((string)__('admin.localization.fixed_url_help')) ?></p>
                    </div>

                    <div class="space-y-1.5">
                        <label for="url_prefix_mode" class="text-xs font-semibold text-white block"><?= sanitize((string)__('admin.localization.prefix_mode')) ?></label>
                        <select id="url_prefix_mode" name="url_prefix_mode" class="form-input w-full bg-dark-bg border-dark-border text-white text-xs rounded-lg py-2 px-3">
                            <option value="all" <?= $policy->url_prefix_mode === 'all' ? 'selected' : '' ?>><?= sanitize((string)__('admin.localization.prefix_all')) ?></option>
                            <option value="except_default" <?= $policy->url_prefix_mode === 'except_default' ? 'selected' : '' ?>><?= sanitize((string)__('admin.localization.prefix_except_default')) ?></option>
                            <option value="none" <?= $policy->url_prefix_mode === 'none' ? 'selected' : '' ?>><?= sanitize((string)__('admin.localization.prefix_none')) ?></option>
                        </select>
                        <p class="text-[11px] text-dark-muted"><?= sanitize((string)__('admin.localization.prefix_help')) ?></p>
                    </div>

                    <div class="space-y-1.5">
                        <label for="url_default_locale" class="text-xs font-semibold text-white block"><?= sanitize((string)__('admin.localization.default_locale')) ?></label>
                        <select id="url_default_locale" name="url_default_locale" class="form-input w-full bg-dark-bg border-dark-border text-white text-xs rounded-lg py-2 px-3">
                            <?php foreach ($supportedLanguages as $code => $lang): ?>
                                <option value="<?= sanitize((string)$code) ?>" <?= $policy->url_default_locale === $code ? 'selected' : '' ?>>
                                    <?= sanitize((string)($lang['name'] ?? strtoupper((string)$code))) ?> (<?= strtoupper((string)$code) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="text-[11px] text-dark-muted"><?= sanitize((string)__('admin.localization.default_locale_help')) ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-dark-card border border-dark-border rounded-xl p-6 shadow-sm space-y-5">
                <div class="border-b border-dark-border pb-4 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-emerald-500/10 text-emerald-400 flex items-center justify-center border border-emerald-500/20">
                            <i class="fa-solid fa-clock text-sm"></i>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-white m-0"><?= sanitize((string)__('admin.localization.date_settings')) ?></h2>
                            <p class="text-xs text-dark-muted m-0"><?= sanitize((string)__('admin.localization.date_settings_desc')) ?></p>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label for="date_mode" class="text-xs font-semibold text-white block"><?= sanitize((string)__('admin.localization.date_mode')) ?></label>
                        <select id="date_mode" name="date_mode" class="form-input w-full bg-dark-bg border-dark-border text-white text-xs rounded-lg py-2 px-3">
                            <option value="interface" <?= $policy->date_mode === 'interface' ? 'selected' : '' ?>><?= sanitize((string)__('admin.localization.date_mode_interface')) ?></option>
                            <option value="fixed_locale" <?= $policy->date_mode === 'fixed_locale' ? 'selected' : '' ?>><?= sanitize((string)__('admin.localization.date_mode_fixed')) ?></option>
                            <option value="numeric" <?= $policy->date_mode === 'numeric' ? 'selected' : '' ?>><?= sanitize((string)__('admin.localization.date_mode_numeric')) ?></option>
                        </select>
                    </div>

                    <div class="space-y-1.5 <?= $policy->date_mode === 'fixed_locale' ? '' : 'hidden' ?>" id="fixed_date_locale_group">
                        <label for="date_fixed_locale" class="text-xs font-semibold text-white block"><?= sanitize((string)__('admin.localization.fixed_date_locale')) ?></label>
                        <select id="date_fixed_locale" name="date_fixed_locale" class="form-input w-full bg-dark-bg border-dark-border text-white text-xs rounded-lg py-2 px-3">
                            <?php
                            $fixedDateOptions = [
                                'en-GB' => 'English - UK (21 September 2026)',
                                'en-US' => 'English - US (September 21, 2026)',
                                'tr-TR' => 'Türkçe - TR (21 Eylül 2026)',
                                'de-DE' => 'Deutsch - DE (21. September 2026)',
                            ];
                            foreach ($fixedDateOptions as $optVal => $optLabel): ?>
                                <option value="<?= sanitize($optVal) ?>" <?= $policy->date_fixed_locale === $optVal ? 'selected' : '' ?>><?= sanitize($optLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="space-y-1.5 <?= $policy->date_mode === 'numeric' ? 'hidden' : '' ?>" id="date_style_group">
                        <label for="date_style" class="text-xs font-semibold text-white block"><?= sanitize((string)__('admin.localization.date_style')) ?></label>
                        <select id="date_style" name="date_style" class="form-input w-full bg-dark-bg border-dark-border text-white text-xs rounded-lg py-2 px-3">
                            <option value="long" <?= $policy->date_style === 'long' ? 'selected' : '' ?>><?= sanitize((string)__('admin.localization.style_long')) ?></option>
                            <option value="medium" <?= $policy->date_style === 'medium' ? 'selected' : '' ?>><?= sanitize((string)__('admin.localization.style_medium')) ?></option>
                            <option value="short" <?= $policy->date_style === 'short' ? 'selected' : '' ?>><?= sanitize((string)__('admin.localization.style_short')) ?></option>
                            <option value="full" <?= $policy->date_style === 'full' ? 'selected' : '' ?>><?= sanitize((string)__('admin.localization.style_full')) ?></option>
                        </select>
                    </div>

                    <div class="space-y-1.5 <?= $policy->date_mode === 'numeric' ? '' : 'hidden' ?>" id="date_numeric_pattern_group">
                        <label for="date_numeric_pattern" class="text-xs font-semibold text-white block"><?= sanitize((string)__('admin.localization.numeric_pattern')) ?></label>
                        <select id="date_numeric_pattern" name="date_numeric_pattern" class="form-input w-full bg-dark-bg border-dark-border text-white text-xs rounded-lg py-2 px-3">
                            <option value="YYYY-MM-DD" <?= $policy->date_numeric_pattern === 'YYYY-MM-DD' ? 'selected' : '' ?>><?= sanitize((string)__('admin.localization.pattern_iso')) ?></option>
                            <option value="DD.MM.YYYY" <?= $policy->date_numeric_pattern === 'DD.MM.YYYY' ? 'selected' : '' ?>>21.09.2026</option>
                            <option value="MM/DD/YYYY" <?= $policy->date_numeric_pattern === 'MM/DD/YYYY' ? 'selected' : '' ?>>09/21/2026</option>
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label for="date_hour_cycle" class="text-xs font-semibold text-white block"><?= sanitize((string)__('admin.localization.hour_cycle')) ?></label>
                        <select id="date_hour_cycle" name="date_hour_cycle" class="form-input w-full bg-dark-bg border-dark-border text-white text-xs rounded-lg py-2 px-3">
                            <option value="locale" <?= $policy->date_hour_cycle === 'locale' ? 'selected' : '' ?>><?= sanitize((string)__('admin.localization.hour_cycle_locale')) ?></option>
                            <option value="24" <?= $policy->date_hour_cycle === '24' ? 'selected' : '' ?>><?= sanitize((string)__('admin.localization.hour_cycle_24')) ?></option>
                            <option value="12" <?= $policy->date_hour_cycle === '12' ? 'selected' : '' ?>><?= sanitize((string)__('admin.localization.hour_cycle_12')) ?></option>
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label for="date_show_seconds" class="text-xs font-semibold text-white block"><?= sanitize((string)__('admin.localization.show_seconds')) ?></label>
                        <select id="date_show_seconds" name="date_show_seconds" class="form-input w-full bg-dark-bg border-dark-border text-white text-xs rounded-lg py-2 px-3">
                            <option value="0" <?= empty($policy->date_show_seconds) ? 'selected' : '' ?>><?= sanitize((string)__('admin.localization.show_seconds_no')) ?></option>
                            <option value="1" <?= !empty($policy->date_show_seconds) ? 'selected' : '' ?>><?= sanitize((string)__('admin.localization.show_seconds_yes')) ?></option>
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label for="date_english_ordinal" class="text-xs font-semibold text-white block"><?= sanitize((string)__('admin.localization.english_ordinal')) ?></label>
                        <select id="date_english_ordinal" name="date_english_ordinal" class="form-input w-full bg-dark-bg border-dark-border text-white text-xs rounded-lg py-2 px-3">
                            <option value="0" <?= empty($policy->date_english_ordinal) ? 'selected' : '' ?>><?= sanitize((string)__('admin.localization.ordinal_disabled')) ?></option>
                            <option value="1" <?= !empty($policy->date_english_ordinal) ? 'selected' : '' ?>><?= sanitize((string)__('admin.localization.ordinal_enabled')) ?></option>
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label for="date_timezone" class="text-xs font-semibold text-white block"><?= sanitize((string)__('admin.localization.timezone')) ?></label>
                        <select id="date_timezone" name="date_timezone" class="form-input w-full bg-dark-bg border-dark-border text-white text-xs rounded-lg py-2 px-3">
                            <?php
                            $tzOptions = [
                                'Europe/Istanbul' => 'Europe/Istanbul (UTC+3)',
                                'UTC' => 'UTC (Coordinated Universal Time)',
                                'Europe/London' => 'Europe/London (GMT/BST)',
                                'Europe/Berlin' => 'Europe/Berlin (CET/CEST)',
                                'America/New_York' => 'America/New_York (EST/EDT)',
                            ];
                            foreach ($tzOptions as $tzVal => $tzLabel): ?>
                                <option value="<?= sanitize($tzVal) ?>" <?= $policy->date_timezone === $tzVal ? 'selected' : '' ?>><?= sanitize($tzLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="border-t border-dark-border pt-4">
                    <label class="flex items-center gap-3 cursor-pointer">
                        <input type="checkbox" name="admin_inherit_date" value="1" <?= !empty($policy->admin_inherit_date) ? 'checked' : '' ?> class="rounded border-dark-border text-brand-600 focus:ring-brand-500">
                        <div>
                            <span class="text-xs font-bold text-white block"><?= sanitize((string)__('admin.localization.admin_inherit')) ?></span>
                            <span class="text-[11px] text-dark-muted block"><?= sanitize((string)__('admin.localization.admin_override_desc')) ?></span>
                        </div>
                    </label>
                </div>
            </div>

            <div class="flex items-center justify-between pt-2">
                <button type="button" id="btn-preview" class="btn btn-secondary text-xs flex items-center gap-2">
                    <i class="fa-solid fa-arrows-rotate"></i>
                    <span><?= sanitize((string)__('admin.localization.live_preview')) ?></span>
                </button>
                <div class="flex items-center gap-3">
                    <button type="submit" id="btn-submit" class="btn btn-primary text-xs flex items-center gap-2">
                        <i class="fa-solid fa-check"></i>
                        <span><?= sanitize((string)__('admin.localization.save_changes')) ?></span>
                    </button>
                </div>
            </div>

        </div>

        <div class="lg:col-span-5 space-y-6">
            <div class="bg-dark-card border border-dark-border rounded-xl p-6 shadow-sm sticky top-6 space-y-5">
                <div class="border-b border-dark-border pb-3 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-eye text-brand-400"></i>
                        <h2 class="text-base font-bold text-white m-0"><?= sanitize((string)__('admin.localization.live_preview')) ?></h2>
                    </div>
                    <span id="preview-status-badge" 
                          data-text-updating="<?= sanitize((string)__('admin.localization.preview_updating')) ?>" 
                          data-text-current="<?= sanitize((string)__('admin.localization.preview_current')) ?>" 
                          data-text-error="<?= sanitize((string)__('admin.localization.preview_error')) ?>" 
                          class="text-[10px] font-mono px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                        <?= sanitize((string)__('admin.localization.preview_current')) ?>
                    </span>
                </div>

                <div class="space-y-3">
                    <h3 class="text-xs font-bold text-white uppercase tracking-wider text-dark-muted flex items-center gap-1.5 m-0">
                        <i class="fa-solid fa-globe"></i>
                        <span><?= sanitize((string)__('admin.localization.sample_urls')) ?></span>
                    </h3>
                    <div class="space-y-2 text-xs font-mono" id="preview-urls-container">
                        <?php foreach (($preview['url_samples'] ?? []) as $key => $sample): ?>
                            <div class="bg-dark-bg p-2.5 rounded-lg border border-dark-border/60 space-y-1.5">
                                <div class="text-[11px] font-sans font-bold text-white flex items-center justify-between">
                                    <span><?= sanitize((string)__($sample['label'] ?? $key)) ?></span>
                                </div>
                                <div class="grid grid-cols-1 gap-1 text-[11px]">
                                    <?php foreach ($supportedLanguages as $code => $lang): ?>
                                        <div class="flex items-center gap-2">
                                            <span class="w-6 text-[10px] text-brand-400 font-bold"><?= strtoupper((string)$code) ?>:</span>
                                            <span class="text-dark-muted truncate"><?= sanitize((string)($sample[$code] ?? '')) ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="space-y-3 pt-2 border-t border-dark-border/60">
                    <h3 class="text-xs font-bold text-white uppercase tracking-wider text-dark-muted flex items-center gap-1.5 m-0">
                        <i class="fa-solid fa-calendar-days"></i>
                        <span><?= sanitize((string)__('admin.localization.sample_dates')) ?></span>
                    </h3>
                    <div class="space-y-2 text-xs" id="preview-dates-container">
                        <?php foreach (($preview['date_samples'] ?? []) as $key => $sample): ?>
                            <div class="bg-dark-bg p-2.5 rounded-lg border border-dark-border/60 space-y-1">
                                <div class="text-[11px] font-bold text-white"><?= sanitize((string)__($sample['label'] ?? $key)) ?></div>
                                <div class="grid grid-cols-1 md:grid-cols-<?= min(4, max(1, count($supportedLanguages))) ?> gap-2 text-[11px]">
                                    <?php foreach ($supportedLanguages as $code => $lang): ?>
                                        <div class="text-dark-muted truncate"><span class="font-bold text-brand-400"><?= strtoupper((string)$code) ?>:</span> <?= sanitize((string)($sample[$code] ?? '')) ?></div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="p-3 bg-brand-600/5 border border-brand-600/20 rounded-lg text-xs space-y-1.5">
                    <div class="font-bold text-brand-400 flex items-center gap-1.5">
                        <i class="fa-solid fa-shield-halved"></i>
                        <span><?= sanitize((string)__('admin.localization.audit_info')) ?></span>
                    </div>
                    <p class="text-[11px] text-dark-muted m-0">
                        <?= sanitize((string)__('admin.localization.audit_desc')) ?>
                    </p>
                </div>
            </div>
        </div>
    </form>
</div>
