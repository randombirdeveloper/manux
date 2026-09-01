document.addEventListener('DOMContentLoaded', function() {
    var palette = document.querySelector('[data-command-palette]');
    if (!palette) return;

    var input = palette.querySelector('input[data-palette-search]');
    var list = palette.querySelector('[data-palette-list]');
    var activeIndex = -1;

    document.addEventListener('keydown', function(e) {
        if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
            e.preventDefault();
            palette.classList.toggle('hidden');
            if (!palette.classList.contains('hidden') && input) {
                input.value = '';
                filterItems('');
                input.focus();
            }
        }
        if (e.key === 'Escape' && !palette.classList.contains('hidden')) {
            palette.classList.add('hidden');
        }

        if (!palette.classList.contains('hidden') && list) {
            var visibleItems = Array.from(list.querySelectorAll('[data-palette-item]')).filter(function(item) {
                return item.style.display !== 'none';
            });

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (visibleItems.length === 0) return;
                activeIndex = (activeIndex + 1) % visibleItems.length;
                highlightActive(visibleItems, activeIndex);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (visibleItems.length === 0) return;
                activeIndex = (activeIndex - 1 + visibleItems.length) % visibleItems.length;
                highlightActive(visibleItems, activeIndex);
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (activeIndex >= 0 && visibleItems[activeIndex]) {
                    var url = visibleItems[activeIndex].dataset.actionUrl || visibleItems[activeIndex].getAttribute('href');
                    if (url) {
                        window.location.href = url;
                    }
                }
            }
        }
    });

    if (input && list) {
        input.addEventListener('input', function() {
            filterItems(input.value.toLowerCase().trim());
        });
    }

    function filterItems(query) {
        var items = list.querySelectorAll('[data-palette-item]');
        activeIndex = -1;
        items.forEach(function(item) {
            var title = (item.dataset.title || '').toLowerCase();
            var category = (item.dataset.category || '').toLowerCase();
            item.classList.remove('bg-indigo-600', 'text-white');
            if (title.indexOf(query) !== -1 || category.indexOf(query) !== -1) {
                item.style.display = 'flex';
            } else {
                item.style.display = 'none';
            }
        });
    }

    function highlightActive(items, index) {
        items.forEach(function(item, idx) {
            if (idx === index) {
                item.classList.add('bg-indigo-600', 'text-white');
                item.scrollIntoView({ block: 'nearest' });
            } else {
                item.classList.remove('bg-indigo-600', 'text-white');
            }
        });
    }
});
