import { describe, it, expect, beforeEach, vi } from 'vitest';
import { initTopicActions } from '../../themes/default/assets/js/topic-actions.js';
import { routePath } from './routes.js';

describe('topic-actions optimistic ui', () => {
    beforeEach(() => {
        document.head.innerHTML = '<meta name="csrf-token" content="test-token" />';
        document.body.innerHTML = `
            <div data-swal-config data-swal-report-fail="Failed" data-swal-confirm-yes="Yes" data-swal-cancel="Cancel"></div>
            <div data-bookmark-card id="card-1">
                <span data-bookmark-count>1</span>
                <button type="button" data-remove-bookmark data-thread-id="42" data-success-text="Removed">Remove</button>
            </div>
            <button type="button" data-toggle-bookmark data-thread-id="99" id="toggle-btn">
                <i class="fa-regular fa-bookmark"></i>
            </button>
        `;
        delete window.location;
        window.location = { reload: vi.fn(), href: 'http://localhost' };
        initTopicActions();
    });

    it('removes bookmark optimistically and updates badge count on success', async () => {
        const fetchMock = vi.fn().mockResolvedValue({
            ok: true,
            json: async () => ({ status: 'success' })
        });
        vi.stubGlobal('fetch', fetchMock);

        const btn = document.querySelector('[data-remove-bookmark]');
        btn.click();

        await new Promise((r) => setTimeout(r, 10));

        expect(fetchMock).toHaveBeenCalledWith(routePath('api.v1.post.threads.thread_id.bookmark', { threadId: 42 }), expect.objectContaining({
            method: 'POST'
        }));
        expect(document.getElementById('card-1')).toBeNull();
    });

    it('rolls back card and count when bookmark removal fails', async () => {
        const fetchMock = vi.fn().mockRejectedValue(new Error('Network failure'));
        vi.stubGlobal('fetch', fetchMock);

        const card = document.getElementById('card-1');
        const badge = document.querySelector('[data-bookmark-count]');
        const btn = document.querySelector('[data-remove-bookmark]');

        btn.click();

        await new Promise((r) => setTimeout(r, 10));

        expect(card.style.opacity).toBe('1');
        expect(badge.textContent).toBe('1');
    });

    it('toggles bookmark icon optimistically and reverts on server error', async () => {
        const fetchMock = vi.fn().mockResolvedValue({
            ok: false,
            status: 500
        });
        vi.stubGlobal('fetch', fetchMock);

        const toggleBtn = document.getElementById('toggle-btn');
        const icon = toggleBtn.querySelector('i');

        toggleBtn.click();
        expect(icon.classList.contains('fa-solid')).toBe(true);

        await new Promise((r) => setTimeout(r, 10));

        expect(icon.classList.contains('fa-regular')).toBe(true);
        expect(icon.classList.contains('fa-solid')).toBe(false);
    });
});
