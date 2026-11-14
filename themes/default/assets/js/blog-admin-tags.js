export function initBlogAdminTags(scope = document) {
    const form = scope.querySelector('[data-tag-form="true"]:not([data-bound="1"])');
    if (!form) {
        return;
    }

    form.setAttribute('data-bound', '1');

    const nameInput = form.querySelector('[data-tag-input="name"]');
    const styleInput = form.querySelector('[data-tag-input="style"]');
    const colorInput = form.querySelector('[data-tag-input="color"]');
    const previewLight = form.querySelector('#tag-preview-light');
    const previewDark = form.querySelector('#tag-preview-dark');

    function updatePreview() {
        const name = (nameInput && nameInput.value.trim()) || 'ornek-etiket';
        const style = (styleInput && styleInput.value) || 'light';
        const color = (colorInput && colorInput.value) || '#64748b';

        [previewLight, previewDark].forEach((el) => {
            if (!el) return;
            el.textContent = '#' + name;
            el.className = 'blog-tag blog-tag--' + style;
            el.style.setProperty('--tag-color', color);
        });
    }

    if (nameInput) nameInput.addEventListener('input', updatePreview);
    if (styleInput) styleInput.addEventListener('change', updatePreview);
    if (colorInput) colorInput.addEventListener('input', updatePreview);

    updatePreview();
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => initBlogAdminTags(document));
    } else {
        initBlogAdminTags(document);
    }
    document.addEventListener('htmx:after:swap', (e) => initBlogAdminTags((e.detail?.ctx?.target ?? e.target) || document));
}
