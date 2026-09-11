document.addEventListener('DOMContentLoaded', function() {
    var btn = document.getElementById('mobile-menu-toggle');
    var menu = document.getElementById('mobile-nav-menu');

    if (btn && menu) {
        var focusableSelectors = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

        function openMenu() {
            menu.classList.remove('hidden');
            btn.setAttribute('aria-expanded', 'true');
            document.body.classList.add('menu-open');
            var focusable = menu.querySelectorAll(focusableSelectors);
            if (focusable.length > 0) {
                focusable[0].focus();
            }
        }

        function closeMenu() {
            if (!menu.classList.contains('hidden')) {
                menu.classList.add('hidden');
                btn.setAttribute('aria-expanded', 'false');
                document.body.classList.remove('menu-open');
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
            if (window.innerWidth >= 1200 && !menu.classList.contains('hidden')) {
                menu.classList.add('hidden');
                btn.setAttribute('aria-expanded', 'false');
                document.body.classList.remove('menu-open');
            }
        });
    }

    var searchToggle = document.getElementById('mobile-search-toggle');
    var searchBar = document.getElementById('mobile-search-bar');
    var searchClose = document.getElementById('mobile-search-close');
    var searchInput = document.getElementById('mobile-search-input');

    if (searchToggle && searchBar) {
        function openSearchBar() {
            searchBar.classList.remove('hidden');
            searchToggle.setAttribute('aria-expanded', 'true');
            if (searchInput) {
                searchInput.focus();
            }
        }

        function closeSearchBar() {
            if (!searchBar.classList.contains('hidden')) {
                searchBar.classList.add('hidden');
                searchToggle.setAttribute('aria-expanded', 'false');
                searchToggle.focus();
            }
        }

        searchToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            if (searchBar.classList.contains('hidden')) {
                openSearchBar();
            } else {
                closeSearchBar();
            }
        });

        if (searchClose) {
            searchClose.addEventListener('click', function(e) {
                e.stopPropagation();
                closeSearchBar();
            });
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && !searchBar.classList.contains('hidden')) {
                closeSearchBar();
            }
        });

        window.addEventListener('resize', function() {
            if (window.innerWidth >= 1200 && !searchBar.classList.contains('hidden')) {
                searchBar.classList.add('hidden');
                searchToggle.setAttribute('aria-expanded', 'false');
            }
        });
    }

    var dropdownToggles = document.querySelectorAll('.dropdown-toggle, [data-dropdown-toggle]');
    dropdownToggles.forEach(function(toggle) {
        toggle.addEventListener('click', function(e) {
            e.stopPropagation();
            var parent = toggle.closest('.dropdown');
            if (!parent) return;
            var isExpanded = parent.classList.contains('is-active');
            closeAllDropdowns();
            if (!isExpanded) {
                parent.classList.add('is-active');
                var menuEl = parent.querySelector('.dropdown-menu');
                if (menuEl) menuEl.classList.add('show');
                toggle.setAttribute('aria-expanded', 'true');
            }
        });
    });

    function closeAllDropdowns() {
        document.querySelectorAll('.dropdown.is-active').forEach(function(dd) {
            dd.classList.remove('is-active');
            var m = dd.querySelector('.dropdown-menu');
            if (m) m.classList.remove('show');
            var t = dd.querySelector('.dropdown-toggle');
            if (t) t.setAttribute('aria-expanded', 'false');
        });
    }

    document.addEventListener('click', function(e) {
        if (!e.target.closest('.dropdown')) {
            closeAllDropdowns();
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeAllDropdowns();
        }
        if ((e.key === '/' && !isEditingText(e.target)) || ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k')) {
            var searchInput = document.getElementById('global-search-input');
            if (searchInput) {
                e.preventDefault();
                searchInput.focus();
                searchInput.select();
            }
        }
    });

    function isEditingText(target) {
        if (!target) return false;
        var tag = target.tagName ? target.tagName.toLowerCase() : '';
        return tag === 'input' || tag === 'textarea' || tag === 'select' || target.isContentEditable;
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

    document.querySelectorAll('.sidebar-widget[data-widget-id]').forEach(function(widget) {
        var widgetId = widget.getAttribute('data-widget-id');
        if (widgetId) {
            try {
                if (localStorage.getItem('sidebar_widget_' + widgetId) === 'collapsed') {
                    widget.classList.add('is-collapsed');
                }
            } catch (e) {}
        }
    });

    document.addEventListener('click', function(e) {
        var trigger = e.target.closest('.sidebar-widget__header, [data-widget-toggle]');
        if (trigger) {
            var widget = trigger.closest('.sidebar-widget');
            if (widget) {
                var isCollapsed = widget.classList.toggle('is-collapsed');
                var widgetId = widget.getAttribute('data-widget-id');
                if (widgetId) {
                    try {
                        localStorage.setItem('sidebar_widget_' + widgetId, isCollapsed ? 'collapsed' : 'open');
                    } catch (err) {}
                }
            }
        }
    });
});
