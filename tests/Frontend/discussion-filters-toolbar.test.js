import { describe, it, expect, beforeEach, vi } from 'vitest';
import { initAppUiEvents } from '../../themes/default/assets/js/core/app-ui-events.js';

describe('discussion filters toolbar interactions', () => {
    beforeEach(() => {
        document.body.innerHTML = `
            <div class="threads-toolbar-wrapper">
                <div class="threads-toolbar">
                    <button type="button" class="btn btn--outline btn--sm threads-toolbar__filter-toggle" data-threads-filter-toggle aria-expanded="false" aria-controls="threads-advanced-filters">
                        <span>Filtreler</span>
                    </button>
                    <form action="/threads" method="GET" class="threads-toolbar__filters" data-threads-filters>
                        <input type="hidden" name="page" value="2" />
                        <select name="sort">
                            <option value="activity" selected>Son Aktivite</option>
                            <option value="newest">En Yeni</option>
                        </select>
                    </form>
                </div>
                <div id="threads-advanced-filters" class="threads-advanced-panel" hidden>
                    <input type="checkbox" name="unanswered" value="1" />
                    <input type="checkbox" name="mine" value="1" />
                    <input type="date" name="date_from" value="" />
                    <button type="button" data-threads-apply-filters>Uygula</button>
                </div>
            </div>
        `;
        initAppUiEvents();
    });

    it('toggles advanced panel open and closed', () => {
        const toggleBtn = document.querySelector('[data-threads-filter-toggle]');
        const panel = document.getElementById('threads-advanced-filters');

        expect(panel.hidden).toBe(true);
        expect(toggleBtn.getAttribute('aria-expanded')).toBe('false');

        toggleBtn.click();
        expect(panel.hidden).toBe(false);
        expect(panel.classList.contains('threads-advanced-panel--open')).toBe(true);
        expect(toggleBtn.getAttribute('aria-expanded')).toBe('true');

        toggleBtn.click();
        expect(panel.hidden).toBe(true);
        expect(panel.classList.contains('threads-advanced-panel--open')).toBe(false);
        expect(toggleBtn.getAttribute('aria-expanded')).toBe('false');
    });

    it('resets page to 1 on select change and submits form', () => {
        const form = document.querySelector('[data-threads-filters]');
        const select = form.querySelector('select[name="sort"]');
        const pageInput = form.querySelector('input[name="page"]');

        let submitted = false;
        form.requestSubmit = vi.fn(() => { submitted = true; });

        select.value = 'newest';
        select.dispatchEvent(new Event('change', { bubbles: true }));

        expect(pageInput.value).toBe('1');
        expect(submitted).toBe(true);
    });

    it('synchronizes advanced filters to form on apply click and resets page', () => {
        const form = document.querySelector('[data-threads-filters]');
        const pageInput = form.querySelector('input[name="page"]');
        const panel = document.getElementById('threads-advanced-filters');
        const applyBtn = panel.querySelector('[data-threads-apply-filters]');
        const unansweredCheckbox = panel.querySelector('input[name="unanswered"]');
        const dateFromInput = panel.querySelector('input[name="date_from"]');

        let submitted = false;
        form.requestSubmit = vi.fn(() => { submitted = true; });

        unansweredCheckbox.checked = true;
        dateFromInput.value = '2026-05-01';

        applyBtn.click();

        expect(pageInput.value).toBe('1');
        expect(form.querySelector('input[name="unanswered"]')).not.toBeNull();
        expect(form.querySelector('input[name="unanswered"]').value).toBe('1');
        expect(form.querySelector('input[name="date_from"]')).not.toBeNull();
        expect(form.querySelector('input[name="date_from"]').value).toBe('2026-05-01');
        expect(submitted).toBe(true);
    });
});
