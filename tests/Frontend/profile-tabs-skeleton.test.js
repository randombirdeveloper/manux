import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { JSDOM, VirtualConsole } from 'jsdom';
import { initProfilePage, profileTabCache, switchProfileTab } from '../../themes/default/assets/js/pages/profile.js';
import { initImageLoader, setupImageLoader } from '../../themes/default/assets/js/common/image-loader.js';

describe('Profile Tabs Skeleton & Lazy Loading & Image Loader', () => {
    let dom;
    let window;
    let document;

    const createEnvironment = () => {
        const html = `
            <!doctype html>
            <html>
            <body>
                <div class="profile-avatar-wrap image-loader-wrap is-loading" id="profile-avatar-wrap">
                    <img src="https://example.com/avatar.jpg" alt="User" class="profile-avatar" id="profile-avatar-img" />
                    <div class="image-loader-retry hidden" id="profile-avatar-retry">
                        <button type="button" class="btn-retry">Retry</button>
                    </div>
                </div>

                <div class="tabs" data-profile-user-id="testuser-1">
                    <ul class="tabs-nav" role="tablist">
                        <li class="tab-item">
                            <button type="button" class="tab-link tab-link--active" data-target="#tab-threads" data-tab="threads" role="tab" aria-selected="true">Threads</button>
                        </li>
                        <li class="tab-item">
                            <button type="button" class="tab-link" data-target="#tab-posts" data-tab="posts" role="tab" aria-selected="false">Posts</button>
                        </li>
                        <li class="tab-item">
                            <button type="button" class="tab-link" data-target="#tab-about" data-tab="about" role="tab" aria-selected="false">About</button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <div class="tab-pane active" id="tab-threads" data-tab="threads" data-loaded="1" role="tabpanel">
                            <div class="thread-list">Initial SSR Threads Content</div>
                        </div>
                        <div class="tab-pane" id="tab-posts" data-tab="posts" data-loaded="0" role="tabpanel">
                            <div class="profile-tab-skeleton">Loading skeleton...</div>
                        </div>
                        <div class="tab-pane" id="tab-about" data-tab="about" data-loaded="0" role="tabpanel">
                            <div class="profile-tab-skeleton">Loading skeleton...</div>
                        </div>
                    </div>
                </div>
            </body>
            </html>
        `;

        const virtualConsole = new VirtualConsole();
        virtualConsole.sendTo(console, { omitJSDOMErrors: true });

        dom = new JSDOM(html, {
            url: 'https://forum.example.test/u/testuser-1',
            runScripts: 'dangerously',
            virtualConsole,
        });

        window = dom.window;
        document = window.document;
        globalThis.document = document;
        globalThis.window = window;

        profileTabCache.clear();
    };

    beforeEach(() => {
        createEnvironment();
    });

    afterEach(() => {
        vi.restoreAllMocks();
    });

    it('caches initial active SSR tab on page initialization', () => {
        initProfilePage(document);

        expect(profileTabCache.has('testuser-1:threads')).toBe(true);
        expect(profileTabCache.get('testuser-1:threads')).toContain('Initial SSR Threads Content');
    });

    it('fetches tab content via HTMX and caches it on first click', async () => {
        const postsHtml = '<div class="post-list">Fetched Posts Content</div>';
        const mockFetch = vi.fn().mockResolvedValue({
            ok: true,
            text: async () => postsHtml
        });
        window.fetch = mockFetch;
        globalThis.fetch = mockFetch;

        initProfilePage(document);

        const postsBtn = document.querySelector('.tab-link[data-tab="posts"]');
        const postsPane = document.querySelector('#tab-posts');

        expect(postsPane.dataset.loaded).toBe('0');

        postsBtn.dispatchEvent(new window.MouseEvent('click', { bubbles: true }));

        await vi.waitFor(() => {
            expect(window.fetch).toHaveBeenCalled();
            expect(postsPane.dataset.loaded).toBe('1');
        });

        expect(postsPane.innerHTML).toBe(postsHtml);
        expect(profileTabCache.get('testuser-1:posts')).toBe(postsHtml);
    });

    it('immediately restores tab from in-memory cache on subsequent clicks without network request', async () => {
        const postsHtml = '<div class="post-list">Cached Posts</div>';
        profileTabCache.set('testuser-1:posts', postsHtml);

        window.fetch = vi.fn();

        initProfilePage(document);

        const postsBtn = document.querySelector('.tab-link[data-tab="posts"]');
        const postsPane = document.querySelector('#tab-posts');

        postsBtn.dispatchEvent(new window.MouseEvent('click', { bubbles: true }));

        expect(window.fetch).not.toHaveBeenCalled();
        expect(postsPane.innerHTML).toBe(postsHtml);
        expect(postsPane.dataset.loaded).toBe('1');
        expect(postsPane.classList.contains('active')).toBe(true);
    });

    it('aborts prior pending tab request when switching tabs rapidly', async () => {
        let abortSignalObserved = false;

        const mockFetch = vi.fn().mockImplementation((url, opts) => {
            if (opts?.signal) {
                opts.signal.addEventListener('abort', () => {
                    abortSignalObserved = true;
                });
            }
            return new Promise(() => {});
        });
        window.fetch = mockFetch;
        globalThis.fetch = mockFetch;

        initProfilePage(document);

        switchProfileTab('posts', true, document);
        switchProfileTab('about', true, document);

        expect(abortSignalObserved).toBe(true);
    });

    it('instantly marks cached images as loaded when complete and naturalWidth > 0', () => {
        const wrap = document.querySelector('.profile-avatar-wrap');
        const img = wrap.querySelector('img');

        Object.defineProperty(img, 'complete', { value: true, configurable: true });
        Object.defineProperty(img, 'naturalWidth', { value: 120, configurable: true });

        setupImageLoader(wrap);

        expect(wrap.classList.contains('is-loaded')).toBe(true);
        expect(wrap.classList.contains('is-loading')).toBe(false);
    });

    it('shows retry button on image error and reloads with retry parameter when clicked', () => {
        const wrap = document.querySelector('.profile-avatar-wrap');
        const img = wrap.querySelector('img');

        Object.defineProperty(img, 'complete', { value: false, configurable: true });
        Object.defineProperty(img, 'naturalWidth', { value: 0, configurable: true });

        setupImageLoader(wrap);
        expect(wrap.classList.contains('is-loading')).toBe(true);

        img.dispatchEvent(new window.Event('error'));

        expect(wrap.classList.contains('is-error')).toBe(true);
        expect(wrap.classList.contains('is-loading')).toBe(false);

        const retryBox = wrap.querySelector('.image-loader-retry');
        expect(retryBox.classList.contains('hidden')).toBe(false);

        const retryBtn = retryBox.querySelector('button');
        retryBtn.dispatchEvent(new window.MouseEvent('click', { bubbles: true }));

        expect(wrap.classList.contains('is-loading')).toBe(true);
        expect(img.src).toContain('retry=');
    });
});
