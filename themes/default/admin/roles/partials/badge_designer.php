<?php

declare(strict_types=1);

use App\Domain\Enums\RoleBadgePreset;
use App\Domain\Enums\ThreadPrefixIcon;
use App\Domain\ValueObjects\RoleBadgeDesign;

$badgeDesign = $badgeDesign ?? new RoleBadgeDesign();
$presets = RoleBadgePreset::options();
$icons = ThreadPrefixIcon::options();
?>

<?php
\App\View\Theme\StyleLoader::getInstance()
    ->enqueue('admin_roles_css')
    ->enqueue('badge_designer_helpers_js')
    ->enqueue('badge_designer_js');
?>

<div id="role-badge-designer"
     data-reset-title="<?= sanitize(__('admin.theme_widget.reset_default')) ?>"
     data-confirm-button="<?= sanitize(__('admin.common.confirm_yes')) ?>"
     data-cancel-button="<?= sanitize(__('admin.common.confirm_no')) ?>"
     data-preview-fallback="<?= sanitize(__('admin.modules.roles.designer_preview_fallback')) ?>"
     class="bg-dark-surface border border-dark-border rounded-2xl p-6 shadow-xl space-y-6">

    <?php \App\Core\FileLoader::include('theme.default.admin_designer_mode_selector', get_defined_vars()); ?>

    <input type="hidden" name="badge_mode" id="designer-mode" value="<?= sanitize($badgeDesign->mode) ?>">
    <input type="hidden" name="badge_bg_color" id="designer-bg-color" value="<?= sanitize($badgeDesign->bgColor) ?>">
    <input type="hidden" name="badge_bg_mode" id="designer-bg-mode" value="<?= sanitize($badgeDesign->bgMode) ?>">
    <input type="hidden" name="badge_bg_color_start" id="designer-bg-color-start" value="<?= sanitize($badgeDesign->bgColorStart) ?>">
    <input type="hidden" name="badge_bg_color_end" id="designer-bg-color-end" value="<?= sanitize($badgeDesign->bgColorEnd) ?>">
    <input type="hidden" name="badge_gradient_angle" id="designer-gradient-angle" value="<?= (int)$badgeDesign->gradientAngle ?>">
    <input type="hidden" name="badge_text_color" id="designer-text-color" value="<?= sanitize($badgeDesign->textColor) ?>">
    <input type="hidden" name="badge_border_color" id="designer-border-color" value="<?= sanitize($badgeDesign->borderColor) ?>">
    <input type="hidden" name="badge_border_width" id="designer-border-width" value="<?= (int)$badgeDesign->borderWidth ?>">
    <input type="hidden" name="badge_border_style" id="designer-border-style" value="<?= sanitize($badgeDesign->borderStyle) ?>">
    <input type="hidden" name="badge_border_radius" id="designer-border-radius" value="<?= (int)$badgeDesign->borderRadius ?>">
    <input type="hidden" name="badge_padding_x" id="designer-padding-x" value="<?= (int)$badgeDesign->paddingX ?>">
    <input type="hidden" name="badge_padding_y" id="designer-padding-y" value="<?= (int)$badgeDesign->paddingY ?>">
    <input type="hidden" name="badge_font_size" id="designer-font-size" value="<?= (int)$badgeDesign->fontSize ?>">
    <input type="hidden" name="badge_letter_spacing" id="designer-letter-spacing" value="<?= (int)$badgeDesign->letterSpacing ?>">
    <input type="hidden" name="badge_icon" id="designer-icon" value="<?= sanitize($badgeDesign->icon) ?>">
    <input type="hidden" name="badge_watermark" id="designer-watermark" value="<?= sanitize($badgeDesign->watermarkText) ?>">
    <input type="hidden" name="badge_watermark_opacity" id="designer-watermark-opacity" value="<?= (float)$badgeDesign->watermarkOpacity ?>">
    <input type="hidden" name="badge_effect" id="designer-effect" value="<?= sanitize($badgeDesign->effect) ?>">
    <input type="hidden" name="badge_icon_pos_x" id="designer-icon-pos-x" value="<?= (int)$badgeDesign->iconPosX ?>">
    <input type="hidden" name="badge_icon_pos_y" id="designer-icon-pos-y" value="<?= (int)$badgeDesign->iconPosY ?>">

    <div class="role-designer-grid">
        <div class="role-designer-left space-y-5">
            <div id="container-visual-designer" class="<?= $badgeDesign->mode === 'html' ? 'hidden' : '' ?> space-y-5">
                <div class="flex items-center gap-1 bg-dark-bg p-1 rounded-xl border border-dark-border">
                    <button type="button" data-designer-tab="tab-colors" class="btn-designer-tab px-3.5 py-1.5 rounded-lg text-xs font-bold text-white bg-brand-600 shadow-sm transition-all flex items-center gap-1.5 cursor-pointer border-0">
                        <i class="fa-solid fa-palette text-[11px]"></i>
                        <span><?= sanitize(__('admin.modules.roles.designer_tab_colors')) ?></span>
                    </button>
                    <button type="button" data-designer-tab="tab-spacing" class="btn-designer-tab px-3.5 py-1.5 rounded-lg text-xs font-bold text-dark-muted hover:text-white transition-all flex items-center gap-1.5 cursor-pointer border-0">
                        <i class="fa-solid fa-ruler-combined text-[11px]"></i>
                        <span><?= sanitize(__('admin.modules.roles.designer_tab_spacing')) ?></span>
                    </button>
                    <button type="button" data-designer-tab="tab-borders" class="btn-designer-tab px-3.5 py-1.5 rounded-lg text-xs font-bold text-dark-muted hover:text-white transition-all flex items-center gap-1.5 cursor-pointer border-0">
                        <i class="fa-solid fa-border-all text-[11px]"></i>
                        <span><?= sanitize(__('admin.modules.roles.designer_tab_borders')) ?></span>
                    </button>
                    <button type="button" data-designer-tab="tab-effects" class="btn-designer-tab px-3.5 py-1.5 rounded-lg text-xs font-bold text-dark-muted hover:text-white transition-all flex items-center gap-1.5 cursor-pointer border-0">
                        <i class="fa-solid fa-icons text-[11px]"></i>
                        <span><?= sanitize(__('admin.modules.roles.designer_tab_effects')) ?></span>
                    </button>
                </div>

                <?php \App\Core\FileLoader::include('theme.default.admin_designer_preset_panel', get_defined_vars()); ?>
                <?php \App\Core\FileLoader::include('theme.default.admin_designer_controls', get_defined_vars()); ?>
                <?php \App\Core\FileLoader::include('theme.default.admin_designer_icon_picker', get_defined_vars()); ?>
            </div>

            <?php \App\Core\FileLoader::include('theme.default.admin_designer_html_editor', get_defined_vars()); ?>
        </div>

        <?php \App\Core\FileLoader::include('theme.default.admin_designer_preview', get_defined_vars()); ?>
    </div>
</div>

