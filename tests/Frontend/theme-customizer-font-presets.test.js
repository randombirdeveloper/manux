import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { JSDOM } from 'jsdom';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';

describe('theme customizer font presets integration', () => {
  const source = readFileSync(resolve(__dirname, '../../resources/assets/js/theme-customizer.js'), 'utf8');
  let dom;
  let window;
  let document;

  beforeEach(() => {
    dom = new JSDOM(`<!doctype html>
<html lang="tr">
<head>
  <meta name="csrf-token" content="test-token">
</head>
<body>
  <div data-theme-customizer-panel class="theme-customizer-panel hidden">
    <div class="theme-customizer-section">
      <div class="theme-customizer-grid-3">
        <button type="button" data-font-preset="modern" aria-pressed="true" class="theme-font-btn"></button>
        <button type="button" data-font-preset="jakarta" aria-pressed="false" class="theme-font-btn"></button>
        <button type="button" data-font-preset="editorial" aria-pressed="false" class="theme-font-btn"></button>
      </div>
    </div>
    <button type="button" data-theme-reset class="btn"></button>
  </div>
</body>
</html>`, {
      url: 'https://forum.example.test',
      runScripts: 'outside-only',
    });
    window = dom.window;
    document = window.document;
  });

  afterEach(() => {
    window.close();
  });

  it('initializes with default modern font preset when no cookie or storage is set', () => {
    window.eval(source);
    expect(document.documentElement.dataset.fontPreset).toBe('modern');
    expect(window.ThemeManager.getState().fontPreset).toBe('modern');

    const modernBtn = document.querySelector('button[data-font-preset="modern"]');
    const jakartaBtn = document.querySelector('button[data-font-preset="jakarta"]');
    expect(modernBtn?.getAttribute('aria-pressed')).toBe('true');
    expect(jakartaBtn?.getAttribute('aria-pressed')).toBe('false');
  });

  it('applies and saves jakarta font preset when triggered via manager API', () => {
    window.eval(source);
    const eventSpy = vi.fn();
    window.addEventListener('theme-font-preset-changed', eventSpy);

    const result = window.ThemeManager.applyFontPreset('jakarta');
    expect(result).toBe(true);
    expect(document.documentElement.dataset.fontPreset).toBe('jakarta');
    expect(window.ThemeManager.getState().fontPreset).toBe('jakarta');
    expect(window.localStorage.getItem('theme_font_preset')).toBe('jakarta');
    expect(eventSpy).toHaveBeenCalledTimes(1);
    expect(eventSpy).toHaveBeenCalledWith(expect.objectContaining({
      detail: { fontPreset: 'jakarta' }
    }));

    const modernBtn = document.querySelector('button[data-font-preset="modern"]');
    const jakartaBtn = document.querySelector('button[data-font-preset="jakarta"]');
    expect(modernBtn?.getAttribute('aria-pressed')).toBe('false');
    expect(jakartaBtn?.getAttribute('aria-pressed')).toBe('true');
  });

  it('switches font preset on clicking preset buttons', () => {
    window.eval(source);

    const editorialBtn = document.querySelector('button[data-font-preset="editorial"]');
    editorialBtn?.dispatchEvent(new window.MouseEvent('click', { bubbles: true, cancelable: true }));

    expect(document.documentElement.dataset.fontPreset).toBe('editorial');
    expect(window.ThemeManager.getState().fontPreset).toBe('editorial');
    expect(window.localStorage.getItem('theme_font_preset')).toBe('editorial');
    expect(editorialBtn?.getAttribute('aria-pressed')).toBe('true');
  });

  it('rejects invalid font preset values', () => {
    window.eval(source);

    const result = window.ThemeManager.applyFontPreset('comic-sans');
    expect(result).toBe(false);
    expect(document.documentElement.dataset.fontPreset).toBe('modern');
    expect(window.ThemeManager.getState().fontPreset).toBe('modern');
  });

  it('resets font preset to modern when reset button is clicked', () => {
    window.eval(source);
    window.ThemeManager.applyFontPreset('editorial');
    expect(document.documentElement.dataset.fontPreset).toBe('editorial');

    const resetBtn = document.querySelector('[data-theme-reset]');
    resetBtn?.dispatchEvent(new window.MouseEvent('click', { bubbles: true, cancelable: true }));

    expect(document.documentElement.dataset.fontPreset).toBe('modern');
    expect(window.ThemeManager.getState().fontPreset).toBe('modern');
  });
});
