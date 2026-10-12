document.addEventListener('DOMContentLoaded', function() {
    const inputName = document.getElementById('inputCatName');
    const inputSlug = document.getElementById('inputCatSlug');
    const toggleAutoSlug = document.getElementById('toggleAutoSlug');
    const slugLockIcon = document.getElementById('slugLockIcon');

    function slugify(text) {
        return String(text || '')
            .toLowerCase()
            .replace(/i̇/g, 'i')
            .replace(/ı/g, 'i')
            .replace(/ğ/g, 'g')
            .replace(/ü/g, 'u')
            .replace(/ş/g, 's')
            .replace(/ö/g, 'o')
            .replace(/ç/g, 'c')
            .replace(/[^a-z0-9 -]/g, '')
            .replace(/\s+/g, '-')
            .replace(/-+/g, '-')
            .replace(/^-+|-+$/g, '');
    }

    function updateSlug() {
        if (toggleAutoSlug && toggleAutoSlug.checked && inputName && inputSlug) {
            inputSlug.value = slugify(inputName.value);
        }
    }

    if (inputName) {
        inputName.addEventListener('input', updateSlug);
    }

    if (toggleAutoSlug && inputSlug) {
        toggleAutoSlug.addEventListener('change', function() {
            if (this.checked) {
                inputSlug.readOnly = true;
                inputSlug.classList.add('readonly:cursor-not-allowed', 'bg-dark-bg/60');
                inputSlug.classList.remove('bg-dark-bg');
                if (slugLockIcon) {
                    const icon = document.createElement('i');
                    icon.classList.add('fa-solid', 'fa-lock', 'text-emerald-500');
                    slugLockIcon.replaceChildren(icon);
                }
                updateSlug();
            } else {
                inputSlug.readOnly = false;
                inputSlug.classList.remove('readonly:cursor-not-allowed', 'bg-dark-bg/60');
                inputSlug.classList.add('bg-dark-bg');
                if (slugLockIcon) {
                    const icon = document.createElement('i');
                    icon.classList.add('fa-solid', 'fa-lock-open', 'text-amber-500');
                    slugLockIcon.replaceChildren(icon);
                }
            }
        });
    }

    const inputCatIcon = document.getElementById('inputCatIcon');
    const inputCatImage = document.getElementById('inputCatImage');
    const inputCatImageFile = document.getElementById('image_file');
    const inputCatBannerImage = document.getElementById('inputCatBannerImage');
    const inputCatBannerFile = document.getElementById('banner_file');
    const iconPreviewContainer = document.getElementById('catIconPreviewBox');
    const bannerPreviewContainer = document.getElementById('catBannerPreviewBox');
    const inputIconSearch = document.getElementById('searchIconInput');
    const iconItems = document.querySelectorAll('.btn-icon-select');

    function renderImagePreview(source) {
        const image = document.createElement('img');
        image.classList.add('w-full', 'h-full', 'object-cover');
        image.src = source;
        iconPreviewContainer.replaceChildren(image);
    }

    function renderIconPreview(iconName) {
        const safeIconName = /^fa-[a-z0-9-]+$/.test(iconName) ? iconName : 'fa-folder';
        const icon = document.createElement('i');
        icon.id = 'iconPreviewEl';
        icon.classList.add('fa-solid', safeIconName);
        iconPreviewContainer.replaceChildren(icon);
    }

    function resolvePreviewImageUrl(value) {
        try {
            const url = new URL(value, window.location.origin);
            return ['http:', 'https:', 'blob:'].includes(url.protocol) ? url.href : '';
        } catch {
            return '';
        }
    }

    function renderBannerPreview(source) {
        if (!bannerPreviewContainer) return;
        const image = document.createElement('img');
        image.src = source;
        bannerPreviewContainer.replaceChildren(image);
    }

    function renderBannerPlaceholder() {
        if (!bannerPreviewContainer) return;
        const placeholder = document.createElement('div');
        placeholder.classList.add('admin-cat-banner-placeholder');
        const icon = document.createElement('i');
        icon.classList.add('fa-regular', 'fa-image');
        placeholder.appendChild(icon);
        const label = document.createElement('span');
        label.textContent = bannerPreviewContainer.dataset.placeholderLabel || '';
        placeholder.appendChild(label);
        bannerPreviewContainer.replaceChildren(placeholder);
    }

    function updateBannerPreview() {
        if (!bannerPreviewContainer) return;
        if (inputCatBannerFile && inputCatBannerFile.files && inputCatBannerFile.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const source = typeof e.target?.result === 'string' ? e.target.result : '';
                if (source.startsWith('data:image/')) {
                    renderBannerPreview(source);
                }
            };
            reader.readAsDataURL(inputCatBannerFile.files[0]);
            return;
        }

        const bannerValue = inputCatBannerImage ? inputCatBannerImage.value.trim() : '';
        const safeBannerUrl = bannerValue !== '' ? resolvePreviewImageUrl(bannerValue) : '';
        if (safeBannerUrl !== '') {
            renderBannerPreview(safeBannerUrl);
            return;
        }
        renderBannerPlaceholder();
    }

    function updatePreview() {
        if (!iconPreviewContainer) return;
        if (inputCatImageFile && inputCatImageFile.files && inputCatImageFile.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const source = typeof e.target?.result === 'string' ? e.target.result : '';
                if (source.startsWith('data:image/')) {
                    renderImagePreview(source);
                }
            };
            reader.readAsDataURL(inputCatImageFile.files[0]);
            return;
        }

        const imgVal = inputCatImage ? inputCatImage.value.trim() : '';
        if (imgVal !== '') {
            const safeImageUrl = resolvePreviewImageUrl(imgVal);
            if (safeImageUrl !== '') {
                renderImagePreview(safeImageUrl);
                return;
            }
        }

        const iconVal = inputCatIcon && inputCatIcon.value.trim() ? inputCatIcon.value.trim() : 'fa-folder';
        renderIconPreview(iconVal);
    }

    iconItems.forEach(item => {
        item.addEventListener('click', function() {
            const code = this.getAttribute('data-icon');
            if (inputCatIcon) inputCatIcon.value = code;
            iconItems.forEach(i => i.classList.remove('bg-brand-600', 'text-white', 'shadow-md'));
            this.classList.add('bg-brand-600', 'text-white', 'shadow-md');
            updatePreview();
        });
    });

    if (inputCatIcon) {
        inputCatIcon.addEventListener('input', updatePreview);
    }
    if (inputCatImage) {
        inputCatImage.addEventListener('input', updatePreview);
    }
    if (inputCatImageFile) {
        inputCatImageFile.addEventListener('change', updatePreview);
    }
    if (inputCatBannerImage) {
        inputCatBannerImage.addEventListener('input', updateBannerPreview);
    }
    if (inputCatBannerFile) {
        inputCatBannerFile.addEventListener('change', updateBannerPreview);
    }

    if (inputIconSearch) {
        inputIconSearch.addEventListener('input', function() {
            const q = this.value.toLowerCase().trim();
            iconItems.forEach(item => {
                const code = item.getAttribute('data-icon') || '';
                if (q === '' || code.includes(q)) {
                    item.classList.remove('hidden');
                } else {
                    item.classList.add('hidden');
                }
            });
        });
    }

    const seoPreview = document.querySelector('[data-category-seo-preview]');
    const seoTitleInput = document.getElementById('inputSeoMetaTitle');
    const seoDescriptionInput = document.getElementById('inputSeoMetaDesc');
    const seoTitlePreview = document.getElementById('seoSerpTitle');
    const seoDescriptionPreview = document.getElementById('seoSerpDesc');
    const seoTitleCount = document.getElementById('seoTitleCount');
    const seoDescriptionCount = document.getElementById('seoDescCount');

    function updateSeoPreview() {
        const titleValue = seoTitleInput ? seoTitleInput.value.trim() : '';
        const descriptionValue = seoDescriptionInput ? seoDescriptionInput.value.trim() : '';
        if (seoTitlePreview && seoPreview) {
            seoTitlePreview.textContent = titleValue || seoPreview.dataset.titleFallback || '';
        }
        if (seoDescriptionPreview && seoPreview) {
            seoDescriptionPreview.textContent = descriptionValue || seoPreview.dataset.descriptionFallback || '';
        }
        if (seoTitleCount) {
            seoTitleCount.textContent = `${titleValue.length} / 60`;
        }
        if (seoDescriptionCount) {
            seoDescriptionCount.textContent = `${descriptionValue.length} / 160`;
        }
    }

    if (seoTitleInput) {
        seoTitleInput.addEventListener('input', updateSeoPreview);
    }
    if (seoDescriptionInput) {
        seoDescriptionInput.addEventListener('input', updateSeoPreview);
    }
    updateSeoPreview();
});
