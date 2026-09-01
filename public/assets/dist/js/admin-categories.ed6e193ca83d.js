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
                if (slugLockIcon) slugLockIcon.innerHTML = '<i class="fa-solid fa-lock text-emerald-500"></i>';
                updateSlug();
            } else {
                inputSlug.readOnly = false;
                inputSlug.classList.remove('readonly:cursor-not-allowed', 'bg-dark-bg/60');
                inputSlug.classList.add('bg-dark-bg');
                if (slugLockIcon) slugLockIcon.innerHTML = '<i class="fa-solid fa-lock-open text-amber-500"></i>';
            }
        });
    }

    const inputCatIcon = document.getElementById('inputCatIcon');
    const inputCatImage = document.getElementById('inputCatImage');
    const inputCatImageFile = document.getElementById('inputCatImageFile');
    const iconPreviewContainer = document.getElementById('iconPreviewContainer');
    const inputIconSearch = document.getElementById('inputIconSearch');
    const iconItems = document.querySelectorAll('.icon-picker-item');

    function updatePreview() {
        if (!iconPreviewContainer) return;
        if (inputCatImageFile && inputCatImageFile.files && inputCatImageFile.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                iconPreviewContainer.innerHTML = `<img src="${e.target.result}" class="w-full h-full object-cover">`;
            };
            reader.readAsDataURL(inputCatImageFile.files[0]);
            return;
        }

        const imgVal = inputCatImage ? inputCatImage.value.trim() : '';
        if (imgVal !== '') {
            iconPreviewContainer.innerHTML = `<img src="${imgVal}" class="w-full h-full object-cover">`;
            return;
        }

        const iconVal = inputCatIcon && inputCatIcon.value.trim() ? inputCatIcon.value.trim() : 'fa-folder';
        iconPreviewContainer.innerHTML = `<i id="iconPreviewEl" class="fa-solid ${iconVal}"></i>`;
    }

    iconItems.forEach(item => {
        item.addEventListener('click', function() {
            const code = this.getAttribute('data-icon-code');
            if (inputCatIcon) inputCatIcon.value = code;
            iconItems.forEach(i => i.classList.remove('border-brand-500', 'bg-brand-600/20', 'text-brand-500', 'font-bold'));
            this.classList.add('border-brand-500', 'bg-brand-600/20', 'text-brand-500', 'font-bold');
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

    if (inputIconSearch) {
        inputIconSearch.addEventListener('input', function() {
            const q = this.value.toLowerCase().trim();
            iconItems.forEach(item => {
                const code = item.getAttribute('data-icon-code') || '';
                if (q === '' || code.includes(q)) {
                    item.style.display = 'flex';
                } else {
                    item.style.display = 'none';
                }
            });
        });
    }

    const tabBtnIcon = document.getElementById('tabBtnIcon');
    const tabBtnImage = document.getElementById('tabBtnImage');
    const tabContentIcon = document.getElementById('tabContentIcon');
    const tabContentImage = document.getElementById('tabContentImage');

    if (tabBtnIcon && tabBtnImage && tabContentIcon && tabContentImage) {
        tabBtnIcon.addEventListener('click', function() {
            tabBtnIcon.className = 'px-4 py-2 rounded-xl text-xs font-bold bg-brand-600 text-white transition-all cursor-pointer border-0 flex items-center gap-2';
            tabBtnImage.className = 'px-4 py-2 rounded-xl text-xs font-bold bg-dark-bg text-dark-muted hover:text-brand-600 border border-dark-border/60 transition-all cursor-pointer flex items-center gap-2';
            tabContentIcon.classList.remove('hidden');
            tabContentImage.classList.add('hidden');
        });

        tabBtnImage.addEventListener('click', function() {
            tabBtnImage.className = 'px-4 py-2 rounded-xl text-xs font-bold bg-brand-600 text-white transition-all cursor-pointer border-0 flex items-center gap-2';
            tabBtnIcon.className = 'px-4 py-2 rounded-xl text-xs font-bold bg-dark-bg text-dark-muted hover:text-brand-600 border border-dark-border/60 transition-all cursor-pointer flex items-center gap-2';
            tabContentImage.classList.remove('hidden');
            tabContentIcon.classList.add('hidden');
        });
    }
});
