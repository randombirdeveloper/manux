import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { JSDOM, VirtualConsole } from 'jsdom';
import { initProfilePage, profileTabCache, switchProfileTab, getProfileUserId } from '../../themes/default/assets/js/pages/profile.js';

describe('Profile Tab Isolation & Scoped Cache Test', () => {
    let dom;
    let window;
    let document;

    const createProfileDom = (userId) => {
        const html = `
            <!doctype html>
            <html>
            <body>
                <div class="profile-page" data-profile-user-id="${userId}">
                    <ul class="tabs-nav">
                        <li><button type="button" class="tab-link tab-link--active" data-tab="threads">Threads</button></li>
                        <li><button type="button" class="tab-link" data-tab="posts">Posts</button></li>
                    </ul>
                    <div class="tabs" data-profile-user-id="${userId}">
                        <div class="tab-pane active" id="tab-threads" data-tab="threads" data-loaded="1">
                            <div>Threads for ${userId}</div>
                        </div>
                        <div class="tab-pane" id="tab-posts" data-tab="posts" data-loaded="0">
                            <div>Skeleton</div>
                        </div>
                    </div>
                </div>
            </body>
            </html>
        `;

        const virtualConsole = new VirtualConsole();
        virtualConsole.sendTo(console, { omitJSDOMErrors: true });

        dom = new JSDOM(html, {
            url: `https://forum.example.test/u/${userId}`,
            runScripts: 'dangerously',
            virtualConsole,
        });

        window = dom.window;
        document = window.document;
        globalThis.document = document;
        globalThis.window = window;
    };

    beforeEach(() => {
        profileTabCache.clear();
    });

    afterEach(() => {
        vi.restoreAllMocks();
    });

    it('extracts profile user id accurately from container data attribute', () => {
        createProfileDom('user-42');
        const container = document.querySelector('.profile-page');
        expect(getProfileUserId(container)).toBe('user-42');
    });

    it('isolates tab caches across different users so content is never mixed', async () => {
        createProfileDom('user-alpha');
        initProfilePage(document);

        expect(profileTabCache.get('user-alpha:threads')).toContain('Threads for user-alpha');

        createProfileDom('user-beta');
        initProfilePage(document);

        expect(profileTabCache.get('user-beta:threads')).toContain('Threads for user-beta');
        expect(profileTabCache.get('user-alpha:threads')).toContain('Threads for user-alpha');
        expect(profileTabCache.get('user-alpha:threads')).not.toBe(profileTabCache.get('user-beta:threads'));
    });

    it('includes tab_partial=1 in query and does not send HX-Request header', async () => {
        createProfileDom('user-99');
        initProfilePage(document);

        let capturedUrl = '';
        let capturedHeaders = null;

        const mockFetch = vi.fn().mockImplementation((url, opts) => {
            capturedUrl = url;
            capturedHeaders = opts?.headers || {};
            return Promise.resolve({
                ok: true,
                text: async () => '<div class="isolated-posts">Posts Content</div>'
            });
        });

        window.fetch = mockFetch;
        globalThis.fetch = mockFetch;

        switchProfileTab('posts', false, document);

        await vi.waitFor(() => {
            expect(mockFetch).toHaveBeenCalled();
        });

        const parsedUrl = new URL(capturedUrl);
        expect(parsedUrl.searchParams.get('tab')).toBe('posts');
        expect(parsedUrl.searchParams.get('tab_partial')).toBe('1');
        expect(capturedHeaders['HX-Request']).toBeUndefined();
        expect(capturedHeaders['X-Requested-With']).toBeUndefined();
    });
});
