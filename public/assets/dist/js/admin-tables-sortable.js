document.addEventListener('DOMContentLoaded', () => {
    const applyCspStyles = (element, rules) => window.CspStyleRegistry?.apply(element, rules);
    const clearCspStyles = (element) => window.CspStyleRegistry?.clear(element);
    const colorRules = (backgroundColor, textColor) => ({
        'background-color': backgroundColor,
        ...(textColor ? { color: textColor } : {})
    });
    const uiText = document.querySelector('[data-swal-config]')?.dataset || {};

    const initSocialDropdown = () => {
        const dropdownBtn = document.getElementById('platform-dropdown-btn');
        const dropdownMenu = document.getElementById('platform-dropdown-menu');
        const dropdownArrow = document.getElementById('dropdown-arrow');
        const selectedInput = document.getElementById('selected-platform');
        const selectedDisplay = document.getElementById('platform-selected-display');
        const searchInput = document.getElementById('platform-search-input');
        const items = document.querySelectorAll('.platform-option-item');
        const urlInput = document.getElementById('social-url-input');

        const previewIconWrapper = document.getElementById('preview-icon-wrapper');
        const previewIcon = document.getElementById('preview-icon');
        const previewLabel = document.getElementById('preview-label');
        const previewUrl = document.getElementById('preview-url');

        if (!dropdownBtn || !dropdownMenu) return;

        const toggleDropdown = (show) => {
            const isHidden = dropdownMenu.classList.contains('hidden');
            const shouldShow = show !== undefined ? show : isHidden;
            if (shouldShow) {
                dropdownMenu.classList.remove('hidden');
                if (dropdownArrow) dropdownArrow.classList.add('rotate-180');
                if (searchInput) searchInput.focus();
            } else {
                dropdownMenu.classList.add('hidden');
                if (dropdownArrow) dropdownArrow.classList.remove('rotate-180');
            }
        };

        dropdownBtn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            toggleDropdown();
        });

        document.addEventListener('click', (e) => {
            if (!dropdownMenu.contains(e.target) && !dropdownBtn.contains(e.target)) {
                toggleDropdown(false);
            }
        });

        items.forEach((item) => {
            const color = item.getAttribute('data-color') || '#24292e';
            const textColor = item.getAttribute('data-text-color') || ((color === '#FFFC00' || color === '#53FC18') ? '#000000' : '#ffffff');
            const iconBadge = item.querySelector('.platform-icon-badge');
            if (iconBadge) {
                applyCspStyles(iconBadge, colorRules(color, textColor));
            }

            item.addEventListener('click', () => {
                const val = item.getAttribute('data-value') || '';
                const label = item.getAttribute('data-label') || '';
                const icon = item.getAttribute('data-icon') || '';
                const itemColor = item.getAttribute('data-color') || '#24292e';
                const itemTextColor = item.getAttribute('data-text-color') || ((itemColor === '#FFFC00' || itemColor === '#53FC18') ? '#000000' : '#ffffff');

                if (selectedInput) selectedInput.value = val;
                if (selectedDisplay) {
                    const badge = document.createElement('span');
                    badge.className = 'w-8 h-8 rounded-lg flex items-center justify-center text-sm shadow-sm flex-shrink-0';
                    applyCspStyles(badge, colorRules(itemColor, itemTextColor));
                    const badgeIcon = document.createElement('i');
                    badgeIcon.className = icon.split(/\s+/).filter(token => /^fa-[a-z0-9-]+$/.test(token)).join(' ');
                    badge.appendChild(badgeIcon);
                    const labelElement = document.createElement('span');
                    labelElement.className = 'font-bold text-sm text-white';
                    labelElement.textContent = label;
                    selectedDisplay.replaceChildren(badge, labelElement);
                }

                if (previewIconWrapper) {
                    applyCspStyles(previewIconWrapper, colorRules(itemColor, itemTextColor));
                }
                if (previewIcon) previewIcon.className = icon;
                if (previewLabel) previewLabel.textContent = label;

                toggleDropdown(false);
            });
        });

        if (searchInput) {
            searchInput.addEventListener('input', () => {
                const query = searchInput.value.toLowerCase().trim();
                items.forEach((item) => {
                    const label = (item.getAttribute('data-label') || '').toLowerCase();
                    const val = (item.getAttribute('data-value') || '').toLowerCase();
                    if (label.includes(query) || val.includes(query)) {
                        item.classList.remove('hidden');
                    } else {
                        item.classList.add('hidden');
                    }
                });
            });
        }

        if (urlInput && previewUrl) {
            urlInput.addEventListener('input', () => {
                previewUrl.textContent = urlInput.value.trim() || 'https://...';
            });
        }
    };

    initSocialDropdown();

    function initSortableContainers() {
        document.querySelectorAll('[data-sortable-container]').forEach(container => {
            const reorderUrl = container.dataset.reorderUrl;
            let dragState = null;
            let rAF = null;

            function getBody(isCardsMode) {
                if (isCardsMode) {
                    return container.querySelector('[data-table-body="cards"], [data-table-view="cards"]') || container;
                }
                return container.querySelector('tbody') || container;
            }

            function getItems(bodyEl, isCardsMode) {
                if (isCardsMode) {
                    return Array.from(bodyEl.querySelectorAll(':scope > [data-table-card], :scope > div[data-id]'));
                }
                return Array.from(bodyEl.querySelectorAll(':scope > tr[data-table-row], :scope > tr[data-id]'));
            }

            function getItemId(el) {
                return el.dataset.tableRow || el.dataset.tableCard || el.dataset.id || '';
            }

            function onPointerDown(e) {
                const handle = e.target.closest('[data-drag-handle], .fa-grip-vertical, .cursor-grab');
                if (!handle) return;

                const isCardsMode = container.getAttribute('data-table-view-mode') === 'cards' || !!handle.closest('[data-table-card]');
                const bodyEl = getBody(isCardsMode);
                const item = handle.closest(isCardsMode ? '[data-table-card], div[data-id]' : 'tr[data-table-row], tr[data-id]');
                if (!item || !bodyEl.contains(item)) return;

                e.preventDefault();

                const startY = e.clientY || (e.touches && e.touches[0].clientY) || 0;
                const startX = e.clientX || (e.touches && e.touches[0].clientX) || 0;
                const rect = item.getBoundingClientRect();

                const placeholder = document.createElement(isCardsMode ? 'div' : 'tr');
                placeholder.className = 'sortable-placeholder ' + (isCardsMode ? 'rounded-2xl border-2 border-dashed border-brand-500/50 bg-brand-500/5' : 'border-2 border-dashed border-brand-500/50 bg-brand-500/5');
                applyCspStyles(placeholder, { height: `${rect.height}px` });

                if (!isCardsMode) {
                    const colCount = item.children.length;
                    const td = document.createElement('td');
                    td.colSpan = colCount;
                    placeholder.appendChild(td);
                }

                item.parentNode.insertBefore(placeholder, item.nextSibling);
                item.classList.add('is-dragging');

                dragState = {
                    item,
                    bodyEl,
                    isCardsMode,
                    placeholder,
                    startY,
                    startX,
                    rect,
                    currentX: startX,
                    currentY: startY
                };

                document.addEventListener('mousemove', onPointerMove);
                document.addEventListener('touchmove', onPointerMove, { passive: false });
                document.addEventListener('mouseup', onPointerUp);
                document.addEventListener('touchend', onPointerUp);
            }

            function onPointerMove(e) {
                if (!dragState) return;
                const currentY = e.clientY || (e.touches && e.touches[0].clientY) || 0;
                const currentX = e.clientX || (e.touches && e.touches[0].clientX) || 0;
                dragState.currentY = currentY;
                dragState.currentX = currentX;

                if (!rAF) {
                    rAF = requestAnimationFrame(updateDragPosition);
                }
            }

            function updateDragPosition() {
                rAF = null;
                if (!dragState) return;

                const { item, bodyEl, isCardsMode, placeholder, startY, startX } = dragState;
                const deltaY = dragState.currentY - startY;
                const deltaX = dragState.currentX - startX;

                applyCspStyles(item, {
                    transform: `translate3d(${deltaX}px,${deltaY}px,0)`,
                    'z-index': '999'
                });

                const elUnderCursor = document.elementFromPoint(dragState.currentX, dragState.currentY);
                const selector = isCardsMode ? 'div[data-table-card]' : 'tr[data-table-row]';
                const targetCard = elUnderCursor ? elUnderCursor.closest(selector) : null;

                if (targetCard && targetCard.parentElement === bodyEl && targetCard !== item && targetCard !== placeholder) {
                    const tRect = targetCard.getBoundingClientRect();
                    const midY = tRect.top + tRect.height / 2;
                    const isAfter = dragState.currentY > midY;
                    const insertBefore = isAfter ? targetCard.nextSibling : targetCard;
                    bodyEl.insertBefore(placeholder, insertBefore);
                }
            }

            function onPointerUp() {
                if (!dragState) return;
                if (rAF) cancelAnimationFrame(rAF);

                document.removeEventListener('mousemove', onPointerMove);
                document.removeEventListener('touchmove', onPointerMove);
                document.removeEventListener('mouseup', onPointerUp);
                document.removeEventListener('touchend', onPointerUp);

                const { item, bodyEl, placeholder, isCardsMode } = dragState;
                item.classList.remove('is-dragging');
                clearCspStyles(item);
                bodyEl.insertBefore(item, placeholder);
                placeholder.remove();
                dragState = null;

                persistOrder(bodyEl, isCardsMode);
            }

            function persistOrder(bodyEl, isCardsMode) {
                const orderIds = getItems(bodyEl, isCardsMode).map(getItemId).filter(Boolean);
                if (!reorderUrl || orderIds.length === 0) return;

                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                fetch(reorderUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ order: orderIds })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        window.AppNotify.success(data.message || uiText.reorderSaved || '');
                    } else {
                        window.AppNotify.error(data.error || uiText.reorderFailed || '');
                    }
                })
                .catch(() => {
                    window.AppNotify.error(uiText.reorderNetworkError || '', uiText.connectionError || '');
                });
            }

            container.addEventListener('mousedown', onPointerDown);
            container.addEventListener('touchstart', onPointerDown, { passive: false });
            container.addEventListener('keydown', (e) => {
                if (e.key !== 'ArrowUp' && e.key !== 'ArrowDown') return;
                const handle = e.target.closest('[data-drag-handle], .fa-grip-vertical, .cursor-grab');
                if (!handle) return;
                const isCardsMode = container.getAttribute('data-table-view-mode') === 'cards' || !!handle.closest('[data-table-card]');
                const bodyEl = getBody(isCardsMode);
                const item = handle.closest(isCardsMode ? '[data-table-card], div[data-id]' : 'tr[data-table-row], tr[data-id]');
                if (!item || !bodyEl.contains(item)) return;

                if (e.key === 'ArrowUp' && item.previousElementSibling) {
                    e.preventDefault();
                    bodyEl.insertBefore(item, item.previousElementSibling);
                    handle.focus();
                    persistOrder(bodyEl, isCardsMode);
                } else if (e.key === 'ArrowDown' && item.nextElementSibling) {
                    e.preventDefault();
                    bodyEl.insertBefore(item.nextElementSibling, item);
                    handle.focus();
                    persistOrder(bodyEl, isCardsMode);
                }
            });
        });
    }

    initSortableContainers();

    document.addEventListener('change', function(e) {
        let select = e.target.closest('[data-inline-parent-select]');
        let parentId = null;
        let catId = null;

        if (select) {
            catId = select.dataset.catId;
            parentId = select.value;
        } else {
            const customContainer = e.target.closest('[data-custom-select]');
            if (customContainer) {
                const nativeSel = customContainer.parentElement?.querySelector('select[data-inline-parent-select]') || customContainer.nextElementSibling;
                if (nativeSel && nativeSel.matches('[data-inline-parent-select]')) {
                    select = nativeSel;
                    catId = select.dataset.catId;
                    const valArray = JSON.parse(customContainer.dataset.selectValue || '[]');
                    parentId = valArray[0] || '0';
                }
            }
        }

        if (!select || !catId || parentId === null) return;

        const tableContainer = select.closest('[data-sortable-container]');
        const reorderUrl = (tableContainer && tableContainer.dataset.reorderUrl) || '/admin/categories/reorder-ajax';
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        if (select.dataset.updating === 'true') return;
        select.dataset.updating = 'true';

        fetch(reorderUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({
                category_id: catId,
                parent_id: parentId
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                if (typeof window.showToast === 'function') {
                    window.showToast(data.message || uiText.reorderSaved || '', 'success');
                }
                setTimeout(() => window.location.reload(), 300);
            } else {
                window.AppNotify.error(data.error || uiText.categoryParentFailed || '');
                delete select.dataset.updating;
            }
        })
        .catch(() => {
            window.AppNotify.error(uiText.reorderNetworkError || '', uiText.connectionError || '');
            delete select.dataset.updating;
        });
    });
});
