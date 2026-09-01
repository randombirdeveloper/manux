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

<div id="role-badge-designer" class="bg-dark-surface border border-dark-border rounded-2xl p-6 shadow-xl space-y-6">
    <!-- Main Header Mode Switcher Tabs -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between border-b border-dark-border pb-4 gap-4">
        <div>
            <h2 class="text-lg font-bold text-white flex items-center gap-2 m-0">
                <i class="fa-solid fa-wand-magic-sparkles text-brand-500"></i>
                <span><?= htmlspecialchars(__('admin.modules.roles.badge_designer'), ENT_QUOTES, 'UTF-8') ?></span>
            </h2>
            <p class="text-xs text-dark-muted mt-1 m-0">
                Görsel tasarımcı modunu veya tamamen özgür custom HTML kod modunu seçebilirsiniz.
            </p>
        </div>

        <!-- Mode Switcher Buttons -->
        <div class="flex items-center gap-2">
            <div class="flex items-center gap-1 bg-dark-bg p-1 rounded-xl border border-dark-border">
                <button type="button" id="btn-mode-designer" class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer border-0 <?= $badgeDesign->mode !== 'html' ? 'bg-brand-600 text-white shadow-sm' : 'text-dark-muted hover:text-white' ?>">
                    <i class="fa-solid fa-palette text-[11px]"></i>
                    <span>Görsel Tasarımcı</span>
                </button>
                <button type="button" id="btn-mode-html" class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer border-0 <?= $badgeDesign->mode === 'html' ? 'bg-brand-600 text-white shadow-sm' : 'text-dark-muted hover:text-white' ?>">
                    <i class="fa-solid fa-code text-[11px]"></i>
                    <span>Özgür HTML Kodu</span>
                </button>
            </div>

            <!-- Reset Button -->
            <button type="button" id="btn-reset-designer" class="px-3 py-1.5 rounded-xl border border-dark-border bg-dark-bg text-dark-muted hover:text-rose-400 hover:border-rose-500/40 text-xs font-semibold transition-all flex items-center gap-1.5 cursor-pointer" title="Tüm Değerleri Varsayılana Sıfırla">
                <i class="fa-solid fa-rotate-left text-[11px]"></i>
                <span>Sıfırla</span>
            </button>
        </div>
    </div>

    <!-- Hidden Design Fields -->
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
        <!-- Left Controls Column (Controls) -->
        <div class="role-designer-left space-y-5">
            
            <!-- MODE 1: VISUAL DESIGNER CONTROLS -->
            <div id="container-visual-designer" class="<?= $badgeDesign->mode === 'html' ? 'hidden' : '' ?> space-y-5">
                <!-- Inner Sub Tabs -->
                <div class="flex items-center gap-1 bg-dark-bg p-1 rounded-xl border border-dark-border">
                    <button type="button" data-designer-tab="tab-colors" class="btn-designer-tab px-3.5 py-1.5 rounded-lg text-xs font-bold text-white bg-brand-600 shadow-sm transition-all flex items-center gap-1.5 cursor-pointer border-0">
                        <i class="fa-solid fa-palette text-[11px]"></i>
                        <span>Renk &amp; Gradient</span>
                    </button>

                    <button type="button" data-designer-tab="tab-spacing" class="btn-designer-tab px-3.5 py-1.5 rounded-lg text-xs font-bold text-dark-muted hover:text-white transition-all flex items-center gap-1.5 cursor-pointer border-0">
                        <i class="fa-solid fa-ruler-combined text-[11px]"></i>
                        <span>Padding &amp; Boyut</span>
                    </button>
                    <button type="button" data-designer-tab="tab-borders" class="btn-designer-tab px-3.5 py-1.5 rounded-lg text-xs font-bold text-dark-muted hover:text-white transition-all flex items-center gap-1.5 cursor-pointer border-0">
                        <i class="fa-solid fa-border-all text-[11px]"></i>
                        <span>Kenarlık &amp; Stil</span>
                    </button>
                    <button type="button" data-designer-tab="tab-effects" class="btn-designer-tab px-3.5 py-1.5 rounded-lg text-xs font-bold text-dark-muted hover:text-white transition-all flex items-center gap-1.5 cursor-pointer border-0">
                        <i class="fa-solid fa-icons text-[11px]"></i>
                        <span>İkon &amp; Efekt</span>
                    </button>
                </div>

                <!-- TAB 1: COLORS & GRADIENT -->
                <div id="tab-colors" class="designer-tab-content space-y-5">
                    <!-- Circular Swatches (Theme Customizer Style) -->
                    <div class="p-4 bg-dark-bg border border-dark-border rounded-2xl space-y-3">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-bold uppercase tracking-wider text-dark-muted flex items-center gap-2">
                                <i class="fa-solid fa-circle-dot text-brand-500"></i>
                                <span><?= htmlspecialchars(__('admin.modules.roles.designer_presets'), ENT_QUOTES, 'UTF-8') ?></span>
                            </label>
                            <span class="text-[10px] text-dark-muted font-medium">Hızlı Renk Seçimi</span>
                        </div>

                        <!-- Circular Swatch Buttons Grid -->
                        <div class="flex items-center gap-3 flex-wrap pt-1">
                            <?php foreach ($presets as $key => $preset): ?>
                                <button type="button"
                                        title="<?= htmlspecialchars($preset['name'], ENT_QUOTES, 'UTF-8') ?>"
                                        class="btn-badge-preset w-10 h-10 rounded-full border-2 border-dark-border shadow-md transition-all hover:scale-110 active:scale-95 flex items-center justify-center text-white cursor-pointer relative"
                                        data-dynamic-bg="<?= htmlspecialchars($preset['styles']['bg_color'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-preset-key="<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>"
                                        data-bg="<?= htmlspecialchars($preset['styles']['bg_color'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-text="<?= htmlspecialchars($preset['styles']['text_color'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-border="<?= htmlspecialchars($preset['styles']['border_color'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-radius="<?= (int)$preset['styles']['border_radius'] ?>"
                                        data-effect="<?= htmlspecialchars($preset['styles']['effect'], ENT_QUOTES, 'UTF-8') ?>">
                                    <i class="fa-solid fa-check text-xs opacity-0 preset-check-icon transition-opacity drop-shadow"></i>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Custom Background Mode Helper Card -->
                    <div class="p-4 bg-dark-bg border border-dark-border rounded-2xl space-y-3">
                        <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted">
                            Arka Plan Modu &amp; Renk Oluşturucu
                        </label>
                        <div class="designer-btn-grid-3">
                            <button type="button" data-bg-mode="solid" class="btn-bg-mode px-3 py-2 rounded-xl border border-dark-border text-xs font-semibold text-white bg-brand-600 transition-all flex items-center justify-center gap-2 cursor-pointer">
                                <i class="fa-solid fa-fill text-white"></i>
                                <span>Tek Düz Renk</span>
                            </button>
                            <button type="button" data-bg-mode="linear" class="btn-bg-mode px-3 py-2 rounded-xl border border-dark-border text-xs font-semibold text-dark-muted transition-all flex items-center justify-center gap-2 cursor-pointer">
                                <i class="fa-solid fa-gradient text-purple-400"></i>
                                <span>Doğrusal Gradient</span>
                            </button>
                            <button type="button" data-bg-mode="radial" class="btn-bg-mode px-3 py-2 rounded-xl border border-dark-border text-xs font-semibold text-dark-muted transition-all flex items-center justify-center gap-2 cursor-pointer">
                                <i class="fa-solid fa-circle-dot text-amber-400"></i>
                                <span>Radyal Gradient</span>
                            </button>
                        </div>

                        <!-- Dual Color Pickers Grid with Glassmorphic Color Wells -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                            <div id="wrapper-start-color" class="p-3 bg-dark-surface border border-dark-border rounded-xl flex items-center justify-between">
                                <div>
                                    <span class="block text-xs font-semibold text-white">Ana / Başlangıç Rengi</span>
                                    <span id="hex-start-color" class="font-mono text-[11px] font-bold text-brand-300 uppercase">#4F46E5</span>
                                </div>
                                <div class="designer-color-well" id="well-color-start" data-dynamic-bg="<?= htmlspecialchars($badgeDesign->bgColorStart, ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="color" id="input-color-start" value="<?= htmlspecialchars($badgeDesign->bgColorStart, ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                            </div>

                            <div id="wrapper-end-color" class="p-3 bg-dark-surface border border-dark-border rounded-xl flex items-center justify-between">
                                <div>
                                    <span class="block text-xs font-semibold text-white">İkinci / Bitiş Rengi</span>
                                    <span id="hex-end-color" class="font-mono text-[11px] font-bold text-purple-300 uppercase">#6366F1</span>
                                </div>
                                <div class="designer-color-well" id="well-color-end" data-dynamic-bg="<?= htmlspecialchars($badgeDesign->bgColorEnd, ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="color" id="input-color-end" value="<?= htmlspecialchars($badgeDesign->bgColorEnd, ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                            </div>
                        </div>

                        <!-- Gradient Angle Quick Swatches -->
                        <div id="wrapper-gradient-angle" class="space-y-2 pt-1">
                            <label class="block text-xs font-semibold text-dark-muted">Gradient Açısı</label>
                            <div class="designer-btn-grid-5">
                                <?php foreach ([0 => '0° Top', 45 => '45° Diag', 90 => '90° Right', 135 => '135° Def', 180 => '180° Down'] as $ang => $angLabel): ?>
                                    <button type="button" data-angle="<?= $ang ?>" class="btn-gradient-angle px-2 py-1.5 rounded-lg border border-dark-border text-[11px] font-semibold text-dark-muted hover:text-white transition-all text-center cursor-pointer">
                                        <?= $angLabel ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TAB 2: PADDING & TYPOGRAPHY -->
                <div id="tab-spacing" class="designer-tab-content hidden space-y-5">
                    <div class="p-4 bg-dark-bg border border-dark-border rounded-2xl space-y-4">
                        <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted flex items-center gap-2">
                            <i class="fa-solid fa-ruler-combined text-brand-500"></i>
                            <span>Padding İç Boşluk Kontrolleri</span>
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <div class="flex items-center justify-between text-xs font-semibold text-dark-muted mb-2">
                                    <span>Yatay Padding (X)</span>
                                    <span id="label-padding-x" class="font-mono text-white font-bold bg-dark-surface px-2 py-0.5 rounded-md border border-dark-border text-[11px]"><?= (int)$badgeDesign->paddingX ?>px</span>
                                </div>
                                <input type="range" id="input-padding-x" min="4" max="36" value="<?= (int)$badgeDesign->paddingX ?>" class="designer-range-input">
                            </div>
                            <div>
                                <div class="flex items-center justify-between text-xs font-semibold text-dark-muted mb-2">
                                    <span>Dikey Padding (Y)</span>
                                    <span id="label-padding-y" class="font-mono text-white font-bold bg-dark-surface px-2 py-0.5 rounded-md border border-dark-border text-[11px]"><?= (int)$badgeDesign->paddingY ?>px</span>
                                </div>
                                <input type="range" id="input-padding-y" min="1" max="16" value="<?= (int)$badgeDesign->paddingY ?>" class="designer-range-input">
                            </div>
                        </div>
                    </div>

                    <div class="p-4 bg-dark-bg border border-dark-border rounded-2xl space-y-4">
                        <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted flex items-center gap-2">
                            <i class="fa-solid fa-text-height text-purple-400"></i>
                            <span>Yazı Boyutu &amp; Harf Aralığı</span>
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <div class="flex items-center justify-between text-xs font-semibold text-dark-muted mb-2">
                                    <span>Yazı Boyutu (Font Size)</span>
                                    <span id="label-font-size" class="font-mono text-white font-bold bg-dark-surface px-2 py-0.5 rounded-md border border-dark-border text-[11px]"><?= (int)$badgeDesign->fontSize ?>px</span>
                                </div>
                                <input type="range" id="input-font-size" min="9" max="20" value="<?= (int)$badgeDesign->fontSize ?>" class="designer-range-input">
                            </div>
                            <div>
                                <div class="flex items-center justify-between text-xs font-semibold text-dark-muted mb-2">
                                    <span>Harf Aralığı (Tracking)</span>
                                    <span id="label-letter-spacing" class="font-mono text-white font-bold bg-dark-surface px-2 py-0.5 rounded-md border border-dark-border text-[11px]"><?= (int)$badgeDesign->letterSpacing ?>px</span>
                                </div>
                                <input type="range" id="input-letter-spacing" min="0" max="6" value="<?= (int)$badgeDesign->letterSpacing ?>" class="designer-range-input">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TAB 3: BORDERS & STYLING -->
                <div id="tab-borders" class="designer-tab-content hidden space-y-5">
                    <!-- Color Helpers with Color Wells -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="p-3 bg-dark-bg border border-dark-border rounded-2xl flex items-center justify-between">
                            <div>
                                <span class="block text-xs font-bold text-white">Metin Rengi</span>
                                <span id="hex-text-color" class="font-mono text-[11px] font-bold text-emerald-400 uppercase">#FFFFFF</span>
                            </div>
                            <div class="designer-color-well" id="well-text-color" data-dynamic-bg="<?= htmlspecialchars($badgeDesign->textColor, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="color" id="input-text-color" value="<?= htmlspecialchars($badgeDesign->textColor, ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                        </div>
                        <div class="p-3 bg-dark-bg border border-dark-border rounded-2xl flex items-center justify-between">
                            <div>
                                <span class="block text-xs font-bold text-white">Kenarlık Rengi</span>
                                <span id="hex-border-color" class="font-mono text-[11px] font-bold text-amber-400 uppercase">#818CF8</span>
                            </div>
                            <div class="designer-color-well" id="well-border-color" data-dynamic-bg="<?= htmlspecialchars($badgeDesign->borderColor, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="color" id="input-border-color" value="<?= htmlspecialchars($badgeDesign->borderColor, ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                        </div>
                    </div>

                    <!-- Sliders -->
                    <div class="p-4 bg-dark-bg border border-dark-border rounded-2xl space-y-4">
                        <div>
                            <div class="flex items-center justify-between text-xs font-semibold text-dark-muted mb-2">
                                <span>Yuvarlatma (Border Radius)</span>
                                <span id="label-border-radius" class="font-mono text-white font-bold bg-dark-surface px-2 py-0.5 rounded-md border border-dark-border text-[11px]"><?= (int)$badgeDesign->borderRadius ?>px</span>
                            </div>
                            <input type="range" id="input-border-radius" min="0" max="30" value="<?= (int)$badgeDesign->borderRadius ?>" class="designer-range-input">
                        </div>
                        <div>
                            <div class="flex items-center justify-between text-xs font-semibold text-dark-muted mb-2">
                                <span>Kenarlık Kalınlığı</span>
                                <span id="label-border-width" class="font-mono text-white font-bold bg-dark-surface px-2 py-0.5 rounded-md border border-dark-border text-[11px]"><?= (int)$badgeDesign->borderWidth ?>px</span>
                            </div>
                            <input type="range" id="input-border-width" min="0" max="6" value="<?= (int)$badgeDesign->borderWidth ?>" class="designer-range-input">
                        </div>
                    </div>

                    <!-- Border Style Custom Cards -->
                    <div class="p-4 bg-dark-bg border border-dark-border rounded-2xl space-y-2">
                        <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted">Kenarlık Çizgi Stili</label>
                        <div class="designer-btn-grid-4">
                            <button type="button" data-border-style="solid" class="btn-border-style px-3 py-2 rounded-xl border border-dark-border text-xs font-bold text-white bg-brand-600 transition-all cursor-pointer">Düz (Solid)</button>
                            <button type="button" data-border-style="dashed" class="btn-border-style px-3 py-2 rounded-xl border border-dark-border text-xs font-bold text-dark-muted hover:text-white transition-all cursor-pointer">Kesikli (Dashed)</button>
                            <button type="button" data-border-style="double" class="btn-border-style px-3 py-2 rounded-xl border border-dark-border text-xs font-bold text-dark-muted hover:text-white transition-all cursor-pointer">Çift (Double)</button>
                            <button type="button" data-border-style="glow" class="btn-border-style px-3 py-2 rounded-xl border border-dark-border text-xs font-bold text-dark-muted hover:text-white transition-all cursor-pointer">Glow Işıma</button>
                        </div>
                    </div>
                </div>

                <!-- TAB 4: ICON, WATERMARK & EFFECTS -->
                <div id="tab-effects" class="designer-tab-content hidden space-y-5">
                    <!-- Custom Icon Select Component -->
                    <div class="p-4 bg-dark-bg border border-dark-border rounded-2xl space-y-2">
                        <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted flex items-center gap-2">
                            <i class="fa-solid fa-icons text-brand-500"></i>
                            <span>Rozet İkonu</span>
                        </label>
                        <div class="relative" id="custom-icon-select-wrapper">
                            <select id="select-icon" class="hidden">
                                <?php foreach ($icons as $val => $label): ?>
                                    <option value="<?= htmlspecialchars($val, ENT_QUOTES, 'UTF-8') ?>" <?= $badgeDesign->icon === $val ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                            <button type="button" id="custom-icon-trigger" class="w-full px-4 py-2.5 rounded-xl bg-dark-surface border border-dark-border text-white text-xs font-semibold flex items-center justify-between cursor-pointer hover:border-brand-500 transition-all focus:outline-none shadow-sm">
                                <span id="custom-icon-trigger-content" class="flex items-center gap-2.5">
                                    <?php
                                    $currentIcon = $badgeDesign->getIconClass();
                                    $currentIconVal = $badgeDesign->icon;
                                    $currentLabel = $icons[$currentIconVal] ?? 'İkonsuz';
                                    ?>
                                    <?php if (!empty($currentIconVal)): ?>
                                        <i class="<?= htmlspecialchars($currentIcon, ENT_QUOTES, 'UTF-8') ?> text-brand-400 text-sm"></i>
                                    <?php else: ?>
                                        <i class="fa-solid fa-ban text-dark-muted text-sm"></i>
                                    <?php endif; ?>
                                    <span><?= htmlspecialchars($currentLabel, ENT_QUOTES, 'UTF-8') ?></span>
                                </span>
                                <i class="fa-solid fa-chevron-down text-dark-muted text-xs transition-transform" id="custom-icon-chevron"></i>
                            </button>

                            <div id="custom-icon-dropdown" class="absolute left-0 right-0 top-full mt-2 bg-dark-surface border border-dark-border rounded-xl shadow-2xl z-50 p-2 space-y-2 hidden">
                                <div class="relative">
                                    <input type="text" id="custom-icon-search" class="w-full pl-8 pr-3 py-1.5 rounded-lg bg-dark-bg border border-dark-border text-white text-xs font-medium focus:outline-none focus:border-brand-500 placeholder:text-dark-muted" placeholder="İkon ara...">
                                    <i class="fa-solid fa-magnifying-glass text-dark-muted text-xs absolute left-2.5 top-1/2 -translate-y-1/2"></i>
                                </div>

                                <div class="max-h-56 overflow-y-auto space-y-1 pr-1 custom-scrollbar" id="custom-icon-options-list">
                                    <?php foreach ($icons as $val => $label): ?>
                                        <?php
                                        $iconClass = $val === '' ? 'fa-solid fa-ban text-dark-muted' : (str_contains($val, ' ') ? $val : 'fa-solid ' . $val . ' text-brand-400');
                                        $isSelected = $badgeDesign->icon === $val;
                                        ?>
                                        <div class="custom-icon-option px-3 py-2 rounded-lg text-xs font-medium flex items-center justify-between cursor-pointer transition-colors <?= $isSelected ? 'bg-brand-600/30 text-white font-bold' : 'text-dark-muted hover:text-white hover:bg-dark-bg' ?>"
                                             data-value="<?= htmlspecialchars($val, ENT_QUOTES, 'UTF-8') ?>"
                                             data-label="<?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>"
                                             data-icon-class="<?= htmlspecialchars($iconClass, ENT_QUOTES, 'UTF-8') ?>">
                                            <div class="flex items-center gap-3">
                                                <i class="<?= htmlspecialchars($iconClass, ENT_QUOTES, 'UTF-8') ?> text-sm w-4 text-center"></i>
                                                <span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
                                            </div>
                                            <?php if ($isSelected): ?>
                                                <i class="fa-solid fa-check text-brand-400 text-xs icon-option-check"></i>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Watermark Card -->
                    <div class="p-4 bg-dark-bg border border-dark-border rounded-2xl space-y-3">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted mb-1">Filigran Overlay (Watermark)</label>
                            <input type="text" id="input-watermark" class="w-full px-3 py-2.5 rounded-xl bg-dark-surface border border-dark-border text-white text-xs font-mono" placeholder="Örn: OFFICIAL / VIP" value="<?= htmlspecialchars($badgeDesign->watermarkText, ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div>
                            <div class="flex items-center justify-between text-xs font-semibold text-dark-muted mb-2">
                                <span>Filigran Opaklığı</span>
                                <span id="label-watermark-opacity" class="font-mono text-white font-bold bg-dark-surface px-2 py-0.5 rounded-md border border-dark-border text-[11px]"><?= (int)($badgeDesign->watermarkOpacity * 100) ?>%</span>
                            </div>
                            <input type="range" id="input-watermark-opacity" min="0.05" max="0.8" step="0.05" value="<?= (float)$badgeDesign->watermarkOpacity ?>" class="designer-range-input">
                        </div>
                    </div>

                    <!-- Effect Custom Select Card -->
                    <div class="p-4 bg-dark-bg border border-dark-border rounded-2xl space-y-2">
                        <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted flex items-center gap-2">
                            <i class="fa-solid fa-wand-magic text-purple-400"></i>
                            <span>Görsel Efekt / Parıltı</span>
                        </label>
                        <div class="relative">
                            <select id="select-effect" class="w-full px-4 py-2.5 rounded-xl bg-dark-surface border border-dark-border text-white text-xs font-semibold appearance-none cursor-pointer focus:outline-none focus:border-brand-500">
                                <option value="none" <?= $badgeDesign->effect === 'none' ? 'selected' : '' ?>>Efektsiz</option>
                                <option value="shimmer" <?= $badgeDesign->effect === 'shimmer' ? 'selected' : '' ?>>Shimmer (Işık Parıltısı)</option>
                                <option value="glow" <?= $badgeDesign->effect === 'glow' ? 'selected' : '' ?>>Outer Glow (Dış Işıma)</option>
                                <option value="neon" <?= $badgeDesign->effect === 'neon' ? 'selected' : '' ?>>Neon Glow</option>
                                <option value="sparkle" <?= $badgeDesign->effect === 'sparkle' ? 'selected' : '' ?>>Sparkle Pulse</option>
                            </select>
                            <div class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-dark-muted">
                                <i class="fa-solid fa-chevron-down text-xs"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- MODE 2: CUSTOM HTML CODE EDITOR -->
            <div id="container-custom-html" class="<?= $badgeDesign->mode !== 'html' ? 'hidden' : '' ?> space-y-5">
                <div class="p-4 bg-dark-bg border border-dark-border rounded-2xl space-y-4">
                    <div class="flex items-center justify-between border-b border-dark-border pb-3">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-white flex items-center gap-2 m-0">
                                <i class="fa-solid fa-code text-brand-500"></i>
                                <span>Özgür HTML Kodu Şablonu</span>
                            </label>
                            <p class="text-[11px] text-dark-muted m-0 mt-0.5">
                                Kendi HTML ve inline CSS rozet kodunuzu yazın.
                            </p>
                        </div>
                        <button type="button" id="btn-insert-placeholder" class="px-2.5 py-1 rounded-lg bg-brand-600/20 border border-brand-500/40 text-brand-400 text-[11px] font-mono font-bold hover:bg-brand-600 hover:text-white transition-all cursor-pointer" title="Metin Alanına {role_name} Ekle">
                            + {role_name}
                        </button>
                    </div>

                    <div class="space-y-2">
                        <textarea id="input-raw-html" rows="6" class="w-full px-4 py-3 rounded-xl bg-dark-surface border border-dark-border text-emerald-400 font-mono text-xs focus:outline-none focus:border-brand-500 placeholder:text-dark-muted/60 transition-all" placeholder='Örn: <span class="px-3 py-1 rounded-full bg-gradient-to-r from-purple-600 to-indigo-600 text-white font-bold text-xs shadow-lg shadow-purple-600/30"><i class="fa-solid fa-crown mr-1 text-amber-300"></i>{role_name}</span>'><?= htmlspecialchars($badgeDesign->rawHtml, ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>

                    <div class="p-3 bg-dark-surface border border-dark-border rounded-xl text-[11px] text-dark-muted space-y-1">
                        <div class="font-bold text-white flex items-center gap-1.5">
                            <i class="fa-solid fa-lightbulb text-amber-400"></i>
                            <span>Kullanılabilir Sözdizimi (Syntax):</span>
                        </div>
                        <p class="m-0 font-mono text-[10px]">
                            • <code class="text-brand-400">{role_name}</code> : Dinamik rol ismi ile değiştirilir.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Live Preview & Drag Canvas (Sticky Canvas) -->
        <div class="role-designer-right bg-dark-bg border border-dark-border rounded-2xl p-5 space-y-5 flex flex-col justify-between shadow-inner">
            <div class="space-y-4">
                <div class="flex items-center justify-between border-b border-dark-border pb-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-dark-muted flex items-center gap-1.5">
                        <i class="fa-solid fa-eye text-brand-500"></i>
                        <span><?= htmlspecialchars(__('admin.modules.roles.designer_preview_title'), ENT_QUOTES, 'UTF-8') ?></span>
                    </span>
                    <span class="text-[10px] text-emerald-400 font-mono flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-ping"></span>
                        <span id="canvas-status-text">Canlı Tuval</span>
                    </span>
                </div>

                <!-- Main Preview Badge Canvas -->
                <div class="p-6 bg-dark-surface border border-dark-border rounded-xl flex items-center justify-center min-h-[140px] relative overflow-hidden select-none">
                    <!-- Visual Designer Canvas -->
                    <div id="preview-badge-canvas"
                         class="font-bold uppercase tracking-wider transition-all relative flex items-center gap-2 cursor-grab active:cursor-grabbing shadow-lg"
                         data-initial-style="<?= htmlspecialchars($badgeDesign->toCssInlineStyle(), ENT_QUOTES, 'UTF-8') ?>">
                        <!-- Draggable Icon -->
                        <span id="preview-icon-el" class="inline-flex items-center justify-center transition-transform" data-pos-x="<?= (int)$badgeDesign->iconPosX ?>" data-pos-y="<?= (int)$badgeDesign->iconPosY ?>">
                            <i class="<?= htmlspecialchars($badgeDesign->getIconClass() ?: 'fa-solid fa-shield-halved', ENT_QUOTES, 'UTF-8') ?>"></i>
                        </span>

                        <!-- Badge Text -->
                        <span id="preview-text-el"><?= htmlspecialchars($badgeDesign->text ?: 'VIP MODERATÖR', ENT_QUOTES, 'UTF-8') ?></span>

                        <!-- Watermark Overlay -->
                        <span id="preview-watermark-el"
                              class="absolute pointer-events-none text-[9px] font-black uppercase tracking-widest text-white select-none transition-opacity"
                              data-watermark-opacity="<?= (float)$badgeDesign->watermarkOpacity ?>">
                            <?= htmlspecialchars($badgeDesign->watermarkText, ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>

                    <!-- Custom HTML Canvas -->
                    <div id="preview-html-canvas" class="hidden"></div>
                </div>

                <!-- Contextual Previews -->
                <div class="space-y-3">
                    <span class="text-[11px] font-bold text-dark-muted uppercase tracking-wider">Kullanım Alanı Önizlemeleri</span>
                    
                    <!-- Context 1: Forum Post Author -->
                    <div class="p-3 bg-dark-surface border border-dark-border rounded-xl flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full bg-brand-600/30 flex items-center justify-center text-brand-400 font-bold text-xs">
                            <i class="fa-solid fa-user"></i>
                        </div>
                        <div class="space-y-0.5">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold text-white">Ahmet Yılmaz</span>
                                <div id="context-badge-1" class="font-bold uppercase" data-initial-style="<?= htmlspecialchars($badgeDesign->toCssInlineStyle(), ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($badgeDesign->text ?: 'VIP MODERATÖR', ENT_QUOTES, 'UTF-8') ?>
                                </div>
                                <div id="context-html-1" class="hidden"></div>
                            </div>
                            <span class="text-[10px] text-dark-muted">Kayıtlı Üye • 1,240 Mesaj</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="p-3 bg-brand-500/10 border border-brand-500/20 rounded-xl text-[11px] text-brand-300 flex items-center gap-2">
                <i class="fa-solid fa-circle-info text-brand-400 text-sm"></i>
                <span id="canvas-help-text">Görsel tasarım modunda ikon ve rozet tuval üzerinde sürüklenebilir.</span>
            </div>
        </div>
    </div>
<script src="<?= asset('js/badge-designer.js') ?>"></script>
