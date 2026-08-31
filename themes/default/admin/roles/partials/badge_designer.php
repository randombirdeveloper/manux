<?php

declare(strict_types=1);

use App\Domain\Enums\RoleBadgePreset;
use App\Domain\Enums\ThreadPrefixIcon;
use App\Domain\ValueObjects\RoleBadgeDesign;

/** @var RoleBadgeDesign $badgeDesign */
$badgeDesign = $badgeDesign ?? new RoleBadgeDesign();
$presets = RoleBadgePreset::options();
$icons = ThreadPrefixIcon::options();
?>

<div id="role-badge-designer" class="bg-dark-surface border border-dark-border rounded-2xl p-6 shadow-xl space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between border-b border-dark-border pb-4 gap-3">
        <div>
            <h2 class="text-lg font-bold text-white flex items-center gap-2 m-0">
                <i class="fa-solid fa-wand-magic-sparkles text-brand-500"></i>
                <span><?= htmlspecialchars(__('admin.modules.roles.badge_designer'), ENT_QUOTES, 'UTF-8') ?></span>
            </h2>
            <p class="text-xs text-dark-muted mt-1 m-0">
                <?= htmlspecialchars(__('admin.modules.roles.designer_drag_help'), ENT_QUOTES, 'UTF-8') ?>
            </p>
        </div>

        <!-- Designer Tabs -->
        <div class="flex items-center gap-1 bg-dark-bg p-1 rounded-xl border border-dark-border self-start sm:self-auto">
            <button type="button" data-designer-tab="tab-colors" class="btn-designer-tab px-3 py-1.5 rounded-lg text-xs font-bold text-white bg-brand-600 transition-all flex items-center gap-1.5">
                <i class="fa-solid fa-palette text-[11px]"></i>
                <span>Renk &amp; Gradient</span>
            </button>
            <button type="button" data-designer-tab="tab-borders" class="btn-designer-tab px-3 py-1.5 rounded-lg text-xs font-bold text-dark-muted hover:text-white transition-all flex items-center gap-1.5">
                <i class="fa-solid fa-border-all text-[11px]"></i>
                <span>Kenarlık &amp; Stil</span>
            </button>
            <button type="button" data-designer-tab="tab-effects" class="btn-designer-tab px-3 py-1.5 rounded-lg text-xs font-bold text-dark-muted hover:text-white transition-all flex items-center gap-1.5">
                <i class="fa-solid fa-icons text-[11px]"></i>
                <span>İkon &amp; Efekt</span>
            </button>
        </div>
    </div>

    <!-- Hidden Design Fields -->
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
    <input type="hidden" name="badge_icon" id="designer-icon" value="<?= htmlspecialchars($badgeDesign->icon, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="badge_watermark" id="designer-watermark" value="<?= htmlspecialchars($badgeDesign->watermarkText, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="badge_watermark_opacity" id="designer-watermark-opacity" value="<?= (float)$badgeDesign->watermarkOpacity ?>">
    <input type="hidden" name="badge_effect" id="designer-effect" value="<?= htmlspecialchars($badgeDesign->effect, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="badge_icon_pos_x" id="designer-icon-pos-x" value="<?= (int)$badgeDesign->iconPosX ?>">
    <input type="hidden" name="badge_icon_pos_y" id="designer-icon-pos-y" value="<?= (int)$badgeDesign->iconPosY ?>">

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left Controls Column (7 Cols) -->
        <div class="lg:col-span-7 space-y-5">
            
            <!-- TAB 1: COLORS & GRADIENT -->
            <div id="tab-colors" class="designer-tab-content space-y-5">
                <!-- Ready Color Presets -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted">
                        <?= htmlspecialchars(__('admin.modules.roles.designer_presets'), ENT_QUOTES, 'UTF-8') ?>
                    </label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        <?php foreach ($presets as $key => $preset): ?>
                            <button type="button"
                                    class="btn-badge-preset px-3 py-2 rounded-xl border border-dark-border text-xs font-bold text-white flex items-center justify-between transition-all hover:scale-105"
                                    style="background: <?= htmlspecialchars($preset['styles']['bg_color'], ENT_QUOTES, 'UTF-8') ?>;"
                                    data-bg="<?= htmlspecialchars($preset['styles']['bg_color'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-text="<?= htmlspecialchars($preset['styles']['text_color'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-border="<?= htmlspecialchars($preset['styles']['border_color'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-radius="<?= (int)$preset['styles']['border_radius'] ?>"
                                    data-effect="<?= htmlspecialchars($preset['styles']['effect'], ENT_QUOTES, 'UTF-8') ?>">
                                <span><?= htmlspecialchars($preset['name'], ENT_QUOTES, 'UTF-8') ?></span>
                                <i class="fa-solid fa-sparkles text-[10px] opacity-75"></i>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Custom Background Mode Selector -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted">
                        Arka Plan Modu &amp; Özel Renk Oluşturucu
                    </label>
                    <div class="grid grid-cols-3 gap-2">
                        <button type="button" data-bg-mode="solid" class="btn-bg-mode px-3 py-2 rounded-xl border border-dark-border text-xs font-semibold text-white bg-dark-bg transition-all flex items-center justify-center gap-2">
                            <i class="fa-solid fa-fill text-brand-500"></i>
                            <span>Tek Düz Renk</span>
                        </button>
                        <button type="button" data-bg-mode="linear" class="btn-bg-mode px-3 py-2 rounded-xl border border-dark-border text-xs font-semibold text-dark-muted transition-all flex items-center justify-center gap-2">
                            <i class="fa-solid fa-gradient text-purple-400"></i>
                            <span>Doğrusal Gradient</span>
                        </button>
                        <button type="button" data-bg-mode="radial" class="btn-bg-mode px-3 py-2 rounded-xl border border-dark-border text-xs font-semibold text-dark-muted transition-all flex items-center justify-center gap-2">
                            <i class="fa-solid fa-circle-dot text-amber-400"></i>
                            <span>Radyal Gradient</span>
                        </button>
                    </div>
                </div>

                <!-- Custom Color Controls Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-4 bg-dark-bg border border-dark-border rounded-xl">
                    <div id="wrapper-start-color">
                        <label class="block text-xs font-semibold text-dark-muted mb-1">Başlangıç Rengi</label>
                        <input type="color" id="input-color-start" class="w-full h-10 p-1 rounded-xl bg-dark-surface border border-dark-border cursor-pointer" value="<?= htmlspecialchars($badgeDesign->bgColorStart, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div id="wrapper-end-color">
                        <label class="block text-xs font-semibold text-dark-muted mb-1">Bitiş Rengi</label>
                        <input type="color" id="input-color-end" class="w-full h-10 p-1 rounded-xl bg-dark-surface border border-dark-border cursor-pointer" value="<?= htmlspecialchars($badgeDesign->bgColorEnd, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div id="wrapper-gradient-angle">
                        <label class="block text-xs font-semibold text-dark-muted mb-1">Gradient Açısı</label>
                        <select id="select-gradient-angle" class="w-full h-10 px-3 rounded-xl bg-dark-surface border border-dark-border text-white text-xs">
                            <option value="0" <?= $badgeDesign->gradientAngle === 0 ? 'selected' : '' ?>>0° (Yukarı)</option>
                            <option value="45" <?= $badgeDesign->gradientAngle === 45 ? 'selected' : '' ?>>45° (Çapraz)</option>
                            <option value="90" <?= $badgeDesign->gradientAngle === 90 ? 'selected' : '' ?>>90° (Sağa)</option>
                            <option value="135" <?= $badgeDesign->gradientAngle === 135 ? 'selected' : '' ?>>135° (Varsayılan)</option>
                            <option value="180" <?= $badgeDesign->gradientAngle === 180 ? 'selected' : '' ?>>180° (Aşağı)</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- TAB 2: BORDERS & TYPOGRAPHY -->
            <div id="tab-borders" class="designer-tab-content hidden space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-dark-muted mb-1">Metin Rengi</label>
                        <input type="color" id="input-text-color" class="w-full h-10 p-1 rounded-xl bg-dark-bg border border-dark-border cursor-pointer" value="<?= htmlspecialchars($badgeDesign->textColor, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-dark-muted mb-1">Kenarlık Rengi</label>
                        <input type="color" id="input-border-color" class="w-full h-10 p-1 rounded-xl bg-dark-bg border border-dark-border cursor-pointer" value="<?= htmlspecialchars($badgeDesign->borderColor, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <div class="flex items-center justify-between text-xs font-semibold text-dark-muted mb-1">
                            <span>Yuvarlatma (Border Radius)</span>
                            <span id="label-border-radius" class="font-mono text-white"><?= (int)$badgeDesign->borderRadius ?>px</span>
                        </div>
                        <input type="range" id="input-border-radius" min="0" max="30" value="<?= (int)$badgeDesign->borderRadius ?>" class="w-full accent-brand-500">
                    </div>
                    <div>
                        <div class="flex items-center justify-between text-xs font-semibold text-dark-muted mb-1">
                            <span>Kenarlık Kalınlığı</span>
                            <span id="label-border-width" class="font-mono text-white"><?= (int)$badgeDesign->borderWidth ?>px</span>
                        </div>
                        <input type="range" id="input-border-width" min="0" max="6" value="<?= (int)$badgeDesign->borderWidth ?>" class="w-full accent-brand-500">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-dark-muted mb-1">Kenarlık Çizgi Stili</label>
                    <div class="grid grid-cols-4 gap-2">
                        <button type="button" data-border-style="solid" class="btn-border-style px-3 py-2 rounded-xl border border-dark-border text-xs font-semibold text-white bg-dark-bg">Düz (Solid)</button>
                        <button type="button" data-border-style="dashed" class="btn-border-style px-3 py-2 rounded-xl border border-dark-border text-xs font-semibold text-dark-muted">Kesikli (Dashed)</button>
                        <button type="button" data-border-style="double" class="btn-border-style px-3 py-2 rounded-xl border border-dark-border text-xs font-semibold text-dark-muted">Çift (Double)</button>
                        <button type="button" data-border-style="glow" class="btn-border-style px-3 py-2 rounded-xl border border-dark-border text-xs font-semibold text-dark-muted">Glow Işıma</button>
                    </div>
                </div>
            </div>

            <!-- TAB 3: ICON, WATERMARK & EFFECTS -->
            <div id="tab-effects" class="designer-tab-content hidden space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-dark-muted mb-1">Rozet İkonu</label>
                        <select id="select-icon" class="w-full px-3 py-2 rounded-xl bg-dark-bg border border-dark-border text-white text-xs">
                            <?php foreach ($icons as $val => $label): ?>
                                <option value="<?= htmlspecialchars($val, ENT_QUOTES, 'UTF-8') ?>" <?= $badgeDesign->icon === $val ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-dark-muted mb-1">Filigran Overlay (Watermark)</label>
                        <input type="text" id="input-watermark" class="w-full px-3 py-2 rounded-xl bg-dark-bg border border-dark-border text-white text-xs" placeholder="Örn: OFFICIAL / VIP" value="<?= htmlspecialchars($badgeDesign->watermarkText, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-dark-muted mb-1">Görsel Efekt / Parıltı</label>
                        <select id="select-effect" class="w-full px-3 py-2 rounded-xl bg-dark-bg border border-dark-border text-white text-xs">
                            <option value="none" <?= $badgeDesign->effect === 'none' ? 'selected' : '' ?>>Efektsiz</option>
                            <option value="shimmer" <?= $badgeDesign->effect === 'shimmer' ? 'selected' : '' ?>>Shimmer (Işık Parıltısı)</option>
                            <option value="glow" <?= $badgeDesign->effect === 'glow' ? 'selected' : '' ?>>Outer Glow (Dış Işıma)</option>
                            <option value="neon" <?= $badgeDesign->effect === 'neon' ? 'selected' : '' ?>>Neon Glow</option>
                            <option value="sparkle" <?= $badgeDesign->effect === 'sparkle' ? 'selected' : '' ?>>Sparkle Pulse</option>
                        </select>
                    </div>
                    <div>
                        <div class="flex items-center justify-between text-xs font-semibold text-dark-muted mb-1">
                            <span>Filigran Opaklığı</span>
                            <span id="label-watermark-opacity" class="font-mono text-white"><?= (int)($badgeDesign->watermarkOpacity * 100) ?>%</span>
                        </div>
                        <input type="range" id="input-watermark-opacity" min="0.05" max="0.8" step="0.05" value="<?= (float)$badgeDesign->watermarkOpacity ?>" class="w-full accent-brand-500">
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Live Preview & Drag Canvas (5 Cols) -->
        <div class="lg:col-span-5 bg-dark-bg border border-dark-border rounded-2xl p-5 space-y-5 flex flex-col justify-between">
            <div class="space-y-4">
                <div class="flex items-center justify-between border-b border-dark-border pb-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-dark-muted flex items-center gap-1.5">
                        <i class="fa-solid fa-eye text-brand-500"></i>
                        <span><?= htmlspecialchars(__('admin.modules.roles.designer_preview_title'), ENT_QUOTES, 'UTF-8') ?></span>
                    </span>
                    <span class="text-[10px] text-emerald-400 font-mono flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-ping"></span>
                        <span>Canlı Sürükle-Bırak Tuvali</span>
                    </span>
                </div>

                <!-- Main Preview Badge Canvas -->
                <div class="p-6 bg-dark-surface border border-dark-border rounded-xl flex items-center justify-center min-h-[140px] relative overflow-hidden select-none">
                    <div id="preview-badge-canvas"
                         class="px-4 py-1.5 text-xs font-bold uppercase tracking-wider transition-all relative flex items-center gap-2 cursor-grab active:cursor-grabbing shadow-lg"
                         style="<?= htmlspecialchars($badgeDesign->toCssInlineStyle(), ENT_QUOTES, 'UTF-8') ?>">
                        <!-- Draggable Icon -->
                        <span id="preview-icon-el" class="inline-flex items-center justify-center transition-transform" style="transform: translate(<?= (int)$badgeDesign->iconPosX ?>px, <?= (int)$badgeDesign->iconPosY ?>px);">
                            <i class="<?= htmlspecialchars($badgeDesign->icon ?: 'fa-solid fa-shield-halved', ENT_QUOTES, 'UTF-8') ?>"></i>
                        </span>

                        <!-- Badge Text -->
                        <span id="preview-text-el"><?= htmlspecialchars($badgeDesign->text ?: 'VIP MODERATÖR', ENT_QUOTES, 'UTF-8') ?></span>

                        <!-- Watermark Overlay -->
                        <span id="preview-watermark-el"
                              class="absolute pointer-events-none text-[9px] font-black uppercase tracking-widest text-white select-none transition-opacity"
                              style="right: 4px; bottom: 1px; opacity: <?= (float)$badgeDesign->watermarkOpacity ?>;">
                            <?= htmlspecialchars($badgeDesign->watermarkText, ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>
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
                                <div id="context-badge-1" class="px-2 py-0.5 text-[10px] font-bold uppercase" style="<?= htmlspecialchars($badgeDesign->toCssInlineStyle(), ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($badgeDesign->text ?: 'VIP MODERATÖR', ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            </div>
                            <span class="text-[10px] text-dark-muted">Kayıtlı Üye • 1,240 Mesaj</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="p-3 bg-brand-500/10 border border-brand-500/20 rounded-xl text-[11px] text-brand-300 flex items-center gap-2">
                <i class="fa-solid fa-circle-info text-brand-400 text-sm"></i>
                <span>Rozet ikonunu fare ile sağ taraftaki tuval üzerinde sürükleyerek milimetrik konumlandırabilirsiniz.</span>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const designer = document.getElementById('role-badge-designer');
    if (!designer) return;

    // Tabs
    const tabBtns = document.querySelectorAll('.btn-designer-tab');
    const tabContents = document.querySelectorAll('.designer-tab-content');

    tabBtns.forEach(function(btn) {
        btn.addEventListener('click', function() {
            const targetId = btn.dataset.designerTab;
            tabBtns.forEach(b => {
                b.classList.remove('bg-brand-600', 'text-white');
                b.classList.add('text-dark-muted');
            });
            btn.classList.add('bg-brand-600', 'text-white');
            btn.classList.remove('text-dark-muted');

            tabContents.forEach(c => c.classList.add('hidden'));
            const target = document.getElementById(targetId);
            if (target) target.classList.remove('hidden');
        });
    });

    // Color Controls
    const colorStart = document.getElementById('input-color-start');
    const colorEnd = document.getElementById('input-color-end');
    const gradientAngle = document.getElementById('select-gradient-angle');
    const textColorInput = document.getElementById('input-text-color');
    const borderColorInput = document.getElementById('input-border-color');
    const radiusInput = document.getElementById('input-border-radius');
    const widthInput = document.getElementById('input-border-width');
    const iconSelect = document.getElementById('select-icon');
    const watermarkInput = document.getElementById('input-watermark');
    const watermarkOpacityInput = document.getElementById('input-watermark-opacity');
    const effectSelect = document.getElementById('select-effect');

    // Hidden Inputs
    const hiddenBg = document.getElementById('designer-bg-color');
    const hiddenBgMode = document.getElementById('designer-bg-mode');
    const hiddenBgStart = document.getElementById('designer-bg-color-start');
    const hiddenBgEnd = document.getElementById('designer-bg-color-end');
    const hiddenAngle = document.getElementById('designer-gradient-angle');
    const hiddenText = document.getElementById('designer-text-color');
    const hiddenBorder = document.getElementById('designer-border-color');
    const hiddenWidth = document.getElementById('designer-border-width');
    const hiddenBorderStyle = document.getElementById('designer-border-style');
    const hiddenRadius = document.getElementById('designer-border-radius');
    const hiddenIcon = document.getElementById('designer-icon');
    const hiddenWatermark = document.getElementById('designer-watermark');
    const hiddenOpacity = document.getElementById('designer-watermark-opacity');
    const hiddenEffect = document.getElementById('designer-effect');
    const hiddenPosX = document.getElementById('designer-icon-pos-x');
    const hiddenPosY = document.getElementById('designer-icon-pos-y');

    const badgeCanvas = document.getElementById('preview-badge-canvas');
    const contextBadge1 = document.getElementById('context-badge-1');
    const previewIconEl = document.getElementById('preview-icon-el');
    const previewTextEl = document.getElementById('preview-text-el');
    const previewWatermarkEl = document.getElementById('preview-watermark-el');

    const labelRadius = document.getElementById('label-border-radius');
    const labelWidth = document.getElementById('label-border-width');
    const labelOpacity = document.getElementById('label-watermark-opacity');

    const nameField = document.querySelector('input[name="name"]');
    const badgeTextField = document.querySelector('input[name="badge_text"]');

    let currentBgMode = hiddenBgMode.value || 'solid';
    let currentBorderStyle = hiddenBorderStyle.value || 'solid';

    function updatePreview() {
        hiddenBgMode.value = currentBgMode;
        hiddenBgStart.value = colorStart.value;
        hiddenBgEnd.value = colorEnd.value;
        hiddenAngle.value = gradientAngle.value;
        hiddenText.value = textColorInput.value;
        hiddenBorder.value = borderColorInput.value;
        hiddenWidth.value = widthInput.value;
        hiddenBorderStyle.value = currentBorderStyle;
        hiddenRadius.value = radiusInput.value;
        hiddenIcon.value = iconSelect.value;
        hiddenWatermark.value = watermarkInput.value;
        hiddenOpacity.value = watermarkOpacityInput.value;
        hiddenEffect.value = effectSelect.value;

        labelRadius.textContent = radiusInput.value + 'px';
        labelWidth.textContent = widthInput.value + 'px';
        labelOpacity.textContent = Math.round(watermarkOpacityInput.value * 100) + '%';

        let bgCss = '';
        if (currentBgMode === 'linear') {
            bgCss = 'linear-gradient(' + gradientAngle.value + 'deg, ' + colorStart.value + ' 0%, ' + colorEnd.value + ' 100%)';
            hiddenBg.value = bgCss;
        } else if (currentBgMode === 'radial') {
            bgCss = 'radial-gradient(circle at center, ' + colorStart.value + ' 0%, ' + colorEnd.value + ' 100%)';
            hiddenBg.value = bgCss;
        } else {
            bgCss = colorStart.value;
            hiddenBg.value = bgCss;
        }

        let styleStr = bgCss.includes('gradient') ? ('background: ' + bgCss + '; ') : ('background-color: ' + bgCss + '; ');
        styleStr += 'color: ' + textColorInput.value + '; ';
        
        if (parseInt(widthInput.value) > 0) {
            let borderStyleName = (['solid', 'dashed', 'double'].includes(currentBorderStyle)) ? currentBorderStyle : 'solid';
            styleStr += 'border: ' + widthInput.value + 'px ' + borderStyleName + ' ' + borderColorInput.value + '; ';
        } else {
            styleStr += 'border: none; ';
        }

        styleStr += 'border-radius: ' + radiusInput.value + 'px; ';
        styleStr += 'position: relative; overflow: hidden; ';

        if (effectSelect.value === 'glow' || currentBorderStyle === 'glow') {
            styleStr += 'box-shadow: 0 0 12px ' + borderColorInput.value + '; ';
        } else if (effectSelect.value === 'neon') {
            styleStr += 'box-shadow: 0 0 8px ' + colorStart.value + ', 0 0 16px ' + borderColorInput.value + '; ';
        }

        badgeCanvas.style.cssText = styleStr;
        if (contextBadge1) contextBadge1.style.cssText = styleStr;

        const textVal = (badgeTextField && badgeTextField.value) ? badgeTextField.value : ((nameField && nameField.value) ? nameField.value : 'VIP MODERATÖR');
        previewTextEl.textContent = textVal;
        if (contextBadge1) contextBadge1.textContent = textVal;

        if (iconSelect.value) {
            previewIconEl.style.display = 'inline-flex';
            previewIconEl.innerHTML = '<i class="' + iconSelect.value + '"></i>';
        } else {
            previewIconEl.style.display = 'none';
        }

        previewWatermarkEl.textContent = watermarkInput.value;
        previewWatermarkEl.style.opacity = watermarkOpacityInput.value;
    }

    // BG Mode Buttons
    document.querySelectorAll('.btn-bg-mode').forEach(function(btn) {
        btn.addEventListener('click', function() {
            currentBgMode = btn.dataset.bgMode;
            document.querySelectorAll('.btn-bg-mode').forEach(b => {
                b.classList.remove('text-white', 'bg-dark-bg');
                b.classList.add('text-dark-muted');
            });
            btn.classList.add('text-white', 'bg-dark-bg');
            btn.classList.remove('text-dark-muted');
            updatePreview();
        });
    });

    // Border Style Buttons
    document.querySelectorAll('.btn-border-style').forEach(function(btn) {
        btn.addEventListener('click', function() {
            currentBorderStyle = btn.dataset.borderStyle;
            document.querySelectorAll('.btn-border-style').forEach(b => {
                b.classList.remove('text-white', 'bg-dark-bg');
                b.classList.add('text-dark-muted');
            });
            btn.classList.add('text-white', 'bg-dark-bg');
            btn.classList.remove('text-dark-muted');
            updatePreview();
        });
    });

    // Listeners
    colorStart.addEventListener('input', updatePreview);
    colorEnd.addEventListener('input', updatePreview);
    gradientAngle.addEventListener('change', updatePreview);
    textColorInput.addEventListener('input', updatePreview);
    borderColorInput.addEventListener('input', updatePreview);
    radiusInput.addEventListener('input', updatePreview);
    widthInput.addEventListener('input', updatePreview);
    iconSelect.addEventListener('change', updatePreview);
    watermarkInput.addEventListener('input', updatePreview);
    watermarkOpacityInput.addEventListener('input', updatePreview);
    effectSelect.addEventListener('change', updatePreview);

    if (badgeTextField) badgeTextField.addEventListener('input', updatePreview);
    if (nameField) nameField.addEventListener('input', updatePreview);

    // Presets
    document.querySelectorAll('.btn-badge-preset').forEach(function(btn) {
        btn.addEventListener('click', function() {
            colorStart.value = btn.dataset.text === '#ffffff' ? '#4f46e5' : '#059669';
            colorEnd.value = btn.dataset.border;
            currentBgMode = 'linear';
            textColorInput.value = btn.dataset.text;
            borderColorInput.value = btn.dataset.border;
            radiusInput.value = btn.dataset.radius;
            effectSelect.value = btn.dataset.effect || 'none';
            updatePreview();
        });
    });

    // Drag-and-Drop Positioning
    let isDragging = false;
    let startX = 0;
    let startY = 0;
    let currentX = parseInt(hiddenPosX.value) || 0;
    let currentY = parseInt(hiddenPosY.value) || 0;

    badgeCanvas.addEventListener('mousedown', function(e) {
        isDragging = true;
        startX = e.clientX - currentX;
        startY = e.clientY - currentY;
    });

    window.addEventListener('mousemove', function(e) {
        if (!isDragging) return;
        currentX = Math.max(-25, Math.min(25, e.clientX - startX));
        currentY = Math.max(-25, Math.min(25, e.clientY - startY));

        hiddenPosX.value = currentX;
        hiddenPosY.value = currentY;
        previewIconEl.style.transform = 'translate(' + currentX + 'px, ' + currentY + 'px)';
    });

    window.addEventListener('mouseup', function() {
        isDragging = false;
    });

    updatePreview();
});
</script>
