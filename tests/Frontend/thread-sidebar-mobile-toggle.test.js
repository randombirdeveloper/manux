import { describe, it, expect, beforeEach } from 'vitest';

describe('Thread Sidebar Mobile Toggle', () => {
    beforeEach(async () => {
        window.__threadSidebarLoaded = false;
        document.body.innerHTML = `
            <div class="thread-sidebar-wrapper">
                <div class="thread-sidebar-mobile-header">
                    <button type="button"
                            data-action="toggle-thread-sidebar"
                            aria-expanded="false"
                            aria-controls="thread-sidebar-content">
                        <span>Konu Bilgileri</span>
                        <i class="fa-solid fa-chevron-down" data-sidebar-toggle-chevron></i>
                    </button>
                </div>
                <div id="thread-sidebar-content" class="thread-sidebar" data-thread-sidebar>
                    <div class="sidebar-card">Sidebar Content</div>
                </div>
            </div>
        `;

        await import('../../themes/default/assets/js/thread-sidebar.js');
        if (window.initThreadSidebar) {
            window.initThreadSidebar();
        }
    });

    it('toggles mobile sidebar open state and rotates chevron on button click', () => {
        const btn = document.querySelector('[data-action="toggle-thread-sidebar"]');
        const content = document.getElementById('thread-sidebar-content');
        const chevron = document.querySelector('[data-sidebar-toggle-chevron]');

        expect(btn.getAttribute('aria-expanded')).toBe('false');
        expect(content.classList.contains('is-mobile-open')).toBe(false);

        btn.click();

        expect(btn.getAttribute('aria-expanded')).toBe('true');
        expect(content.classList.contains('is-mobile-open')).toBe(true);
        expect(chevron.style.transform).toBe('rotate(180deg)');

        btn.click();

        expect(btn.getAttribute('aria-expanded')).toBe('false');
        expect(content.classList.contains('is-mobile-open')).toBe(false);
        expect(chevron.style.transform).toBe('rotate(0deg)');
    });
});
