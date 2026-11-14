(function () {
    'use strict';

    function getNavigationData() {
        var main = document.getElementById('main-content');
        if (!main) {
            return {
                home: false,
                categories: false,
                search: false,
                create: false,
                notifications: false,
                profile: false,
                thread: false
            };
        }

        var navJson = main.getAttribute('data-navigation');
        if (navJson) {
            try {
                var parsed = JSON.parse(navJson);
                return {
                    home: Boolean(parsed.home),
                    categories: Boolean(parsed.categories),
                    search: Boolean(parsed.search),
                    create: Boolean(parsed.create),
                    notifications: Boolean(parsed.notifications),
                    profile: Boolean(parsed.profile),
                    thread: Boolean(parsed.thread)
                };
            } catch (e) {
            }
        }

        return {
            home: main.getAttribute('data-nav-home') === 'true',
            categories: main.getAttribute('data-nav-categories') === 'true',
            search: main.getAttribute('data-nav-search') === 'true',
            create: main.getAttribute('data-nav-create') === 'true',
            notifications: main.getAttribute('data-nav-notifications') === 'true',
            profile: main.getAttribute('data-nav-profile') === 'true',
            thread: main.getAttribute('data-nav-thread') === 'true'
        };
    }

    function updateActiveNavigationItem(event) {
        var bar = document.querySelector('[data-mobile-bottom-bar]');
        if (!bar) {
            return;
        }

        if (event && event.type === 'htmx:after:swap' && event.detail && (event.detail?.ctx?.target ?? event.target)) {
            var target = (event.detail?.ctx?.target ?? event.target);
            var main = document.getElementById('main-content');
            if (main && target !== main && main.contains(target) && target !== document.body) {
                return;
            }
        }

        var nav = getNavigationData();

        var fab = bar.querySelector('.mobile-bottom-bar-fab');
        if (fab) {
            var icon = fab.querySelector('i');
            if (nav.thread) {
                var replyLabel = fab.getAttribute('data-label-reply') || '';
                fab.setAttribute('href', '#reply-form');
                fab.setAttribute('data-nav-target', 'reply');
                fab.setAttribute('data-action', 'scroll-to-reply');
                fab.setAttribute('aria-label', replyLabel);
                fab.removeAttribute('aria-current');
                fab.classList.remove('active');
                if (icon) {
                    icon.className = 'fa-solid fa-reply';
                }
            } else {
                var createLabel = fab.getAttribute('data-label-create') || '';
                var createUrl = fab.getAttribute('data-url-create') || fab.getAttribute('href') || '';
                if (createUrl) {
                    fab.setAttribute('href', createUrl);
                }
                fab.setAttribute('data-nav-target', 'create');
                fab.removeAttribute('data-action');
                fab.setAttribute('aria-label', createLabel);
                if (nav.create) {
                    fab.classList.add('active');
                    fab.setAttribute('aria-current', 'page');
                } else {
                    fab.classList.remove('active');
                    fab.removeAttribute('aria-current');
                }
                if (icon) {
                    icon.className = 'fa-solid fa-plus';
                }
            }
        }

        var items = bar.querySelectorAll('.mobile-bottom-bar-item');
        for (var i = 0; i < items.length; i++) {
            var item = items[i];
            var targetType = item.getAttribute('data-nav-target');
            var shouldBeActive = false;

            if (targetType === 'home' && nav.home) {
                shouldBeActive = true;
            } else if (targetType === 'categories' && nav.categories) {
                shouldBeActive = true;
            } else if (targetType === 'search' && nav.search) {
                shouldBeActive = true;
            } else if (targetType === 'notifications' && nav.notifications) {
                shouldBeActive = true;
            } else if (targetType === 'profile' && nav.profile) {
                shouldBeActive = true;
            }

            if (shouldBeActive) {
                item.classList.add('active');
                item.setAttribute('aria-current', 'page');
            } else {
                item.classList.remove('active');
                item.removeAttribute('aria-current');
            }
        }
    }

    function setupScrollToReply(bar) {
        bar.addEventListener('click', function (e) {
            var target = e.target.closest('[data-action="scroll-to-reply"]');
            if (!target) {
                return;
            }
            e.preventDefault();
            var replyForm = document.getElementById('reply-form') || document.querySelector('form[action*="reply"]');
            if (replyForm) {
                replyForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
                var textarea = replyForm.querySelector('textarea');
                if (textarea) {
                    setTimeout(function () {
                        textarea.focus();
                    }, 400);
                }
            }
        });
    }

    function setupVirtualKeyboardListener(bar) {
        if (!window.visualViewport) {
            return;
        }

        var handleViewportChange = function () {
            var isKeyboardActive = window.visualViewport.height < window.innerHeight * 0.75;
            if (isKeyboardActive) {
                bar.classList.add('keyboard-open');
            } else {
                bar.classList.remove('keyboard-open');
            }
        };

        window.visualViewport.addEventListener('resize', handleViewportChange);
        window.visualViewport.addEventListener('scroll', handleViewportChange);
    }

    function initMobileBottomBar() {
        var bar = document.querySelector('[data-mobile-bottom-bar]');
        if (!bar) {
            return;
        }

        updateActiveNavigationItem();
        setupScrollToReply(bar);
        setupVirtualKeyboardListener(bar);

        var lastScrollY = window.pageYOffset || document.documentElement.scrollTop;
        var ticking = false;
        var threshold = 15;

        function updateBarVisibility() {
            var currentScrollY = window.pageYOffset || document.documentElement.scrollTop;
            var diff = currentScrollY - lastScrollY;

            if (currentScrollY <= 60) {
                bar.classList.remove('bar-hidden');
            } else if (diff > threshold) {
                bar.classList.add('bar-hidden');
            } else if (diff < -threshold) {
                bar.classList.remove('bar-hidden');
            }

            lastScrollY = currentScrollY;
            ticking = false;
        }

        window.addEventListener('scroll', function () {
            if (!ticking) {
                window.requestAnimationFrame(updateBarVisibility);
                ticking = true;
            }
        }, { passive: true });

        document.addEventListener('htmx:after:swap', updateActiveNavigationItem);
        document.addEventListener('app:historyRestored', updateActiveNavigationItem);
        window.addEventListener('popstate', updateActiveNavigationItem);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initMobileBottomBar);
    } else {
        initMobileBottomBar();
    }
})();
