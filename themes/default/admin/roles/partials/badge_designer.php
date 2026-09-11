<?php

declare(strict_types=1);

use App\Domain\Enums\RoleBadgePreset;
use App\Domain\Enums\ThreadPrefixIcon;
use App\Domain\ValueObjects\RoleBadgeDesign;

$badgeDesign = $badgeDesign ?? new RoleBadgeDesign();
$presets = RoleBadgePreset::options();
$icons = ThreadPrefixIcon::options();
?>

<link rel="stylesheet" href="<?= asset('css/admin-roles.css') ?>">

<div id="role-badge-designer"
     data-reset-title="<?= htmlspecialchars(__('admin.theme_widget.reset_default'), ENT_QUOTES, 'UTF-8') ?>"
     data-confirm-button="<?= htmlspecialchars(__('admin.common.confirm_yes'), ENT_QUOTES, 'UTF-8') ?>"
     data-cancel-button="<?= htmlspecialchars(__('admin.common.confirm_no'), ENT_QUOTES, 'UTF-8') ?>"
     data-preview-fallback="<?= htmlspecialchars(__('admin.modules.roles.designer_preview_fallback'), ENT_QUOTES, 'UTF-8') ?>"
     class="bg-dark-surface border border-dark-border rounded-2xl p-6 shadow-xl space-y-6">

    <?php \App\View\ViewRenderer::include(__DIR__ . '/designer_mode_selector.php', get_defined_vars()); ?>

    <input type="hidden" name="badge_mode" id="designer-mode" value="<?= htmlspecialchars($badgeDesign->mode, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="badge_bg_color" id="designer-bg-color" value="<?= htmlspecialchars($badgeDesign->bgColor, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="badge_bg_mode" id="designer-bg-mode" value="<?= htmlspecialchars($badgeDesign->bgMode, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="badge_bg_color_start" id="designer-bg-color-start" value="<?= htmlspecialchars($badgeDesign->bgColorStart, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="badge_bg_color_end" id="designer-bg-color-end" value="<?= htmlspecialchars($badgeDesign->bgColorEnd, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="badge_gradient_angle" id="designer-gradient-angle" value="<?= (int)$badgeDesign->gradientAngle ?>">
    <input type="hidden" name="badge_text_color" id="designer-text-color" value="<?= htmlspecialchars($badgeDesign->textColor, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="badge_border_color" id="designer-border-color" value="<?= htmlspecialchars($badgeDesign->borderColor, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="badge_border_width" id="designer-border-width" value="<?= (int)$badgeDesign->borderWidth ?>">
    <input type="hidden" name="badge_border_style" id="designer-border-style" value="<?= htmlspecialchars($badgeDesign->borderStyle, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="badge_border_radius" id="designer-border-radius" value="<?= (int)$badgeDesign->borderRadius ?>">
    <input type="hidden" name="badge_padding_x" id="designer-padding-x" value="<?= (int)$badgeDesign->paddingX ?>">
    <input type="hidden" name="badge_padding_y" id="designer-padding-y" value="<?= (int)$badgeDesign->paddingY ?>">
    <input type="hidden" name="badge_font_size" id="designer-font-size" value="<?= (int)$badgeDesign->fontSize ?>">
    <input type="hidden" name="badge_letter_spacing" id="designer-letter-spacing" value="<?= (int)$badgeDesign->letterSpacing ?>">
    <input type="hidden" name="badge_icon" id="designer-icon" value="<?= htmlspecialchars($badgeDesign->icon, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="badge_watermark" id="designer-watermark" value="<?= htmlspecialchars($badgeDesign->watermarkText, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="badge_watermark_opacity" id="designer-watermark-opacity" value="<?= (float)$badgeDesign->watermarkOpacity ?>">
    <input type="hidden" name="badge_effect" id="designer-effect" value="<?= htmlspecialchars($badgeDesign->effect, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="badge_icon_pos_x" id="designer-icon-pos-x" value="<?= (int)$badgeDesign->iconPosX ?>">
    <input type="hidden" name="badge_icon_pos_y" id="designer-icon-pos-y" value="<?= (int)$badgeDesign->iconPosY ?>">

    <div class="role-designer-grid">
        <div class="role-designer-left space-y-5">
            <div id="container-visual-designer" class="<?= $badgeDesign->mode === 'html' ? 'hidden' : '' ?> space-y-5">
                <div class="flex items-center gap-1 bg-dark-bg p-1 rounded-xl border border-dark-border">
                    <button type="button" data-designer-tab="tab-colors" class="btn-designer-tab px-3.5 py-1.5 rounded-lg text-xs font-bold text-white bg-brand-600 shadow-sm transition-all flex items-center gap-1.5 cursor-pointer border-0">
                        <i class="fa-solid fa-palette text-[11px]"></i>
                        <span><?= htmlspecialchars(__('admin.modules.roles.designer_tab_colors'), ENT_QUOTES, 'UTF-8') ?></span>
                    </button>
                    <button type="button" data-designer-tab="tab-spacing" class="btn-designer-tab px-3.5 py-1.5 rounded-lg text-xs font-bold text-dark-muted hover:text-white transition-all flex items-center gap-1.5 cursor-pointer border-0">
                        <i class="fa-solid fa-ruler-combined text-[11px]"></i>
                        <span><?= htmlspecialchars(__('admin.modules.roles.designer_tab_spacing'), ENT_QUOTES, 'UTF-8') ?></span>
                    </button>
                    <button type="button" data-designer-tab="tab-borders" class="btn-designer-tab px-3.5 py-1.5 rounded-lg text-xs font-bold text-dark-muted hover:text-white transition-all flex items-center gap-1.5 cursor-pointer border-0">
                        <i class="fa-solid fa-border-all text-[11px]"></i>
                        <span><?= htmlspecialchars(__('admin.modules.roles.designer_tab_borders'), ENT_QUOTES, 'UTF-8') ?></span>
                    </button>
                    <button type="button" data-designer-tab="tab-effects" class="btn-designer-tab px-3.5 py-1.5 rounded-lg text-xs font-bold text-dark-muted hover:text-white transition-all flex items-center gap-1.5 cursor-pointer border-0">
                        <i class="fa-solid fa-icons text-[11px]"></i>
                        <span><?= htmlspecialchars(__('admin.modules.roles.designer_tab_effects'), ENT_QUOTES, 'UTF-8') ?></span>
                    </button>
                </div>

                <?php \App\View\ViewRenderer::include(__DIR__ . '/designer_preset_panel.php', get_defined_vars()); ?>
                <?php \App\View\ViewRenderer::include(__DIR__ . '/designer_controls.php', get_defined_vars()); ?>
                <?php \App\View\ViewRenderer::include(__DIR__ . '/designer_icon_picker.php', get_defined_vars()); ?>
            </div>

            <?php \App\View\ViewRenderer::include(__DIR__ . '/designer_html_editor.php', get_defined_vars()); ?>
        </div>

        <?php \App\View\ViewRenderer::include(__DIR__ . '/designer_preview.php', get_defined_vars()); ?>
    </div>
</div>
<script src="<?= asset('js/badge-designer.js') ?>"></script>
