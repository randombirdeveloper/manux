(function(window) {
    function initBadgeIconPicker(options) {
        const iconWrapper = options.iconWrapper;
        const iconTrigger = options.iconTrigger;
        const iconTriggerContent = options.iconTriggerContent;
        const iconChevron = options.iconChevron;
        const iconDropdown = options.iconDropdown;
        const iconSearch = options.iconSearch;
        const iconOptions = options.iconOptions;
        const iconSelect = options.iconSelect;
        const hiddenIcon = options.hiddenIcon;
        const createSafeIcon = options.createSafeIcon;
        const updatePreview = options.updatePreview;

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
    }

    function initBadgeDragAndDrop(options) {
        const dragHandle = options.dragHandle;
        const hiddenPosX = options.hiddenPosX;
        const hiddenPosY = options.hiddenPosY;
        const applyCspStyles = options.applyCspStyles;
        const previewIconEl = options.previewIconEl;
        const isVisualActive = options.isVisualActive;

        let isDragging = false;
        let startX = 0;
        let startY = 0;
        let currentX = (hiddenPosX && hiddenPosX.value) ? parseInt(hiddenPosX.value, 10) : 0;
        let currentY = (hiddenPosY && hiddenPosY.value) ? parseInt(hiddenPosY.value, 10) : 0;

        function startDrag(e) {
            if (!isVisualActive()) return;
            isDragging = true;
            const clientX = e.clientX || (e.touches && e.touches[0].clientX);
            const clientY = e.clientY || (e.touches && e.touches[0].clientY);
            startX = clientX - currentX;
            startY = clientY - currentY;
            if (dragHandle) dragHandle.classList.add('cursor-grabbing', 'ring-2', 'ring-brand-500');
            e.preventDefault();
        }

        function onDrag(e) {
            if (!isDragging) return;
            const clientX = e.clientX || (e.touches && e.touches[0].clientX);
            const clientY = e.clientY || (e.touches && e.touches[0].clientY);

            currentX = Math.max(-100, Math.min(100, clientX - startX));
            currentY = Math.max(-40, Math.min(40, clientY - startY));

            if (hiddenPosX) hiddenPosX.value = currentX;
            if (hiddenPosY) hiddenPosY.value = currentY;

            if (previewIconEl) {
                applyCspStyles(previewIconEl, {
                    transform: 'translate(' + currentX + 'px, ' + currentY + 'px)'
                });
            }
        }

        function endDrag() {
            if (!isDragging) return;
            isDragging = false;
            if (dragHandle) dragHandle.classList.remove('cursor-grabbing', 'ring-2', 'ring-brand-500');
        }

        if (dragHandle) {
            dragHandle.addEventListener('mousedown', startDrag);
            dragHandle.addEventListener('touchstart', startDrag, { passive: false });
        }
        window.addEventListener('mousemove', onDrag);
        window.addEventListener('touchmove', onDrag, { passive: false });
        window.addEventListener('mouseup', endDrag);
        window.addEventListener('touchend', endDrag);
    }

    window.BadgeDesignerHelpers = {
        initBadgeIconPicker: initBadgeIconPicker,
        initBadgeDragAndDrop: initBadgeDragAndDrop
    };
})(window);
