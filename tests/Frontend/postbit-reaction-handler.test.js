import { describe, it, expect, beforeEach, vi } from 'vitest';
import fs from 'fs';
import path from 'path';

describe('postbit-actions reactions', () => {
    beforeEach(() => {
        document.head.innerHTML = '<meta name="csrf-token" content="test-csrf-token">';
        document.body.innerHTML = `
            <div id="post-10" data-post-id="10">
                <button class="reaction-btn"
                        data-endpoint="/api/v1/posts/10/reactions/like"
                        data-post-id="10"
                        data-reaction-type="like"
                        data-active="false">
                    <span class="count">2</span>
                </button>
                <button class="reaction-btn"
                        data-endpoint="/api/v1/posts/10/reactions/love"
                        data-post-id="10"
                        data-reaction-type="love"
                        data-active="true">
                    <span class="count">1</span>
                </button>
            </div>
            <div data-swal-config data-swal-error="Error occurred"></div>
        `;

        global.fetch = vi.fn();

        const scriptContent = fs.readFileSync(
            path.resolve(__dirname, '../../themes/default/assets/js/postbit-actions.js'),
            'utf-8'
        );
        new Function(scriptContent)();
    });

    it('prevents multiple concurrent submissions while in-flight', async () => {
        let resolveFetch;
        const fetchPromise = new Promise((resolve) => {
            resolveFetch = resolve;
        });
        global.fetch.mockReturnValue(fetchPromise);

        const btn = document.querySelector('.reaction-btn[data-reaction-type="like"]');
        btn.click();
        expect(btn.dataset.loading).toBe('true');
        expect(btn.getAttribute('aria-busy')).toBe('true');
        expect(btn.dataset.active).toBe('true');
        expect(btn.querySelector('.count').textContent).toBe('3');

        btn.click();
        expect(global.fetch).toHaveBeenCalledTimes(1);

        resolveFetch({
            ok: true,
            status: 200,
            json: async () => ({
                data: {
                    summary: {
                        post_id: 10,
                        total: 3,
                        reactions: [
                            { type: 'like', count: 3, reacted_by_me: true },
                            { type: 'love', count: 1, reacted_by_me: true }
                        ]
                    }
                }
            })
        });

        await fetchPromise;
        await new Promise((r) => setTimeout(r, 0));

        expect(btn.dataset.loading).toBe('false');
        expect(btn.hasAttribute('aria-busy')).toBe(false);
    });

    it('handles 204 DELETE response without failing on json parse', async () => {
        global.fetch.mockResolvedValueOnce({
            ok: true,
            status: 204,
            text: async () => ''
        }).mockResolvedValueOnce({
            ok: true,
            status: 200,
            json: async () => ({
                summary: {
                    post_id: 10,
                    total: 0,
                    reactions: [
                        { type: 'love', count: 0, reacted_by_me: false }
                    ]
                }
            })
        });

        const btn = document.querySelector('.reaction-btn[data-reaction-type="love"]');
        btn.click();

        await new Promise((r) => setTimeout(r, 50));

        expect(btn.dataset.active).toBe('false');
        expect(btn.querySelector('.count').textContent).toBe('');
    });

    it('reverts state and count on server error', async () => {
        global.fetch.mockResolvedValueOnce({
            ok: false,
            status: 500
        });

        const btn = document.querySelector('.reaction-btn[data-reaction-type="like"]');
        btn.click();

        await new Promise((r) => setTimeout(r, 50));

        expect(btn.dataset.active).toBe('false');
        expect(btn.querySelector('.count').textContent).toBe('2');
        expect(btn.dataset.loading).toBe('false');
    });
});
