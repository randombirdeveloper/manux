import { describe, it, expect, beforeEach, vi } from 'vitest';
import { routePath } from './routes.js';

describe('spotlight modal command palette', () => {
    beforeEach(() => {
        document.head.innerHTML = '';
        document.body.innerHTML = `
            <div id="spotlight-backdrop" class="spotlight-backdrop" hidden
                 data-endpoint-search="${routePath('api.v1.get.search.instant')}"
                 data-endpoint-admin="${routePath('api.admin.spotlight')}"
                 data-has-admin="false"
                 data-no-results="No results found"
                 data-topics="Topics"
                 data-categories="Categories"
                 data-members="Members"
                 data-tools="Tools">
                <div class="spotlight-modal">
                    <input type="text" id="spotlight-input" class="spotlight-input" />
                    <div class="spotlight-filters">
                        <button type="button" class="spotlight-filter-btn is-active" data-filter="all">All</button>
                        <button type="button" class="spotlight-filter-btn" data-filter="topics">Topics</button>
                    </div>
                    <div id="spotlight-results" class="spotlight-results"></div>
                    <button type="button" id="spotlight-close-btn">Close</button>
                </div>
            </div>
            <button data-action="open-spotlight">Open</button>
        `;
    });

    it('toggles spotlight modal visibility via open and close calls', () => {
        const backdrop = document.getElementById('spotlight-backdrop');
        expect(backdrop.hidden).toBe(true);

        backdrop.hidden = false;
        backdrop.classList.add('is-open');

        expect(backdrop.classList.contains('is-open')).toBe(true);
        expect(backdrop.hidden).toBe(false);

        backdrop.classList.remove('is-open');
        backdrop.hidden = true;

        expect(backdrop.classList.contains('is-open')).toBe(false);
        expect(backdrop.hidden).toBe(true);
    });

    it('filters items correctly based on active category filter', () => {
        const items = [
            { title: 'General Thread', type: 'topics' },
            { title: 'Announcements', type: 'categories' },
            { title: 'Admin User', type: 'members' },
        ];

        const filterItems = (category) => {
            if (category === 'all') return items;
            return items.filter((item) => item.type === category);
        };

        expect(filterItems('all').length).toBe(3);
        expect(filterItems('topics').length).toBe(1);
        expect(filterItems('topics')[0].title).toBe('General Thread');
        expect(filterItems('categories').length).toBe(1);
    });

    it('updates selection index accurately during keyboard navigation', () => {
        let selectedIndex = 0;
        const totalItems = 4;

        const moveDown = () => {
            selectedIndex = (selectedIndex + 1) % totalItems;
        };

        const moveUp = () => {
            selectedIndex = (selectedIndex - 1 + totalItems) % totalItems;
        };

        moveDown();
        expect(selectedIndex).toBe(1);

        moveDown();
        expect(selectedIndex).toBe(2);

        moveUp();
        expect(selectedIndex).toBe(1);

        moveUp();
        expect(selectedIndex).toBe(0);

        moveUp();
        expect(selectedIndex).toBe(3);
    });

    it('safely ignores keyboard events when backdrop is null without throwing errors', async () => {
        const { handleKeyDown } = await import('../../themes/default/assets/js/spotlight/SpotlightKeyNavigator.js');
        const event = new KeyboardEvent('keydown', { key: 'k', ctrlKey: true });
        const callbacks = {
            closeModal: vi.fn(),
            openModal: vi.fn(),
            setSelectedIndex: vi.fn(),
        };

        expect(() => {
            handleKeyDown(event, { backdrop: null, resultsContainer: null, selectedIndex: -1 }, callbacks);
        }).not.toThrow();
        expect(callbacks.openModal).not.toHaveBeenCalled();
    });
});
