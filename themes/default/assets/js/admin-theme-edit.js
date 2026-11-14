function initAdminThemeEdit(root) {
    const container = root instanceof Element || root instanceof Document ? root : document;
    const form = container.querySelector('#theme-defaults-form') || document.getElementById('theme-defaults-form');
    if (!form || form.__themeEditBound) {
        return;
    }
    form.__themeEditBound = true;

    const applyCspStyles = (element, rules) => {
        if (window.CspStyleRegistry && typeof window.CspStyleRegistry.apply === 'function') {
            window.CspStyleRegistry.apply(element, rules);
            return;
        }
        if (element && element['style']) {
            Object.entries(rules).forEach(([k, v]) => {
                element['style'].setProperty(k, v);
            });
        }
    };

    const accentRadios = document.querySelectorAll('input[name="accent"]');
    const customHexWrap = document.getElementById('custom-hex-wrap');
    const customHexPicker = document.getElementById('custom-hex-picker');
    const customHexText = document.getElementById('custom-hex-text');
    const customSwatch = document.getElementById('custom-accent-swatch');
    const customRadio = document.getElementById('accent-radio-custom');
    const modeRadios = document.querySelectorAll('input[name="mode"]');
    const modeTabs = document.querySelectorAll('.color-mode-tab-btn');
    const modePanes = document.querySelectorAll('.mode-color-pane');

    const previewBox = document.getElementById('theme-live-preview-box');
    const previewCard = document.getElementById('preview-card');
    const previewTitle = document.getElementById('preview-title');
    const previewSubtitle = document.getElementById('preview-subtitle');
    const previewParagraph = document.getElementById('preview-paragraph');
    const previewAvatar = document.getElementById('preview-avatar');
    const previewBtnPrimary = document.getElementById('preview-btn-primary');
    const previewBtnOutline = document.getElementById('preview-btn-outline');
    const previewInputWrap = document.getElementById('preview-input-wrap');

    const accentPresets = {
        'crimson': '#D91438',
        'emerald': '#059669',
        'indigo': '#6366F1',
        'amber': '#D97706',
        'cyan': '#06B6D4'
    };

    function getSelectedAccentColor() {
        let selected = document.querySelector('input[name="accent"]:checked');
        if (!selected) return '#D91438';
        if (selected.value === 'custom') {
            return customHexText ? (customHexText.value.trim() || '#D91438') : '#D91438';
        }
        return accentPresets[selected.value] || '#D91438';
    }

    function getSelectedMode() {
        let selected = document.querySelector('input[name="mode"]:checked');
        return selected ? selected.value : 'dark';
    }

    function updateLivePreview() {
        const mode = getSelectedMode();
        const accent = getSelectedAccentColor();

        const bgInput = document.querySelector(`input[name="mode_colors[${mode}][--color-bg]"]`);
        const surfaceInput = document.querySelector(`input[name="mode_colors[${mode}][--color-surface]"]`);
        const elevatedInput = document.querySelector(`input[name="mode_colors[${mode}][--color-surface-elevated]"]`);
        const borderInput = document.querySelector(`input[name="mode_colors[${mode}][--color-border]"]`);
        const textInput = document.querySelector(`input[name="mode_colors[${mode}][--color-text]"]`);
        const mutedInput = document.querySelector(`input[name="mode_colors[${mode}][--color-text-muted]"]`);

        const bg = bgInput ? bgInput.value : '#0D1016';
        const surface = surfaceInput ? surfaceInput.value : '#151A23';
        const elevated = elevatedInput ? elevatedInput.value : '#1C2330';
        const border = borderInput ? borderInput.value : '#2B3443';
        const text = textInput ? textInput.value : '#F1F5F9';
        const muted = mutedInput ? mutedInput.value : '#A8B3C5';

        if (previewBox) {
            applyCspStyles(previewBox, { 'background-color': bg, 'border-color': border });
        }
        if (previewCard) {
            applyCspStyles(previewCard, { 'background-color': surface, 'border-color': border });
        }
        if (previewTitle) applyCspStyles(previewTitle, { 'color': text });
        if (previewSubtitle) applyCspStyles(previewSubtitle, { 'color': muted });
        if (previewParagraph) applyCspStyles(previewParagraph, { 'color': text });
        if (previewAvatar) applyCspStyles(previewAvatar, { 'background-color': accent });
        if (previewBtnPrimary) applyCspStyles(previewBtnPrimary, { 'background-color': accent });
        if (previewBtnOutline) {
            applyCspStyles(previewBtnOutline, { 'color': text, 'border-color': border });
        }
        if (previewInputWrap) {
            applyCspStyles(previewInputWrap, { 'background-color': elevated, 'border-color': border });
        }
    }

    accentRadios.forEach(function(radio) {
        radio.addEventListener('change', function() {
            if (this.value === 'custom') {
                if (customHexWrap) customHexWrap.classList.remove('hidden');
            } else {
                if (customHexWrap) customHexWrap.classList.add('hidden');
            }
            updateLivePreview();
        });
    });

    if (customHexPicker && customHexText) {
        customHexPicker.addEventListener('input', function() {
            customHexText.value = this.value;
            if (customSwatch) applyCspStyles(customSwatch, { 'background-color': this.value });
            if (customRadio) customRadio.checked = true;
            if (customHexWrap) customHexWrap.classList.remove('hidden');
            updateLivePreview();
        });
        customHexText.addEventListener('input', function() {
            if (/^#[0-9a-fA-F]{6}$/.test(this.value)) {
                customHexPicker.value = this.value;
                if (customSwatch) applyCspStyles(customSwatch, { 'background-color': this.value });
                if (customRadio) customRadio.checked = true;
                updateLivePreview();
            }
        });
    }

    modeRadios.forEach(function(radio) {
        radio.addEventListener('change', function() {
            const m = this.value;
            modeTabs.forEach(function(btn) {
                if (btn.dataset.mode === m) {
                    btn.classList.remove('bg-dark-bg', 'text-dark-muted');
                    btn.classList.add('bg-brand-600', 'text-white');
                } else {
                    btn.classList.remove('bg-brand-600', 'text-white');
                    btn.classList.add('bg-dark-bg', 'text-dark-muted');
                }
            });
            modePanes.forEach(function(pane) {
                if (pane.id === 'mode-colors-' + m) {
                    pane.classList.remove('hidden');
                } else {
                    pane.classList.add('hidden');
                }
            });
            updateLivePreview();
        });
    });

    modeTabs.forEach(function(tab) {
        tab.addEventListener('click', function() {
            const m = this.dataset.mode;
            modeTabs.forEach(function(b) {
                b.classList.remove('bg-brand-600', 'text-white');
                b.classList.add('bg-dark-bg', 'text-dark-muted');
            });
            this.classList.remove('bg-dark-bg', 'text-dark-muted');
            this.classList.add('bg-brand-600', 'text-white');
            modePanes.forEach(function(pane) {
                if (pane.id === 'mode-colors-' + m) {
                    pane.classList.remove('hidden');
                } else {
                    pane.classList.add('hidden');
                }
            });
        });
    });

    document.querySelectorAll('.token-color-picker').forEach(function(picker) {
        picker.addEventListener('input', function() {
            const targetId = this.dataset.target;
            const input = document.getElementById(targetId);
            if (input) {
                input.value = this.value;
                updateLivePreview();
            }
        });
    });

    document.querySelectorAll('.mode-color-pane input[type="text"]').forEach(function(input) {
        input.addEventListener('input', function() {
            updateLivePreview();
        });
    });

    form.addEventListener('submit', function() {
        const selectedAccent = document.querySelector('input[name="accent"]:checked');
        if (selectedAccent && selectedAccent.value === 'custom' && customHexText) {
            selectedAccent.value = customHexText.value.trim() || '#D91438';
        }
    });

    updateLivePreview();
}

if (typeof window !== 'undefined') {
    window.initAdminThemeEdit = initAdminThemeEdit;
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
        initAdminThemeEdit();
    });
} else {
    initAdminThemeEdit();
}

document.addEventListener('htmx:after:swap', function(e) {
    initAdminThemeEdit(e.target instanceof Element ? e.target : document);
});
