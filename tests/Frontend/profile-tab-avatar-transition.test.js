import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { JSDOM, VirtualConsole } from 'jsdom';
import { initProfilePage, profileTabCache, switchProfileTab } from '../../themes/default/assets/js/pages/profile.js';
import { initAvatarFallbacks } from '../../themes/default/assets/js/common/avatar-fallback.js';

describe('Profile Tab Avatar Transition and Data Saver Integration', () => {
  let dom;
  let window;
  let document;

  const createProfileDom = (userId = 'user-100') => {
    const html = `
      <!doctype html>
      <html>
      <body>
        <div class="profile-page" data-profile-user-id="${userId}">
          <ul class="tabs-nav">
            <li><button type="button" class="tab-link tab-link--active" data-tab="threads">Threads</button></li>
            <li><button type="button" class="tab-link" data-tab="posts">Posts</button></li>
            <li><button type="button" class="tab-link" data-tab="followers">Followers</button></li>
          </ul>
          <div class="tabs" data-profile-user-id="${userId}">
            <div class="tab-pane active" id="tab-threads" data-tab="threads" data-loaded="1">
              <div class="card profile-thread-list">
                <a href="/thread/1" class="profile-thread-item">
                  <div class="profile-thread-item__avatar user-avatar-wrap relative overflow-hidden inline-flex items-center justify-center">
                    <div class="avatar-fallback profile-item-avatar" data-avatar-fallback>AD</div>
                    <img src="https://example.com/author1.png" alt="Admin" data-avatar-img class="user-avatar-img opacity-0" loading="eager" />
                  </div>
                  <span class="profile-thread-item__title">Test Thread for ${userId}</span>
                </a>
              </div>
            </div>
            <div class="tab-pane" id="tab-posts" data-tab="posts" data-loaded="0"></div>
            <div class="tab-pane" id="tab-followers" data-tab="followers" data-loaded="0"></div>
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
    createProfileDom('user-100');
  });

  afterEach(() => {
    vi.restoreAllMocks();
  });

  it('reveals avatars on initial profile page render when loaded event fires', () => {
    initProfilePage(document);

    const img = document.querySelector('#tab-threads img[data-avatar-img]');
    const fallback = document.querySelector('#tab-threads [data-avatar-fallback]');

    expect(img.classList.contains('is-loaded')).toBe(false);

    img.dispatchEvent(new window.Event('load'));

    expect(img.classList.contains('is-loaded')).toBe(true);
    expect(img.classList.contains('opacity-100')).toBe(true);
    expect(fallback.classList.contains('hidden')).toBe(true);
  });

  it('re-initializes avatar images when switching to an AJAX loaded tab partial', async () => {
    initProfilePage(document);

    const postsHtml = `
      <div class="card profile-thread-list">
        <a href="/thread/2#post-5" class="profile-thread-item">
          <div class="profile-thread-item__avatar user-avatar-wrap">
            <div class="avatar-fallback" data-avatar-fallback>JD</div>
            <img src="https://example.com/john.png" alt="John" data-avatar-img class="user-avatar-img opacity-0" loading="eager" />
          </div>
          <span class="profile-thread-item__title">Post snippet...</span>
        </a>
      </div>
    `;

    const mockFetch = vi.fn().mockResolvedValue({
      ok: true,
      text: async () => postsHtml,
    });

    window.fetch = mockFetch;
    globalThis.fetch = mockFetch;

    switchProfileTab('posts', false, document);

    await vi.waitFor(() => {
      expect(mockFetch).toHaveBeenCalled();
      const postsPane = document.getElementById('tab-posts');
      expect(postsPane.dataset.loaded).toBe('1');
    });

    const postsImg = document.querySelector('#tab-posts img[data-avatar-img]');
    const postsFallback = document.querySelector('#tab-posts [data-avatar-fallback]');

    expect(postsImg).not.toBeNull();
    postsImg.dispatchEvent(new window.Event('load'));

    expect(postsImg.classList.contains('is-loaded')).toBe(true);
    expect(postsImg.classList.contains('opacity-100')).toBe(true);
    expect(postsFallback.classList.contains('hidden')).toBe(true);
  });

  it('restores and activates avatars when switching to a cached tab pane', async () => {
    const followersHtml = `
      <div class="profile-user-grid">
        <div class="profile-user-card">
          <div class="profile-user-card__avatar user-avatar-wrap">
            <div class="avatar-fallback" data-avatar-fallback>AL</div>
            <img src="https://example.com/alice.png" alt="Alice" data-avatar-img class="user-avatar-img opacity-0" loading="eager" />
          </div>
        </div>
      </div>
    `;

    profileTabCache.set('user-100:followers', followersHtml);

    switchProfileTab('followers', false, document);

    const followerImg = document.querySelector('#tab-followers img[data-avatar-img]');
    const followerFallback = document.querySelector('#tab-followers [data-avatar-fallback]');

    expect(followerImg).not.toBeNull();
    followerImg.dispatchEvent(new window.Event('load'));

    expect(followerImg.classList.contains('is-loaded')).toBe(true);
    expect(followerImg.classList.contains('opacity-100')).toBe(true);
    expect(followerFallback.classList.contains('hidden')).toBe(true);
  });

  it('isolates tab caches across different profiles without mixing content', async () => {
    createProfileDom('user-alpha');
    initProfilePage(document);

    expect(profileTabCache.get('user-alpha:threads')).toContain('Test Thread for user-alpha');
    expect(profileTabCache.has('threads')).toBe(false);

    createProfileDom('user-beta');
    initProfilePage(document);

    expect(profileTabCache.get('user-beta:threads')).toContain('Test Thread for user-beta');
    expect(profileTabCache.get('user-alpha:threads')).toContain('Test Thread for user-alpha');
    expect(profileTabCache.has('threads')).toBe(false);
  });

  it('activates Data Saver filtered data-src avatars on tab load in off mode', async () => {
    initProfilePage(document);

    const dataSaverFilteredHtml = `
      <div class="card profile-thread-list">
        <a href="/thread/3#post-1" class="profile-thread-item">
          <div class="profile-thread-item__avatar user-avatar-wrap">
            <div class="avatar-fallback" data-avatar-fallback>DS</div>
            <img data-src="https://example.com/datasaver-user.png" alt="DSUser" data-avatar-img data-media-type="avatar" class="user-avatar-img data-saver-media opacity-0" loading="eager" />
          </div>
          <span class="profile-thread-item__title">Data Saver Title</span>
        </a>
      </div>
    `;

    window.DataSaver = {
      getLevel: () => 'off',
      refreshMedia: vi.fn((container) => {
        const imgs = container.querySelectorAll('img[data-src]');
        imgs.forEach((img) => {
          img.src = img.dataset.src;
          delete img.dataset.src;
          img.classList.remove('data-saver-media');
        });
      }),
    };

    const mockFetch = vi.fn().mockResolvedValue({
      ok: true,
      text: async () => dataSaverFilteredHtml,
    });

    window.fetch = mockFetch;
    globalThis.fetch = mockFetch;

    switchProfileTab('posts', false, document);

    await vi.waitFor(() => {
      expect(mockFetch).toHaveBeenCalled();
      expect(window.DataSaver.refreshMedia).toHaveBeenCalled();
    });

    const postsImg = document.querySelector('#tab-posts img[data-avatar-img]');
    const postsFallback = document.querySelector('#tab-posts [data-avatar-fallback]');

    expect(postsImg.getAttribute('src')).toBe('https://example.com/datasaver-user.png');
    expect(postsImg.dataset.src).toBeUndefined();

    postsImg.dispatchEvent(new window.Event('load'));

    expect(postsImg.classList.contains('is-loaded')).toBe(true);
    expect(postsImg.classList.contains('opacity-100')).toBe(true);
    expect(postsFallback.classList.contains('hidden')).toBe(true);
  });

  it('handles multiple avatar items with mixed success and error states simultaneously', () => {
    const mixedContainer = document.createElement('div');
    mixedContainer.innerHTML = `
      <div class="user-avatar-wrap" id="item-valid">
        <div class="avatar-fallback" data-avatar-fallback>V1</div>
        <img src="https://example.com/valid.png" data-avatar-img class="user-avatar-img opacity-0" />
      </div>
      <div class="user-avatar-wrap" id="item-error">
        <div class="avatar-fallback" data-avatar-fallback>E1</div>
        <img src="https://example.com/broken.png" data-avatar-img class="user-avatar-img opacity-0" />
      </div>
      <div class="user-avatar-wrap" id="item-no-img">
        <div class="avatar-fallback" data-avatar-fallback>N1</div>
      </div>
    `;
    document.body.appendChild(mixedContainer);

    initAvatarFallbacks(mixedContainer);

    const validImg = mixedContainer.querySelector('#item-valid img');
    const validFallback = mixedContainer.querySelector('#item-valid [data-avatar-fallback]');
    const errorImg = mixedContainer.querySelector('#item-error img');
    const errorFallback = mixedContainer.querySelector('#item-error [data-avatar-fallback]');
    const noImgFallback = mixedContainer.querySelector('#item-no-img [data-avatar-fallback]');

    validImg.dispatchEvent(new window.Event('load'));
    errorImg.dispatchEvent(new window.Event('error'));

    expect(validImg.classList.contains('is-loaded')).toBe(true);
    expect(validFallback.classList.contains('hidden')).toBe(true);

    expect(errorImg.classList.contains('is-error')).toBe(true);
    expect(errorImg.classList.contains('hidden')).toBe(true);
    expect(errorFallback.classList.contains('hidden')).toBe(false);
    expect(errorFallback.textContent).toBe('E1');

    expect(noImgFallback.textContent).toBe('N1');
    expect(noImgFallback.classList.contains('hidden')).toBe(false);
  });

  it('defers profile hero avatar in high mode and prevents eager reveal', () => {
    const heroContainer = document.createElement('div');
    heroContainer.innerHTML = `
      <div class="profile-hero">
        <div class="profile-cover">
          <div class="profile-cover__img-wrap" id="profile-cover-img-wrap">
            <img src="https://example.com/cover.jpg" class="profile-cover__img" id="profile-cover-img" />
          </div>
        </div>
        <div class="profile-avatar-wrap" id="profile-avatar-wrap" data-user-avatar>
          <div class="avatar-fallback" id="profile-avatar-fallback" data-avatar-fallback>SY</div>
          <img src="https://example.com/avatar.jpg" class="profile-avatar user-avatar-img" id="profile-avatar-img" data-avatar-img />
        </div>
      </div>
    `;
    document.body.appendChild(heroContainer);

    window.DataSaver = {
      getEffectiveLevel: () => 'high',
    };

    initAvatarFallbacks(heroContainer);

    const avatarImg = heroContainer.querySelector('#profile-avatar-img');
    const avatarFallback = heroContainer.querySelector('#profile-avatar-fallback');

    expect(avatarImg.classList.contains('is-loaded')).toBe(false);
    expect(avatarImg.classList.contains('hidden')).toBe(true);
    expect(avatarFallback.classList.contains('hidden')).toBe(false);
  });
});
