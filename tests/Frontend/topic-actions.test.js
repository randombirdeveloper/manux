import { describe, it, expect, beforeEach, vi } from 'vitest';
import { initTopicActions } from '../../themes/default/assets/js/topic-actions.js';
import { routePath, setupAppConfig } from './routes.js';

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
        setupAppConfig(window);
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

    it('toggles follow button label to unfollow label on subscribe success', async () => {
        const fetchMock = vi.fn().mockResolvedValue({
            ok: true,
            json: async () => ({ subscribed: true, message: 'Subscribed' })
        });
        vi.stubGlobal('fetch', fetchMock);

        const followBtn = document.createElement('button');
        followBtn.type = 'button';
        followBtn.dataset.action = 'follow-thread';
        followBtn.dataset.threadId = '55';
        followBtn.dataset.subscribed = 'false';
        followBtn.dataset.followLabel = 'Takip Et';
        followBtn.dataset.unfollowLabel = 'Takibi Bırak';
        followBtn.innerHTML = '<i class="fa-regular fa-bookmark"></i><span>Takip Et</span>';
        document.body.appendChild(followBtn);

        followBtn.click();
        await new Promise((r) => setTimeout(r, 10));

        expect(followBtn.dataset.subscribed).toBe('true');
        expect(followBtn.querySelector('span').textContent).toBe('Takibi Bırak');
        expect(followBtn.querySelector('i').classList.contains('fa-solid')).toBe(true);
    });

    it('toggles follow button label to follow label on unsubscribe success', async () => {
        const fetchMock = vi.fn().mockResolvedValue({
            ok: true,
            json: async () => ({ subscribed: false, message: 'Unsubscribed' })
        });
        vi.stubGlobal('fetch', fetchMock);

        const followBtn = document.createElement('button');
        followBtn.type = 'button';
        followBtn.dataset.action = 'follow-thread';
        followBtn.dataset.threadId = '55';
        followBtn.dataset.subscribed = 'true';
        followBtn.dataset.followLabel = 'Takip Et';
        followBtn.dataset.unfollowLabel = 'Takibi Bırak';
        followBtn.innerHTML = '<i class="fa-solid fa-bookmark text-primary"></i><span>Takibi Bırak</span>';
        document.body.appendChild(followBtn);

        followBtn.click();
        await new Promise((r) => setTimeout(r, 10));

        expect(followBtn.dataset.subscribed).toBe('false');
        expect(followBtn.querySelector('span').textContent).toBe('Takip Et');
        expect(followBtn.querySelector('i').classList.contains('fa-regular')).toBe(true);
    });
});
