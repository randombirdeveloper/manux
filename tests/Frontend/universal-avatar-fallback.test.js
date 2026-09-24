import { describe, it, expect, beforeEach } from 'vitest';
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
      </div>
    `;
  });

  it('reveals image on successful load', () => {
    initAvatarFallbacks(document.getElementById('test-container'));
    const img = document.querySelector('#avatar-valid img');

    expect(img.classList.contains('is-loaded')).toBe(false);

    img.dispatchEvent(new Event('load'));

    expect(img.classList.contains('opacity-100')).toBe(true);
    expect(img.classList.contains('is-loaded')).toBe(true);
    expect(img.classList.contains('opacity-0')).toBe(false);
  });

  it('hides broken image and keeps fallback on error', () => {
    initAvatarFallbacks(document.getElementById('test-container'));
    const img = document.querySelector('#avatar-broken img');
    const fallback = document.querySelector('#avatar-broken [data-avatar-fallback]');

    img.dispatchEvent(new Event('error'));

    expect(img.classList.contains('hidden')).toBe(true);
    expect(img.classList.contains('is-error')).toBe(true);
    expect(fallback.textContent).toBe('AB');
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
});
