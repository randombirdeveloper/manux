<?php

declare(strict_types=1);
use App\Form\FormBuilder;

$tabs = [
    'general' => [
        'title' => __('admin.modules.settings.tab_general'),
        'icon' => 'fa-solid fa-globe',
        'keys' => ['site_name', 'site_url', 'site_description', 'site_footer_text', 'footer_background_image', 'site_keywords', 'site_author', 'pwa_mode'],
    ],
    'system_paths' => [
        'title' => __('admin.modules.settings.tab_paths'),
        'icon' => 'fa-solid fa-folder-tree',
        'keys' => ['assets_dir', 'themes_dir', 'admin_route_prefix'],
    ],
    'security' => [
        'title' => __('admin.modules.settings.tab_security'),
        'icon' => 'fa-solid fa-shield-halved',
        'keys' => ['two_factor_required', 'demo_mode'],
    ],
    'registration_maintenance' => [
        'title' => __('admin.modules.settings.tab_registration'),
        'icon' => 'fa-solid fa-user-lock',
        'keys' => ['registration_open', 'registration_closed_reason', 'registration_email_verification_required', 'email_change_verification_required', 'terms_service_url', 'privacy_policy_url', 'terms_acceptance_required', 'terms_version', 'maintenance_mode', 'maintenance_mode_reason'],
    ],
    'roles_content' => [
        'title' => __('admin.modules.settings.tab_roles'),
        'icon' => 'fa-solid fa-sliders',
        'keys' => ['threads_per_page', 'default_member_role_id', 'default_guest_role_id', 'default_banned_role_id'],
    ],
    'social_profile' => [
        'title' => __('admin.modules.settings.tab_social_profile'),
        'icon' => 'fa-solid fa-user-gear',
        'keys' => ['profile_visitor_limit', 'birthday_format', 'birthday_show_age', 'social_github', 'social_twitter', 'social_linkedin'],
    ],
    'custom_404' => [
        'title' => __('admin.modules.settings.tab_custom_404'),
        'icon' => 'fa-solid fa-file-circle-exclamation',
        'keys' => ['custom_404_title', 'custom_404_content', 'custom_404_css'],
    ],
];
?>

<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-sliders text-brand-600"></i>
                <span><?= sanitize(__('admin.modules.settings.title')) ?></span>
            </h1>
            <p class="text-xs text-dark-muted m-0 mt-1"><?= sanitize(__('admin.modules.settings.subtitle')) ?></p>
        </div>
        <div>
            <a href="<?= route('admin.localization.index') ?>" class="btn btn-secondary text-xs flex items-center gap-2 border border-brand-600/30 text-brand-400 bg-brand-600/10 hover:bg-brand-600/20">
                <i class="fa-solid fa-language"></i>
                <span><?= sanitize((string)__('admin.modules.localization.title')) ?></span>
            </a>
        </div>
    </div>

    <?php if (!empty($successMessage)): ?>
        <div data-swal-type="success" data-swal-toast="true" data-swal-title="<?= sanitize(__('admin.modules.settings.saved_success')) ?>" data-swal-text="<?= sanitize($successMessage) ?>" class="hidden"></div>
    <?php endif; ?>

    <?php if (!empty($errorMessage)): ?>
        <div data-swal-type="error" data-swal-title="<?= sanitize(__('messages.error.title')) ?>" data-swal-text="<?= sanitize($errorMessage) ?>" class="hidden"></div>
    <?php endif; ?>

    
    <form action="<?= route('admin.settings.store') ?>" method="POST" class="flex flex-col md:flex-row gap-6">
        <?= csrf_field() ?>
        
        <aside class="w-full md:w-64 flex-shrink-0">
            <div class="bg-dark-surface border border-dark-border rounded-xl p-3 shadow-md space-y-1 sticky top-6">
                <div class="px-3 py-2 text-xs font-semibold text-dark-muted uppercase tracking-wider">
                    <?= sanitize(__('admin.modules.settings.title')) ?>
                </div>
                <nav class="space-y-1" aria-label="<?= sanitize(__('admin.modules.settings.tabs_label')) ?>">
                    <?php $isFirst = true; foreach ($tabs as $tabId => $tab): ?>
                        <button type="button"
                                data-tab-target="<?= $tabId ?>"
                                class="settings-tab-btn flex items-center gap-3 w-full px-3.5 py-3 text-sm font-medium rounded-lg transition-all duration-200 text-left cursor-pointer <?= $isFirst ? 'bg-brand-600 text-white font-semibold shadow-md shadow-brand-600/20 active-tab' : 'text-dark-muted hover:text-white hover:bg-dark-bg/60' ?>">
                            <i class="<?= $tab['icon'] ?> text-base w-5 text-center transition-colors"></i>
                            <span class="truncate"><?= $tab['title'] ?></span>
                        </button>
                    <?php $isFirst = false; endforeach; ?>
                </nav>
            </div>
        </aside>

        
        <main class="flex-1 bg-dark-surface border border-dark-border rounded-xl p-6 shadow-md min-w-0">
            <?php $isFirst = true; foreach ($tabs as $tabId => $tab): ?>
                <div id="tab-panel-<?= $tabId ?>" class="tab-panel space-y-6 <?= $isFirst ? '' : 'hidden' ?>">
                    <div class="border-b border-dark-border pb-4 flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-brand-600/10 flex items-center justify-center text-brand-600">
                            <i class="<?= $tab['icon'] ?> text-lg"></i>
                        </div>
                        <div>
                            <h2 class="text-lg font-bold text-white m-0"><?= $tab['title'] ?></h2>
                            <p class="text-xs text-dark-muted m-0 mt-0.5"><?= sanitize(__('admin.modules.settings.subtitle')) ?></p>
                        </div>
                    </div>

                    <div class="space-y-5">
                        <?php
                        foreach ($tab['keys'] as $key) {
                            if (!isset($schema[$key])) {
                                continue;
                            }
                            $meta = $schema[$key];
                            $fieldName = "settings[{$key}]";
                            $label = __($meta['label']);
                            $type = $meta['type'];
                            $val = $meta['value'];
                            if (is_string($val) && (str_starts_with($val, 'admin.') || str_starts_with($val, 'messages.')) && function_exists('__')) {
                                $translated = __($val);
                                if ($translated !== $val) {
                                    $val = $translated;
                                }
                            }

                            if ($key === 'footer_background_image') {
                                ?>
                                <div class="form-group space-y-2" data-footer-bg-manager>
                                    <label for="setting_footer_background_image" class="block text-xs font-semibold text-gray-300 uppercase tracking-wider">
                                        <i class="fa-solid fa-image text-brand-500 mr-1.5"></i><?= sanitize($label) ?>
                                    </label>
                                    <div class="flex flex-col sm:flex-row gap-3 items-start sm:items-center">
                                        <div class="relative flex-1 w-full">
                                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-dark-muted">
                                                <i class="fa-solid fa-link text-xs"></i>
                                            </span>
                                            <input type="text"
                                                   id="setting_footer_background_image"
                                                   name="<?= sanitize($fieldName) ?>"
                                                   value="<?= sanitize((string)$val) ?>"
                                                   placeholder="<?= sanitize((string)__('admin.modules.settings.footer_background_image_placeholder')) ?>"
                                                   class="input w-full pl-9 pr-3 py-2 text-sm bg-dark-bg border border-dark-border rounded-lg text-white placeholder-dark-muted focus:border-brand-500 focus:outline-none transition-colors" />
                                        </div>
                                        <div class="flex items-center gap-2 flex-shrink-0">
                                            <input type="file" id="footer_bg_upload_input" accept="image/jpeg,image/png,image/webp,image/gif" class="hidden" />
                                            <button type="button" id="footer_bg_upload_btn" class="btn btn-secondary px-3.5 py-2 text-xs flex items-center gap-2 border border-brand-600/30 text-brand-400 bg-brand-600/10 hover:bg-brand-600/20 rounded-lg cursor-pointer">
                                                <i class="fa-solid fa-cloud-arrow-up"></i>
                                                <span><?= sanitize((string)__('admin.modules.settings.footer_background_upload')) ?></span>
                                            </button>
                                            <button type="button" id="footer_bg_clear_btn" class="btn btn-secondary px-3 py-2 text-xs flex items-center gap-1.5 border border-dark-border text-dark-muted hover:text-rose-400 rounded-lg cursor-pointer <?= empty($val) ? 'hidden' : '' ?>" title="<?= sanitize((string)__('admin.modules.settings.footer_background_remove')) ?>">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div id="footer_bg_preview_wrap" class="mt-2 <?= empty($val) ? 'hidden' : '' ?>">
                                        <div class="relative inline-block border border-dark-border rounded-lg overflow-hidden max-h-28 bg-dark-bg">
                                            <img id="footer_bg_preview_img" src="<?= sanitize((string)$val) ?>" alt="<?= sanitize(__('admin.modules.settings.footer_background_preview')) ?>" class="max-h-24 max-w-xs object-cover block" />
                                        </div>
                                    </div>
                                </div>
                                <?php
                                continue;
                            }

                            $subForm = FormBuilder::create('', 'POST');
                            switch ($type) {
                                case 'boolean':
                                    $subForm->toggle($fieldName, [
                                        'label' => $label,
                                        'checked' => (bool)$val,
                                    ]);
                                    break;

                                case 'number':
                                    $subForm->number($fieldName, [
                                        'label' => $label,
                                        'value' => $val,
                                        'icon' => 'fa-hashtag',
                                    ]);
                                    break;

                                case 'role_select':
                                    $subForm->select($fieldName, $rolesOptions ?? [], [
                                        'label' => $label,
                                        'value' => (int)$val,
                                        'custom' => true,
                                        'icon' => 'fa-user-shield',
                                    ]);
                                    break;

                                case 'select':
                                    $options = [];
                                    foreach (($meta['options'] ?? []) as $optKey => $optLabel) {
                                        $options[$optKey] = function_exists('__') ? __($optLabel) : $optLabel;
                                    }
                                    $subForm->select($fieldName, $options, [
                                        'label' => $label,
                                        'value' => (string)$val,
                                        'custom' => true,
                                        'icon' => 'fa-mobile-screen',
                                    ]);
                                    break;

                                case 'textarea':
                                    $subForm->textarea($fieldName, [
                                        'label' => $label,
                                        'value' => (string)$val,
                                        'rows' => 4,
                                    ]);
                                    break;

                                default:
                                    $subForm->text($fieldName, [
                                        'label' => $label,
                                        'value' => (string)$val,
                                        'icon' => 'fa-gear',
                                    ]);
                                    break;
                            }
                            echo $subForm->renderFieldsOnly();
                        }
                        ?>
                    </div>
                </div>
            <?php $isFirst = false; endforeach; ?>

            
            <div class="mt-8 pt-5 border-t border-dark-border flex items-center justify-end">
                <button type="submit" class="px-6 py-2.5 bg-brand-600 hover:bg-brand-700 text-white font-medium text-sm rounded-lg shadow-md shadow-brand-600/20 transition-all flex items-center gap-2 cursor-pointer">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span><?= sanitize(__('admin.common.save')) ?></span>
                </button>
            </div>
        </main>
    </form>
</div>
