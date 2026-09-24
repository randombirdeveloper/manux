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

<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-sliders"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('admin.modules.settings.title')) ?></span>
                </h1>
                <p class="admin-page-hero__subtitle"><?= sanitize(__('admin.modules.settings.subtitle')) ?></p>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <a href="<?= route('admin.localization.index') ?>" class="admin-btn admin-btn--secondary">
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

    <form action="<?= route('admin.settings.store') ?>" method="POST" class="admin-settings-layout">
        <?= csrf_field() ?>

        <aside class="admin-settings-sidebar">
            <div class="admin-panel">
                <nav class="admin-settings-nav" aria-label="<?= sanitize(__('admin.modules.settings.tabs_label')) ?>">
                    <?php $isFirst = true; foreach ($tabs as $tabId => $tab): ?>
                        <button type="button"
                                data-tab-target="<?= $tabId ?>"
                                role="tab"
                                aria-selected="<?= $isFirst ? 'true' : 'false' ?>"
                                aria-controls="tab-panel-<?= $tabId ?>"
                                class="admin-settings-tab-btn <?= $isFirst ? 'active-tab' : '' ?>">
                            <i class="<?= $tab['icon'] ?>"></i>
                            <span><?= $tab['title'] ?></span>
                        </button>
                    <?php $isFirst = false; endforeach; ?>
                </nav>
            </div>
        </aside>

        <main class="admin-settings-content">
            <?php $isFirst = true; foreach ($tabs as $tabId => $tab): ?>
                <div id="tab-panel-<?= $tabId ?>" role="tabpanel" class="admin-panel admin-settings-panel <?= $isFirst ? '' : 'hidden' ?>">
                    <div class="admin-panel__header">
                        <div class="admin-panel__icon">
                            <i class="<?= $tab['icon'] ?>"></i>
                        </div>
                        <div>
                            <h2 class="admin-panel__title"><?= $tab['title'] ?></h2>
                            <p class="admin-panel__subtitle"><?= sanitize(__('admin.modules.settings.subtitle')) ?></p>
                        </div>
                    </div>

                    <div class="admin-form-fields">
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
                                <div class="admin-field-group" data-footer-bg-manager>
                                    <label for="setting_footer_background_image" class="admin-field-label">
                                        <i class="fa-solid fa-image text-brand-500 mr-1.5"></i><?= sanitize($label) ?>
                                    </label>
                                    <div class="admin-footer-bg-row">
                                        <div class="admin-field-with-icon flex-1">
                                            <span class="admin-field-icon"><i class="fa-solid fa-link"></i></span>
                                            <input type="text"
                                                   id="setting_footer_background_image"
                                                   name="<?= sanitize($fieldName) ?>"
                                                   value="<?= sanitize((string)$val) ?>"
                                                   placeholder="<?= sanitize((string)__('admin.modules.settings.footer_background_image_placeholder')) ?>"
                                                   class="admin-field admin-field--with-icon" />
                                        </div>
                                        <div class="flex items-center gap-2 flex-shrink-0">
                                            <input type="file" id="footer_bg_upload_input" accept="image/jpeg,image/png,image/webp,image/gif" class="hidden" />
                                            <button type="button" id="footer_bg_upload_btn" class="admin-btn admin-btn--secondary">
                                                <i class="fa-solid fa-cloud-arrow-up"></i>
                                                <span><?= sanitize((string)__('admin.modules.settings.footer_background_upload')) ?></span>
                                            </button>
                                            <button type="button" id="footer_bg_clear_btn" class="admin-btn admin-btn--secondary <?= empty($val) ? 'hidden' : '' ?>" title="<?= sanitize((string)__('admin.modules.settings.footer_background_remove')) ?>">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div id="footer_bg_preview_wrap" class="admin-footer-bg-preview <?= empty($val) ? 'hidden' : '' ?>">
                                        <img id="footer_bg_preview_img" src="<?= sanitize((string)$val) ?>" alt="<?= sanitize(__('admin.modules.settings.footer_background_preview')) ?>" />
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

            <div class="admin-settings-save-bar">
                <button type="submit" class="admin-btn admin-btn--primary">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span><?= sanitize(__('admin.common.save')) ?></span>
                </button>
            </div>
        </main>
    </form>
</div>
