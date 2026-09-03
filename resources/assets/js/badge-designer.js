document.addEventListener('DOMContentLoaded', function() {
    const applyCspStyles = (element, rules) => window.CspStyleRegistry?.apply(element, rules);
    const colorRules = (backgroundColor, textColor) => ({
        'background-color': backgroundColor,
        ...(textColor ? { color: textColor } : {})
    });

    document.querySelectorAll('[data-dynamic-bg]').forEach(el => {
        applyCspStyles(el, colorRules(el.dataset.dynamicBg, el.dataset.dynamicText));
    });

    const designer = document.getElementById('role-badge-designer');
    if (!designer) return;

    function createSafeIcon(classNames, extraClasses = []) {
        const icon = document.createElement('i');
        String(classNames || '').split(/\s+/).forEach(token => {
            if (/^fa-[a-z0-9-]+$/.test(token)) {
                icon.classList.add(token);
            }
        });
        extraClasses.forEach(token => icon.classList.add(token));
        return icon;
    }

    function renderSanitizedBadgeMarkup(target, rawHtml, roleName) {
        if (!target) return;
        const parsed = new DOMParser().parseFromString(String(rawHtml || ''), 'text/html');
        const allowedTags = new Set(['SPAN', 'I', 'STRONG', 'EM', 'B', 'SMALL']);
        const blockedTags = new Set(['SCRIPT', 'STYLE', 'IFRAME', 'OBJECT', 'EMBED', 'SVG', 'MATH', 'LINK', 'META']);

        Array.from(parsed.body.querySelectorAll('*')).forEach(element => {
            if (blockedTags.has(element.tagName)) {
                element.remove();
                return;
            }
            if (!allowedTags.has(element.tagName)) {
                element.replaceWith(...Array.from(element.childNodes));
                return;
            }

            const classValue = element.getAttribute('class') || '';
            Array.from(element.attributes).forEach(attribute => element.removeAttribute(attribute.name));
            const safeClasses = classValue.split(/\s+/).filter(token => /^[a-zA-Z0-9_:/\[\].%-]+$/.test(token));
            if (safeClasses.length > 0) {
                element.className = safeClasses.join(' ');
            }
        });

        const walker = parsed.createTreeWalker(parsed.body, NodeFilter.SHOW_TEXT);
        let textNode = walker.nextNode();
        while (textNode) {
            textNode.nodeValue = String(textNode.nodeValue || '').replace(/\{role_name\}|\{name\}|\{ROLE_NAME\}/g, roleName);
            textNode = walker.nextNode();
        }

        target.replaceChildren(...Array.from(parsed.body.childNodes).map(node => document.importNode(node, true)));
    }

    const btnModeDesigner = document.getElementById('btn-mode-designer');
    const btnModeHtml = document.getElementById('btn-mode-html');
    const btnReset = document.getElementById('btn-reset-designer');
    const containerVisual = document.getElementById('container-visual-designer');
    const containerHtml = document.getElementById('container-custom-html');
    const hiddenMode = document.getElementById('designer-mode');

    const inputRawHtml = document.getElementById('input-raw-html');
    const btnInsertPlaceholder = document.getElementById('btn-insert-placeholder');
    const previewHtmlCanvas = document.getElementById('preview-html-canvas');
    const contextHtml1 = document.getElementById('context-html-1');
    const canvasStatusText = document.getElementById('canvas-status-text');
    const canvasHelpText = document.getElementById('canvas-help-text');

    let currentMode = hiddenMode && hiddenMode.value ? hiddenMode.value : 'designer';

    function setMode(mode) {
        currentMode = mode;
        if (hiddenMode) hiddenMode.value = mode;

        if (mode === 'html') {
            if (btnModeHtml) {
                btnModeHtml.classList.add('bg-brand-600', 'text-white', 'shadow-sm');
                btnModeHtml.classList.remove('text-dark-muted');
            }
            if (btnModeDesigner) {
                btnModeDesigner.classList.remove('bg-brand-600', 'text-white', 'shadow-sm');
                btnModeDesigner.classList.add('text-dark-muted');
            }

            if (containerVisual) containerVisual.classList.add('hidden');
            if (containerHtml) containerHtml.classList.remove('hidden');

            if (badgeCanvas) badgeCanvas.classList.add('hidden');
            if (contextBadge1) contextBadge1.classList.add('hidden');
            if (previewHtmlCanvas) previewHtmlCanvas.classList.remove('hidden');
            if (contextHtml1) contextHtml1.classList.remove('hidden');
        } else {
            if (btnModeDesigner) {
                btnModeDesigner.classList.add('bg-brand-600', 'text-white', 'shadow-sm');
                btnModeDesigner.classList.remove('text-dark-muted');
            }
            if (btnModeHtml) {
                btnModeHtml.classList.remove('bg-brand-600', 'text-white', 'shadow-sm');
                btnModeHtml.classList.add('text-dark-muted');
            }

            if (containerHtml) containerHtml.classList.add('hidden');
            if (containerVisual) containerVisual.classList.remove('hidden');

            if (previewHtmlCanvas) previewHtmlCanvas.classList.add('hidden');
            if (contextHtml1) contextHtml1.classList.add('hidden');
            if (badgeCanvas) badgeCanvas.classList.remove('hidden');
            if (contextBadge1) contextBadge1.classList.remove('hidden');
        }

        updatePreview();
    }

    if (btnModeDesigner) btnModeDesigner.addEventListener('click', () => setMode('designer'));
    if (btnModeHtml) btnModeHtml.addEventListener('click', () => setMode('html'));

    if (btnInsertPlaceholder && inputRawHtml) {
        btnInsertPlaceholder.addEventListener('click', function() {
            const placeholder = '{role_name}';
            const start = inputRawHtml.selectionStart || 0;
            const end = inputRawHtml.selectionEnd || 0;
            const text = inputRawHtml.value;
            inputRawHtml.value = text.substring(0, start) + placeholder + text.substring(end);
            inputRawHtml.focus();
            inputRawHtml.setSelectionRange(start + placeholder.length, start + placeholder.length);
            updatePreview();
        });
    }

    if (btnReset) {
        btnReset.addEventListener('click', function() {
            function performReset() {
                if (inputRawHtml) inputRawHtml.value = '';
                if (colorStart) colorStart.value = '#4f46e5';
                if (colorEnd) colorEnd.value = '#6366f1';
                if (textColorInput) textColorInput.value = '#ffffff';
                if (borderColorInput) borderColorInput.value = '#818cf8';
                if (radiusInput) radiusInput.value = 9999;
                if (widthInput) widthInput.value = 1;
                if (paddingXInput) paddingXInput.value = 16;
                if (paddingYInput) paddingYInput.value = 6;
                if (fontSizeInput) fontSizeInput.value = 12;
                if (letterSpacingInput) letterSpacingInput.value = 1;
                if (iconSelect) iconSelect.value = '';
                if (hiddenIcon) hiddenIcon.value = '';
                if (watermarkInput) watermarkInput.value = '';
                if (effectSelect) effectSelect.value = 'none';
                currentBgMode = 'solid';
                currentBorderStyle = 'solid';
                if (hiddenPosX) hiddenPosX.value = 0;
                if (hiddenPosY) hiddenPosY.value = 0;
                setMode('designer');
            }

            if (window.AppNotify?.['confirm']) {
                window.AppNotify['confirm']({
                    title: designer.dataset.resetTitle || '',
                    confirmButtonText: designer.dataset.confirmButton || '',
                    cancelButtonText: designer.dataset.cancelButton || ''
                }).then((result) => {
                    if (result && result.isConfirmed) {
                        performReset();
                    }
                });
            } else {
                performReset();
            }
        });
    }

    const tabBtns = document.querySelectorAll('.btn-designer-tab');
    const tabContents = document.querySelectorAll('.designer-tab-content');

    tabBtns.forEach(function(btn) {
        btn.addEventListener('click', function() {
            const targetId = btn.dataset.designerTab;
            tabBtns.forEach(b => {
                b.classList.remove('bg-brand-600', 'text-white', 'shadow-sm');
                b.classList.add('text-dark-muted');
            });
            btn.classList.add('bg-brand-600', 'text-white', 'shadow-sm');
            btn.classList.remove('text-dark-muted');

            tabContents.forEach(c => c.classList.add('hidden'));
            const target = document.getElementById(targetId);
            if (target) target.classList.remove('hidden');
        });
    });

    const colorStart = document.getElementById('input-color-start');
    const colorEnd = document.getElementById('input-color-end');
    const textColorInput = document.getElementById('input-text-color');
    const borderColorInput = document.getElementById('input-border-color');

    const wellStart = document.getElementById('well-color-start');
    const wellEnd = document.getElementById('well-color-end');
    const wellText = document.getElementById('well-text-color');
    const wellBorder = document.getElementById('well-border-color');

    const hexStart = document.getElementById('hex-start-color');
    const hexEnd = document.getElementById('hex-end-color');
    const hexText = document.getElementById('hex-text-color');
    const hexBorder = document.getElementById('hex-border-color');

    const radiusInput = document.getElementById('input-border-radius');
    const widthInput = document.getElementById('input-border-width');
    const paddingXInput = document.getElementById('input-padding-x');
    const paddingYInput = document.getElementById('input-padding-y');
    const fontSizeInput = document.getElementById('input-font-size');
    const letterSpacingInput = document.getElementById('input-letter-spacing');
    const iconSelect = document.getElementById('select-icon');
    const watermarkInput = document.getElementById('input-watermark');
    const watermarkOpacityInput = document.getElementById('input-watermark-opacity');
    const effectSelect = document.getElementById('select-effect');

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
    const hiddenPaddingX = document.getElementById('designer-padding-x');
    const hiddenPaddingY = document.getElementById('designer-padding-y');
    const hiddenFontSize = document.getElementById('designer-font-size');
    const hiddenLetterSpacing = document.getElementById('designer-letter-spacing');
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
    const labelPaddingX = document.getElementById('label-padding-x');
    const labelPaddingY = document.getElementById('label-padding-y');
    const labelFontSize = document.getElementById('label-font-size');
    const labelLetterSpacing = document.getElementById('label-letter-spacing');
    const labelOpacity = document.getElementById('label-watermark-opacity');

    const nameField = document.querySelector('input[name="name"]');
    const badgeTextField = document.querySelector('input[name="badge_text"]');

    let currentBgMode = hiddenBgMode && hiddenBgMode.value ? hiddenBgMode.value : 'solid';
    let currentBorderStyle = hiddenBorderStyle && hiddenBorderStyle.value ? hiddenBorderStyle.value : 'solid';
    let currentAngle = (hiddenAngle && hiddenAngle.value) ? parseInt(hiddenAngle.value) : 135;
    let manualTextColorOverride = false;

    function getContrastingTextColor(hexColor) {
        if (!hexColor || !hexColor.startsWith('#')) return '#ffffff';
        let hex = hexColor.replace('#', '');
        if (hex.length === 3) hex = hex.split('').map(c => c + c).join('');
        const r = parseInt(hex.substring(0, 2), 16) || 0;
        const g = parseInt(hex.substring(2, 4), 16) || 0;
        const b = parseInt(hex.substring(4, 6), 16) || 0;
        const yiq = (r * 299 + g * 587 + b * 114) / 1000;
        return yiq >= 150 ? '#0f172a' : '#ffffff';
    }

    function syncColorWells() {
        if (wellStart && colorStart) applyCspStyles(wellStart, colorRules(colorStart.value));
        if (wellEnd && colorEnd) applyCspStyles(wellEnd, colorRules(colorEnd.value));
        if (wellText && textColorInput) applyCspStyles(wellText, colorRules(textColorInput.value));
        if (wellBorder && borderColorInput) applyCspStyles(wellBorder, colorRules(borderColorInput.value));

        if (hexStart && colorStart) hexStart.textContent = colorStart.value.toUpperCase();
        if (hexEnd && colorEnd) hexEnd.textContent = colorEnd.value.toUpperCase();
        if (hexText && textColorInput) hexText.textContent = textColorInput.value.toUpperCase();
        if (hexBorder && borderColorInput) hexBorder.textContent = borderColorInput.value.toUpperCase();
    }

    function updatePreview() {
        const textVal = (badgeTextField && badgeTextField.value) ? badgeTextField.value : ((nameField && nameField.value) ? nameField.value : (designer.dataset.previewFallback || ''));

        if (currentMode === 'html') {
            const rawHtml = inputRawHtml ? inputRawHtml.value : '';
            renderSanitizedBadgeMarkup(previewHtmlCanvas, rawHtml, textVal);
            renderSanitizedBadgeMarkup(contextHtml1, rawHtml, textVal);
            return;
        }

        if (hiddenBgMode) hiddenBgMode.value = currentBgMode;
        if (hiddenBgStart && colorStart) hiddenBgStart.value = colorStart.value;
        if (hiddenBgEnd && colorEnd) hiddenBgEnd.value = colorEnd.value;
        if (hiddenAngle) hiddenAngle.value = currentAngle;
        if (hiddenText && textColorInput) hiddenText.value = textColorInput.value;
        if (hiddenBorder && borderColorInput) hiddenBorder.value = borderColorInput.value;
        if (hiddenWidth && widthInput) hiddenWidth.value = widthInput.value;
        if (hiddenBorderStyle) hiddenBorderStyle.value = currentBorderStyle;
        if (hiddenRadius && radiusInput) hiddenRadius.value = radiusInput.value;
        if (hiddenPaddingX && paddingXInput) hiddenPaddingX.value = paddingXInput.value;
        if (hiddenPaddingY && paddingYInput) hiddenPaddingY.value = paddingYInput.value;
        if (hiddenFontSize && fontSizeInput) hiddenFontSize.value = fontSizeInput.value;
        if (hiddenLetterSpacing && letterSpacingInput) hiddenLetterSpacing.value = letterSpacingInput.value;
        if (hiddenIcon && iconSelect) hiddenIcon.value = iconSelect.value;
        if (hiddenWatermark && watermarkInput) hiddenWatermark.value = watermarkInput.value;
        if (hiddenOpacity && watermarkOpacityInput) hiddenOpacity.value = watermarkOpacityInput.value;
        if (hiddenEffect && effectSelect) hiddenEffect.value = effectSelect.value;

        if (labelRadius && radiusInput) labelRadius.textContent = radiusInput.value + 'px';
        if (labelWidth && widthInput) labelWidth.textContent = widthInput.value + 'px';
        if (labelPaddingX && paddingXInput) labelPaddingX.textContent = paddingXInput.value + 'px';
        if (labelPaddingY && paddingYInput) labelPaddingY.textContent = paddingYInput.value + 'px';
        if (labelFontSize && fontSizeInput) labelFontSize.textContent = fontSizeInput.value + 'px';
        if (labelLetterSpacing && letterSpacingInput) labelLetterSpacing.textContent = letterSpacingInput.value + 'px';
        if (labelOpacity && watermarkOpacityInput) labelOpacity.textContent = Math.round(watermarkOpacityInput.value * 100) + '%';

        syncColorWells();

        let bgCss = '';
        const startVal = colorStart ? colorStart.value : '#4f46e5';
        const endVal = colorEnd ? colorEnd.value : '#6366f1';
        const textValColor = textColorInput ? textColorInput.value : '#ffffff';
        const borderValColor = borderColorInput ? borderColorInput.value : '#818cf8';

        if (currentBgMode === 'linear') {
            bgCss = 'linear-gradient(' + currentAngle + 'deg, ' + startVal + ' 0%, ' + endVal + ' 100%)';
            if (hiddenBg) hiddenBg.value = bgCss;
        } else if (currentBgMode === 'radial') {
            bgCss = 'radial-gradient(circle at center, ' + startVal + ' 0%, ' + endVal + ' 100%)';
            if (hiddenBg) hiddenBg.value = bgCss;
        } else {
            bgCss = startVal;
            if (hiddenBg) hiddenBg.value = bgCss;
        }

        const previewRules = {
            ...(bgCss.includes('gradient') ? { background: bgCss } : { 'background-color': bgCss }),
            color: textValColor,
            padding: (paddingYInput ? paddingYInput.value : 6) + 'px ' + (paddingXInput ? paddingXInput.value : 16) + 'px',
            'font-size': (fontSizeInput ? fontSizeInput.value : 12) + 'px',
            'letter-spacing': (letterSpacingInput ? letterSpacingInput.value : 1) + 'px',
            position: 'relative',
            overflow: 'hidden'
        };
        
        const wVal = widthInput ? parseInt(widthInput.value) : 1;
        if (wVal > 0) {
            let borderStyleName = (['solid', 'dashed', 'double'].includes(currentBorderStyle)) ? currentBorderStyle : 'solid';
            previewRules.border = wVal + 'px ' + borderStyleName + ' ' + borderValColor;
        } else {
            previewRules.border = 'none';
        }

        previewRules['border-radius'] = (radiusInput ? radiusInput.value : 9999) + 'px';

        const effVal = effectSelect ? effectSelect.value : 'none';
        if (effVal === 'glow' || currentBorderStyle === 'glow') {
            previewRules['box-shadow'] = '0 0 12px ' + borderValColor;
        } else if (effVal === 'neon') {
            previewRules['box-shadow'] = '0 0 8px ' + startVal + ', 0 0 16px ' + borderValColor;
        }

        if (badgeCanvas) applyCspStyles(badgeCanvas, previewRules);
        if (contextBadge1) applyCspStyles(contextBadge1, previewRules);

        if (previewTextEl) previewTextEl.textContent = textVal;
        if (contextBadge1) contextBadge1.textContent = textVal;

        if (iconSelect && iconSelect.value) {
            if (previewIconEl) {
                previewIconEl.classList.remove('hidden');
                previewIconEl.classList.add('inline-flex');
                let iconClass = iconSelect.value;
                if (!iconClass.includes(' ')) {
                    iconClass = 'fa-solid ' + iconClass;
                }
                previewIconEl.replaceChildren(createSafeIcon(iconClass));
            }
        } else {
            if (previewIconEl) {
                previewIconEl.classList.add('hidden');
                previewIconEl.classList.remove('inline-flex');
            }
        }

        if (previewWatermarkEl && watermarkInput && watermarkOpacityInput) {
            previewWatermarkEl.textContent = watermarkInput.value;
            applyCspStyles(previewWatermarkEl, { opacity: watermarkOpacityInput.value });
        }
    }

    const debouncedUpdatePreview = (function() {
        let timer = null;
        return function() {
            clearTimeout(timer);
            timer = setTimeout(updatePreview, 150);
        };
    })();

    if (inputRawHtml) inputRawHtml.addEventListener('input', debouncedUpdatePreview);

    document.querySelectorAll('.btn-bg-mode').forEach(function(btn) {
        btn.addEventListener('click', function() {
            currentBgMode = btn.dataset.bgMode;
            document.querySelectorAll('.btn-bg-mode').forEach(b => {
                b.classList.remove('text-white', 'bg-brand-600');
                b.classList.add('text-dark-muted');
            });
            btn.classList.add('text-white', 'bg-brand-600');
            btn.classList.remove('text-dark-muted');
            updatePreview();
        });
    });

    document.querySelectorAll('.btn-gradient-angle').forEach(function(btn) {
        btn.addEventListener('click', function() {
            currentAngle = parseInt(btn.dataset.angle) || 135;
            document.querySelectorAll('.btn-gradient-angle').forEach(b => {
                b.classList.remove('text-white', 'bg-brand-600');
                b.classList.add('text-dark-muted');
            });
            btn.classList.add('text-white', 'bg-brand-600');
            btn.classList.remove('text-dark-muted');
            updatePreview();
        });
    });

    document.querySelectorAll('.btn-border-style').forEach(function(btn) {
        btn.addEventListener('click', function() {
            currentBorderStyle = btn.dataset.borderStyle;
            document.querySelectorAll('.btn-border-style').forEach(b => {
                b.classList.remove('text-white', 'bg-brand-600');
                b.classList.add('text-dark-muted');
            });
            btn.classList.add('text-white', 'bg-brand-600');
            btn.classList.remove('text-dark-muted');
            updatePreview();
        });
    });

    if (colorStart) {
        colorStart.addEventListener('input', function() {
            if (!manualTextColorOverride && textColorInput) {
                textColorInput.value = getContrastingTextColor(colorStart.value);
            }
            debouncedUpdatePreview();
        });
    }
    if (colorEnd) colorEnd.addEventListener('input', debouncedUpdatePreview);

    if (textColorInput) {
        textColorInput.addEventListener('input', function() {
            manualTextColorOverride = true;
            debouncedUpdatePreview();
        });
    }

    if (borderColorInput) borderColorInput.addEventListener('input', debouncedUpdatePreview);
    if (radiusInput) radiusInput.addEventListener('input', debouncedUpdatePreview);
    if (widthInput) widthInput.addEventListener('input', debouncedUpdatePreview);
    if (paddingXInput) paddingXInput.addEventListener('input', debouncedUpdatePreview);
    if (paddingYInput) paddingYInput.addEventListener('input', debouncedUpdatePreview);
    if (fontSizeInput) fontSizeInput.addEventListener('input', debouncedUpdatePreview);
    if (letterSpacingInput) letterSpacingInput.addEventListener('input', debouncedUpdatePreview);
    if (watermarkInput) watermarkInput.addEventListener('input', debouncedUpdatePreview);
    if (watermarkOpacityInput) watermarkOpacityInput.addEventListener('input', debouncedUpdatePreview);
    if (effectSelect) effectSelect.addEventListener('change', updatePreview);

    if (badgeTextField) badgeTextField.addEventListener('input', debouncedUpdatePreview);
    if (nameField) nameField.addEventListener('input', debouncedUpdatePreview);

    const iconWrapper = document.getElementById('custom-icon-select-wrapper');
    const iconTrigger = document.getElementById('custom-icon-trigger');
    const iconTriggerContent = document.getElementById('custom-icon-trigger-content');
    const iconChevron = document.getElementById('custom-icon-chevron');
    const iconDropdown = document.getElementById('custom-icon-dropdown');
    const iconSearch = document.getElementById('custom-icon-search');
    const iconOptions = document.querySelectorAll('.custom-icon-option');

    if (iconTrigger && iconDropdown) {
        iconTrigger.addEventListener('click', function(e) {
            e.stopPropagation();
            const isHidden = iconDropdown.classList.contains('hidden');
            if (isHidden) {
                iconDropdown.classList.remove('hidden');
                if (iconChevron) iconChevron.classList.add('rotate-180');
                if (iconSearch) iconSearch.focus();
            } else {
                iconDropdown.classList.add('hidden');
                if (iconChevron) iconChevron.classList.remove('rotate-180');
            }
        });

        if (iconSearch) {
            iconSearch.addEventListener('click', function(e) { e.stopPropagation(); });
            iconSearch.addEventListener('input', function() {
                const query = iconSearch.value.toLowerCase().trim();
                iconOptions.forEach(function(opt) {
                    const labelText = (opt.dataset.label || '').toLowerCase();
                    const valText = (opt.dataset.value || '').toLowerCase();
                    if (labelText.includes(query) || valText.includes(query)) {
                        opt.classList.remove('hidden');
                    } else {
                        opt.classList.add('hidden');
                    }
                });
            });
        }

        iconOptions.forEach(function(opt) {
            opt.addEventListener('click', function(e) {
                e.stopPropagation();
                const val = opt.dataset.value;
                const label = opt.dataset.label;
                const iconClass = opt.dataset.iconClass;

                if (iconSelect) iconSelect.value = val;
                if (hiddenIcon) hiddenIcon.value = val;

                if (iconTriggerContent) {
                    const icon = val === ''
                        ? createSafeIcon('fa-solid fa-ban', ['text-dark-muted', 'text-sm'])
                        : createSafeIcon(iconClass, ['text-brand-400', 'text-sm']);
                    const labelElement = document.createElement('span');
                    labelElement.textContent = label || '';
                    iconTriggerContent.replaceChildren(icon, labelElement);
                }

                iconOptions.forEach(o => {
                    o.classList.remove('bg-brand-600/30', 'text-white', 'font-bold');
                    o.classList.add('text-dark-muted');
                    const chk = o.querySelector('.icon-option-check');
                    if (chk) chk.remove();
                });
                opt.classList.add('bg-brand-600/30', 'text-white', 'font-bold');
                opt.classList.remove('text-dark-muted');
                opt.appendChild(createSafeIcon('fa-solid fa-check', ['text-brand-400', 'text-xs', 'icon-option-check']));

                iconDropdown.classList.add('hidden');
                if (iconChevron) iconChevron.classList.remove('rotate-180');
                updatePreview();
            });
        });

        document.addEventListener('click', function(e) {
            if (iconWrapper && !iconWrapper.contains(e.target)) {
                iconDropdown.classList.add('hidden');
                if (iconChevron) iconChevron.classList.remove('rotate-180');
            }
        });
    }

    const presetBtns = document.querySelectorAll('.btn-badge-preset');
    presetBtns.forEach(function(btn) {
        btn.addEventListener('click', function() {
            presetBtns.forEach(b => {
                b.classList.remove('ring-4', 'ring-brand-500/50');
                const check = b.querySelector('.preset-check-icon');
                if (check) check.classList.add('opacity-0');
            });
            btn.classList.add('ring-4', 'ring-brand-500/50');
            const check = btn.querySelector('.preset-check-icon');
            if (check) check.classList.remove('opacity-0');

            if (colorStart) colorStart.value = btn.dataset.text === '#ffffff' ? '#4f46e5' : '#059669';
            if (colorEnd) colorEnd.value = btn.dataset.border;
            currentBgMode = 'linear';

            manualTextColorOverride = false;
            if (textColorInput) textColorInput.value = btn.dataset.text || getContrastingTextColor(colorStart ? colorStart.value : '#4f46e5');
            if (borderColorInput) borderColorInput.value = btn.dataset.border;
            if (radiusInput) radiusInput.value = btn.dataset.radius;
            if (effectSelect) effectSelect.value = btn.dataset.effect || 'none';
            updatePreview();
        });
    });

    let isDragging = false;
    let startX = 0;
    let startY = 0;
    let currentX = (hiddenPosX && hiddenPosX.value) ? parseInt(hiddenPosX.value) : 0;
    let currentY = (hiddenPosY && hiddenPosY.value) ? parseInt(hiddenPosY.value) : 0;

    function onMouseMove(e) {
        if (isDragging) {
            doDrag(e.clientX, e.clientY, e);
        }
    }

    function onTouchMove(e) {
        if (isDragging && e.touches && e.touches[0]) {
            doDrag(e.touches[0].clientX, e.touches[0].clientY, e);
        }
    }

    function onDragEnd() {
        stopDrag();
        window.removeEventListener('mousemove', onMouseMove);
        window.removeEventListener('touchmove', onTouchMove);
        window.removeEventListener('mouseup', onDragEnd);
        window.removeEventListener('touchend', onDragEnd);
    }

    function startDrag(clientX, clientY, e) {
        isDragging = true;
        startX = clientX - currentX;
        startY = clientY - currentY;
        if (e && e.preventDefault) e.preventDefault();
        if (badgeCanvas) badgeCanvas.classList.add('scale-105', 'ring-2', 'ring-brand-500/50');
        window.addEventListener('mousemove', onMouseMove);
        window.addEventListener('touchmove', onTouchMove, { passive: false });
        window.addEventListener('mouseup', onDragEnd);
        window.addEventListener('touchend', onDragEnd);
    }

    function doDrag(clientX, clientY, e) {
        if (!isDragging) return;
        if (e && e.preventDefault) e.preventDefault();
        currentX = Math.max(-40, Math.min(40, clientX - startX));
        currentY = Math.max(-40, Math.min(40, clientY - startY));

        if (hiddenPosX) hiddenPosX.value = currentX;
        if (hiddenPosY) hiddenPosY.value = currentY;
        if (previewIconEl) {
            applyCspStyles(previewIconEl, { transform: 'translate(' + currentX + 'px,' + currentY + 'px)' });
        }
    }

    function stopDrag() {
        if (isDragging) {
            isDragging = false;
            if (badgeCanvas) badgeCanvas.classList.remove('scale-105', 'ring-2', 'ring-brand-500/50');
        }
    }

    if (badgeCanvas) {
        badgeCanvas.addEventListener('mousedown', function(e) {
            startDrag(e.clientX, e.clientY, e);
        });
        badgeCanvas.addEventListener('touchstart', function(e) {
            if (e.touches && e.touches[0]) {
                startDrag(e.touches[0].clientX, e.touches[0].clientY, e);
            }
        }, { passive: false });
    }

    setMode(currentMode);
});
