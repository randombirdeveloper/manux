document.addEventListener('DOMContentLoaded', function() {
    var btn = document.getElementById('mobile-menu-toggle');
    var menu = document.getElementById('mobile-nav-menu');

    if (btn && menu) {
        var focusableSelectors = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

        function openMenu() {
            menu.classList.remove('hidden');
            btn.setAttribute('aria-expanded', 'true');
            document.body.style.overflow = 'hidden';
            var focusable = menu.querySelectorAll(focusableSelectors);
            if (focusable.length > 0) {
                focusable[0].focus();
            }
        }

        function closeMenu() {
            if (!menu.classList.contains('hidden')) {
                menu.classList.add('hidden');
                btn.setAttribute('aria-expanded', 'false');
                document.body.style.overflow = '';
                btn.focus();
            }
        }

        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            if (menu.classList.contains('hidden')) {
                openMenu();
            } else {
                closeMenu();
            }
        });

        document.addEventListener('click', function(e) {
            if (!menu.classList.contains('hidden') && !menu.contains(e.target) && !btn.contains(e.target)) {
                closeMenu();
            }
        });

        document.addEventListener('keydown', function(e) {
            if (menu.classList.contains('hidden')) {
                return;
            }
            if (e.key === 'Escape') {
                closeMenu();
                return;
            }
            if (e.key === 'Tab') {
                var focusable = Array.prototype.slice.call(menu.querySelectorAll(focusableSelectors));
                if (focusable.length === 0) {
                    e.preventDefault();
                    return;
                }
                var first = focusable[0];
                var last = focusable[focusable.length - 1];
                if (e.shiftKey) {
                    if (document.activeElement === first || !menu.contains(document.activeElement)) {
                        e.preventDefault();
                        last.focus();
                    }
                } else {
                    if (document.activeElement === last || !menu.contains(document.activeElement)) {
                        e.preventDefault();
                        first.focus();
                    }
                }
            }
        });

        window.addEventListener('resize', function() {
            if (window.innerWidth >= 768 && !menu.classList.contains('hidden')) {
                menu.classList.add('hidden');
                btn.setAttribute('aria-expanded', 'false');
                document.body.style.overflow = '';
            }
        });
    }

    var searchInputs = document.querySelectorAll('#global-search-input, [data-debounce-search], input[name="q"]');
    searchInputs.forEach(function(input) {
        var timer = null;
        input.addEventListener('input', function(e) {
            clearTimeout(timer);
            var query = e.target.value;
            timer = setTimeout(function() {
                input.dispatchEvent(new CustomEvent('debounced-search', { detail: { query: query } }));
            }, 300);
        });
    });

    document.addEventListener('click', function(e) {
        if (window.innerWidth >= 768) return;
        var widgetHeader = e.target.closest('.sidebar-widget__header');
        if (widgetHeader) {
            var widget = widgetHeader.closest('.sidebar-widget');
            if (widget) {
                widget.classList.toggle('is-collapsed');
            }
        }
    });
});
