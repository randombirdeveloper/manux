document.addEventListener('DOMContentLoaded', function() {
    var palette = document.querySelector('[data-command-palette]');
    if (!palette) return;

    var input = palette.querySelector('input[data-palette-search]');
    var list = palette.querySelector('[data-palette-list]');

    document.addEventListener('keydown', function(e) {
        if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
            e.preventDefault();
            palette.classList.toggle('hidden');
            if (!palette.classList.contains('hidden') && input) {
                input.focus();
            }
        }
        if (e.key === 'Escape' && !palette.classList.contains('hidden')) {
            palette.classList.add('hidden');
        }
    });

    if (input && list) {
        input.addEventListener('input', function() {
            var q = input.value.toLowerCase().trim();
            var items = list.querySelectorAll('[data-palette-item]');
            items.forEach(function(item) {
                var title = (item.dataset.title || '').toLowerCase();
                if (title.indexOf(q) !== -1) {
                    item.style.display = '';
                } else {
                    item.style.display = 'none';
                }
            });
        });
    }
});
