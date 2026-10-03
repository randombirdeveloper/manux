import { beforeEach, describe, expect, it } from 'vitest';
import { initAvatarFallbacks } from '../../themes/default/assets/js/common/avatar-fallback.js';

describe('Data Saver Media Refresh Lifecycle for Profile Tabs', () => {
  beforeEach(() => {
    document.body.innerHTML = '';
    try {
      if (typeof localStorage !== 'undefined') localStorage.clear();
    } catch (_) {}
  });

  it('restores data-src avatars to src in off mode on profile tab load', () => {
    const container = document.createElement('div');
    container.className = 'tab-pane active';
    container.id = 'tab-followers';
    container.innerHTML = `
      <div class="profile-user-grid">
        <a href="/u/alice" class="profile-user-card">
          <div class="profile-user-card__avatar user-avatar-wrap">
            <div class="avatar-fallback" data-avatar-fallback>AL</div>
            <img data-src="https://example.com/alice.png" alt="Alice" data-avatar-img data-media-type="avatar" class="user-avatar-img data-saver-media opacity-0" />
          </div>
        </a>
      </div>
    `;
    document.body.appendChild(container);

    const restoreMediaElements = (scope) => {
      const root = scope || document;
      const imgs = root.querySelectorAll('img[data-src]');
      imgs.forEach((img) => {
        img.src = img.dataset.src;
        delete img.dataset.src;
        img.classList.remove('data-saver-media');
      });
    };

    restoreMediaElements(container);
    initAvatarFallbacks(container);

    const img = container.querySelector('img[data-avatar-img]');
    const fallback = container.querySelector('[data-avatar-fallback]');

    expect(img.getAttribute('src')).toBe('https://example.com/alice.png');
    expect(img.dataset.src).toBeUndefined();

    img.dispatchEvent(new Event('load'));

    expect(img.classList.contains('is-loaded')).toBe(true);
    expect(img.classList.contains('opacity-100')).toBe(true);
    expect(fallback.classList.contains('hidden')).toBe(true);
  });

  it('activates avatar in medium mode and reveals smoothly', () => {
    const container = document.createElement('div');
    container.innerHTML = `
      <div class="user-avatar-wrap">
        <div class="avatar-fallback" data-avatar-fallback>MD</div>
        <img data-src="https://example.com/medium.png" alt="Med" data-avatar-img data-media-type="avatar" class="user-avatar-img data-saver-media opacity-0" />
      </div>
    `;
    document.body.appendChild(container);

    const activateAvatar = (el) => {
      const src = el.dataset.originalSrc || el.dataset.src;
      if (src) {
        el.src = src;
        delete el.dataset.src;
        el.classList.remove('hidden');
      }
    };

    const img = container.querySelector('img');
    activateAvatar(img);
    initAvatarFallbacks(container);

    expect(img.src).toBe('https://example.com/medium.png');
    img.dispatchEvent(new Event('load'));

    expect(img.classList.contains('is-loaded')).toBe(true);
    expect(img.classList.contains('opacity-100')).toBe(true);
  });

  it('preserves blocking in high mode until user loads image', () => {
    const container = document.createElement('div');
    container.innerHTML = `
      <div class="user-avatar-wrap">
        <div class="avatar-fallback" data-avatar-fallback>HG</div>
        <img data-src="https://example.com/high.png" alt="High" data-avatar-img data-media-type="avatar" class="user-avatar-img data-saver-media opacity-0" />
      </div>
    `;
    document.body.appendChild(container);

    const img = container.querySelector('img');
    const card = document.createElement('div');
    card.className = 'data-saver-image-card data-saver-image-card--avatar';
    card.innerHTML = '<button type="button" class="btn-load-single-image">Load</button>';
    img.classList.add('hidden');
    img.parentNode.insertBefore(card, img);

    const loadSingleMedia = (targetImg, targetCard) => {
      const src = targetImg.dataset.src;
      if (src) {
        targetImg.src = src;
        delete targetImg.dataset.src;
      }
      targetImg.classList.remove('hidden');
      if (targetCard && targetCard.parentNode) {
        targetCard.parentNode.removeChild(targetCard);
      }
      initAvatarFallbacks(targetImg.closest('.user-avatar-wrap'));
    };

    const fallback = container.querySelector('[data-avatar-fallback]');
    expect(img.classList.contains('hidden')).toBe(true);
    expect(fallback.classList.contains('hidden')).toBe(false);

    loadSingleMedia(img, card);

    expect(container.querySelector('.data-saver-image-card')).toBeNull();
    expect(img.getAttribute('src')).toBe('https://example.com/high.png');

    img.dispatchEvent(new Event('load'));

    expect(img.classList.contains('is-loaded')).toBe(true);
    expect(img.classList.contains('opacity-100')).toBe(true);
    expect(fallback.classList.contains('hidden')).toBe(true);
  });
});
