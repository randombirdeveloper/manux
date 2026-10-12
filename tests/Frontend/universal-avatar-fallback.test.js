import { describe, it, expect, beforeEach, vi } from 'vitest';
import { initAvatarFallbacks } from '../../themes/default/assets/js/common/avatar-fallback.js';

describe('universal avatar and image fallback', () => {
  beforeEach(() => {
    document.body.innerHTML = `
      <div id="test-container">
        <div class="user-avatar-wrap" id="avatar-valid">
          <div class="user-avatar-fallback" data-avatar-fallback>JD</div>
          <img src="https://example.com/avatar.png" class="user-avatar-img opacity-0" data-avatar-img />
        </div>

        <div class="user-avatar-wrap" id="avatar-broken">
          <div class="user-avatar-fallback" data-avatar-fallback>AB</div>
          <img src="https://example.com/404.png" class="user-avatar-img opacity-0" data-avatar-img />
        </div>

        <div class="user-avatar-wrap" id="avatar-empty">
          <div class="user-avatar-fallback" data-avatar-fallback>U</div>
        </div>

        <div class="user-avatar-wrap" id="avatar-datasaver">
          <div class="user-avatar-fallback" data-avatar-fallback>DS</div>
          <img data-src="https://example.com/lazy.png" data-saver-deferred="true" class="user-avatar-img opacity-0" data-avatar-img />
        </div>

        <div class="user-avatar-wrap" id="avatar-cached">
          <div class="user-avatar-fallback" data-avatar-fallback>CC</div>
          <img src="https://example.com/cached.png" class="user-avatar-img opacity-0" data-avatar-img />
        </div>
      </div>
    `;
  });

  it('reveals image on successful load and hides fallback', () => {
    initAvatarFallbacks(document.getElementById('test-container'));
    const img = document.querySelector('#avatar-valid img');
    const fallback = document.querySelector('#avatar-valid [data-avatar-fallback]');

    expect(img.classList.contains('is-loaded')).toBe(false);

    img.dispatchEvent(new Event('load'));

    expect(img.classList.contains('opacity-100')).toBe(true);
    expect(img.classList.contains('is-loaded')).toBe(true);
    expect(img.classList.contains('opacity-0')).toBe(false);
    expect(fallback.classList.contains('hidden')).toBe(true);
  });

  it('hides broken image and keeps fallback on error', () => {
    initAvatarFallbacks(document.getElementById('test-container'));
    const img = document.querySelector('#avatar-broken img');
    const fallback = document.querySelector('#avatar-broken [data-avatar-fallback]');

    img.dispatchEvent(new Event('error'));

    expect(img.classList.contains('hidden')).toBe(true);
    expect(img.classList.contains('is-error')).toBe(true);
    expect(fallback.textContent).toBe('AB');
    expect(fallback.classList.contains('hidden')).toBe(false);
  });

  it('keeps fallback visible when no image element is present', () => {
    initAvatarFallbacks(document.getElementById('test-container'));
    const fallback = document.querySelector('#avatar-empty [data-avatar-fallback]');

    expect(fallback).not.toBeNull();
    expect(fallback.textContent).toBe('U');
  });

  it('does not mark datasaver deferred images as broken on error', () => {
    initAvatarFallbacks(document.getElementById('test-container'));
    const img = document.querySelector('#avatar-datasaver img');

    img.dispatchEvent(new Event('error'));

    expect(img.classList.contains('is-error')).toBe(false);
  });

  it('immediately reveals images that are already complete with naturalWidth', () => {
    const cachedImg = document.querySelector('#avatar-cached img');
    Object.defineProperty(cachedImg, 'complete', { value: true, configurable: true });
    Object.defineProperty(cachedImg, 'naturalWidth', { value: 120, configurable: true });

    initAvatarFallbacks(document.getElementById('test-container'));

    expect(cachedImg.classList.contains('opacity-100')).toBe(true);
    expect(cachedImg.classList.contains('is-loaded')).toBe(true);
    expect(cachedImg.classList.contains('opacity-0')).toBe(false);
  });

  it('resolves image revelation through image decode API when available', async () => {
    const validImg = document.querySelector('#avatar-valid img');
    validImg.decode = vi.fn().mockResolvedValue(undefined);

    initAvatarFallbacks(document.getElementById('test-container'));

    await Promise.resolve();

    expect(validImg.classList.contains('opacity-100')).toBe(true);
    expect(validImg.classList.contains('is-loaded')).toBe(true);
  });

  it('hides thread-card initial fallback when avatar image loads and reveals on error', () => {
    const threadCardHtml = `
      <div class="thread-card__avatar-col user-avatar-wrap" id="thread-card-avatar">
        <span class="avatar-fallback avatar-fallback--md hidden" data-avatar-fallback aria-hidden="true">JD</span>
        <img src="https://example.com/avatar.png" class="thread-card__avatar user-avatar-img avatar" data-media-type="avatar" data-avatar-img />
      </div>
    `;
    const div = document.createElement('div');
    div.innerHTML = threadCardHtml;
    document.body.appendChild(div);

    initAvatarFallbacks(div);
    const img = div.querySelector('img');
    const fallback = div.querySelector('[data-avatar-fallback]');

    expect(fallback.classList.contains('hidden')).toBe(true);

    img.dispatchEvent(new Event('load'));
    expect(img.classList.contains('is-loaded')).toBe(true);
    expect(fallback.classList.contains('hidden')).toBe(true);

    img.dispatchEvent(new Event('error'));
    expect(fallback.classList.contains('hidden')).toBe(false);
  });
});
