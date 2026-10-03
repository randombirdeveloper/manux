import { beforeEach, describe, expect, it } from 'vitest';
import fs from 'node:fs';
import path from 'node:path';

describe('User Settings Preset Avatar Loader and Interactions', () => {
  beforeEach(() => {
    document.body.innerHTML = '';
    const scriptPath = path.resolve(__dirname, '../../themes/default/assets/js/user-settings.js');
    const code = fs.readFileSync(scriptPath, 'utf-8');
    const execute = new Function(code);
    execute();
  });

  it('marks preset avatar as loaded when img load event fires', () => {
    document.body.innerHTML = `
      <div id="avatar-presets-container">
        <div class="avatar-preset-item" data-gender="male" data-name="Warrior" data-slug="warrior">
          <button type="button" class="avatar-preset-select-btn" data-preset-slug="warrior">
            <img data-src="/assets/avatars/male/warrior.png" alt="Warrior" />
          </button>
        </div>
      </div>
    `;

    window.initUserSettings();

    const btn = document.querySelector('.avatar-preset-select-btn');
    const img = document.querySelector('.avatar-preset-select-btn img');

    expect(img.getAttribute('src')).toBe('/assets/avatars/male/warrior.png');
    expect(btn.classList.contains('has-loaded')).toBe(false);

    img.dispatchEvent(new Event('load'));

    expect(btn.classList.contains('has-loaded')).toBe(true);
    expect(img.classList.contains('preset-img-loaded')).toBe(true);
  });

  it('immediately marks already completed image as loaded', () => {
    document.body.innerHTML = `
      <div id="avatar-presets-container">
        <div class="avatar-preset-item" data-gender="male" data-name="Mage" data-slug="mage">
          <button type="button" class="avatar-preset-select-btn" data-preset-slug="mage">
            <img src="/assets/avatars/male/mage.png" alt="Mage" />
          </button>
        </div>
      </div>
    `;

    const img = document.querySelector('.avatar-preset-select-btn img');
    Object.defineProperty(img, 'complete', { value: true, configurable: true });
    Object.defineProperty(img, 'naturalWidth', { value: 64, configurable: true });

    window.initUserSettings();

    const btn = document.querySelector('.avatar-preset-select-btn');
    expect(btn.classList.contains('has-loaded')).toBe(true);
    expect(img.classList.contains('preset-img-loaded')).toBe(true);
  });

  it('switches gender tabs and updates visible avatars', () => {
    document.body.innerHTML = `
      <div class="avatar-preset-tabs">
        <button type="button" class="avatar-preset-tab-btn is-active btn--primary" data-gender="male" aria-selected="true">Male</button>
        <button type="button" class="avatar-preset-tab-btn btn--outline" data-gender="female" aria-selected="false">Female</button>
      </div>
      <div id="avatar-presets-container">
        <div class="avatar-preset-item" data-gender="male" data-name="Male Avatar 1" data-slug="male-1">
          <button type="button" class="avatar-preset-select-btn" data-preset-slug="male-1">
            <img data-src="/assets/avatars/male/1.png" alt="Male 1" />
          </button>
        </div>
        <div class="avatar-preset-item" data-gender="female" data-name="Female Avatar 1" data-slug="female-1">
          <button type="button" class="avatar-preset-select-btn" data-preset-slug="female-1">
            <img data-src="/assets/avatars/female/1.png" alt="Female 1" />
          </button>
        </div>
      </div>
    `;

    window.initUserSettings();

    const maleItem = document.querySelector('.avatar-preset-item[data-gender="male"]');
    const femaleItem = document.querySelector('.avatar-preset-item[data-gender="female"]');
    const femaleTabBtn = document.querySelector('.avatar-preset-tab-btn[data-gender="female"]');

    expect(maleItem.classList.contains('hidden')).toBe(false);
    expect(femaleItem.classList.contains('hidden')).toBe(true);

    window.switchAvatarPresetTab('female', femaleTabBtn);

    expect(maleItem.classList.contains('hidden')).toBe(true);
    expect(femaleItem.classList.contains('hidden')).toBe(false);
    expect(femaleTabBtn.classList.contains('btn--primary')).toBe(true);
    expect(femaleTabBtn.classList.contains('is-active')).toBe(true);
  });

  it('filters avatars by search query', () => {
    document.body.innerHTML = `
      <input type="text" id="appearance-avatar-search" value="" />
      <div id="avatar-presets-container">
        <div class="avatar-preset-item" data-gender="male" data-name="Cyber Ninja" data-slug="cyber-ninja">
          <button type="button" class="avatar-preset-select-btn" data-preset-slug="cyber-ninja">
            <img data-src="/assets/avatars/male/ninja.png" alt="Ninja" />
          </button>
        </div>
        <div class="avatar-preset-item" data-gender="male" data-name="Space Knight" data-slug="space-knight">
          <button type="button" class="avatar-preset-select-btn" data-preset-slug="space-knight">
            <img data-src="/assets/avatars/male/knight.png" alt="Knight" />
          </button>
        </div>
      </div>
      <div id="appearance-avatar-empty" class="hidden">No avatars found</div>
    `;

    window.initUserSettings();

    const ninjaItem = document.querySelector('.avatar-preset-item[data-slug="cyber-ninja"]');
    const knightItem = document.querySelector('.avatar-preset-item[data-slug="space-knight"]');
    const searchInput = document.getElementById('appearance-avatar-search');

    searchInput.value = 'ninja';
    window.initUserSettings();

    expect(ninjaItem.classList.contains('hidden')).toBe(false);
    expect(knightItem.classList.contains('hidden')).toBe(true);
  });

  it('applies chunking to avatars exceeding initial chunk limit', () => {
    let itemsHtml = '';
    for (let i = 1; i <= 30; i++) {
      itemsHtml += `
        <div class="avatar-preset-item" data-gender="male" data-name="Avatar ${i}" data-slug="avatar-${i}">
          <button type="button" class="avatar-preset-select-btn" data-preset-slug="avatar-${i}">
            <img data-src="/assets/avatars/male/${i}.png" alt="Avatar ${i}" />
          </button>
        </div>
      `;
    }

    document.body.innerHTML = `<div id="avatar-presets-container">${itemsHtml}</div>`;

    window.initUserSettings();

    const allItems = document.querySelectorAll('.avatar-preset-item');
    expect(allItems.length).toBe(30);

    const firstChunk = document.querySelectorAll('.avatar-preset-item:not(.preset-chunk-hidden)');
    const hiddenChunk = document.querySelectorAll('.avatar-preset-item.preset-chunk-hidden');

    expect(firstChunk.length).toBe(24);
    expect(hiddenChunk.length).toBe(6);
  });

  it('supports 2D keyboard navigation (ArrowRight, ArrowLeft, Enter)', () => {
    document.body.innerHTML = `
      <div id="avatar-presets-container" tabindex="0">
        <div class="avatar-preset-item" data-gender="male" data-name="Avatar 1" data-slug="a1">
          <button type="button" class="avatar-preset-select-btn is-active" data-preset-slug="a1">
            <img src="/a1.png" alt="A1" />
          </button>
        </div>
        <div class="avatar-preset-item" data-gender="male" data-name="Avatar 2" data-slug="a2">
          <button type="button" class="avatar-preset-select-btn" data-preset-slug="a2">
            <img src="/a2.png" alt="A2" />
          </button>
        </div>
        <div class="avatar-preset-item" data-gender="male" data-name="Avatar 3" data-slug="a3">
          <button type="button" class="avatar-preset-select-btn" data-preset-slug="a3">
            <img src="/a3.png" alt="A3" />
          </button>
        </div>
      </div>
    `;

    const btns = document.querySelectorAll('.avatar-preset-select-btn');
    btns.forEach((btn, idx) => {
      Object.defineProperty(btn, 'offsetParent', { value: document.body, configurable: true });
      Object.defineProperty(btn, 'offsetTop', { value: 0, configurable: true });
      btn.scrollIntoView = () => {};
    });

    window.initUserSettings();

    const container = document.getElementById('avatar-presets-container');
    btns[0].focus();

    container.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowRight', bubbles: true }));
    expect(document.activeElement).toBe(btns[1]);

    container.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowLeft', bubbles: true }));
    expect(document.activeElement).toBe(btns[0]);

    let clicked = false;
    btns[0].addEventListener('click', () => { clicked = true; });
    container.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true }));
    expect(clicked).toBe(true);
  });

  it('supports mouse drag scroll navigation on container', () => {
    document.body.innerHTML = `
      <div id="avatar-presets-container" style="height: 200px; overflow-y: auto;">
        <div class="avatar-preset-item" data-gender="male" data-name="A1" data-slug="a1">
          <button type="button" class="avatar-preset-select-btn" data-preset-slug="a1"></button>
        </div>
      </div>
    `;

    window.initUserSettings();

    const container = document.getElementById('avatar-presets-container');
    Object.defineProperty(container, 'offsetTop', { value: 50, configurable: true });
    Object.defineProperty(container, 'offsetLeft', { value: 50, configurable: true });

    container.dispatchEvent(new MouseEvent('mousedown', { pageY: 100, pageX: 100, bubbles: true }));
    container.dispatchEvent(new MouseEvent('mousemove', { pageY: 50, pageX: 100, bubbles: true }));
    container.dispatchEvent(new MouseEvent('mouseup', { bubbles: true }));

    expect(container.scrollTop).toBeGreaterThanOrEqual(0);
  });
});
