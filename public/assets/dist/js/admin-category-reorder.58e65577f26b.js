document.addEventListener('DOMContentLoaded', () => {
    const reorderContainer = document.getElementById('category-reorder-list') || document.querySelector('[data-category-reorder]');
    if (!reorderContainer) return;

    let draggedItem = null;

    reorderContainer.querySelectorAll('[data-reorder-item]').forEach(item => {
        item.setAttribute('draggable', 'true');

        item.addEventListener('dragstart', (e) => {
            draggedItem = item;
            item.classList.add('opacity-50', 'dragging');
            e.dataTransfer.effectAllowed = 'move';
        });

        item.addEventListener('dragend', () => {
            if (draggedItem) {
                draggedItem.classList.remove('opacity-50', 'dragging');
            }
            draggedItem = null;
        });

        item.addEventListener('dragover', (e) => {
            e.preventDefault();
            e.dataTransfer.dropEffect = 'move';
        });

        item.addEventListener('drop', (e) => {
            e.preventDefault();
            if (!draggedItem || draggedItem === item) return;

            const rect = item.getBoundingClientRect();
            const midpoint = rect.top + rect.height / 2;
            if (e.clientY < midpoint) {
                item.parentNode.insertBefore(draggedItem, item);
            } else {
                item.parentNode.insertBefore(draggedItem, item.nextSibling);
            }

            const event = new CustomEvent('category-reordered', { bubbles: true });
            reorderContainer.dispatchEvent(event);
        });

        item.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowUp' && item.previousElementSibling) {
                e.preventDefault();
                item.parentNode.insertBefore(item, item.previousElementSibling);
                item.focus();
            } else if (e.key === 'ArrowDown' && item.nextElementSibling) {
                e.preventDefault();
                item.parentNode.insertBefore(item.nextElementSibling, item);
                item.focus();
            }
        });
    });
});
