import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { JSDOM } from 'jsdom';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';

describe('theme customizer tabs and community position', () => {
  const source = readFileSync(resolve(__dirname, '../../resources/assets/js/theme-customizer.js'), 'utf8');
  let dom;
  let window;
  let document;

  beforeEach(() => {
    dom = new JSDOM(`<!doctype html>
<html>
<head></head>
<body>
  <button type="button" id="theme-customizer-toggle" data-theme-customizer-toggle aria-expanded="false"></button>

  <div id="theme-customizer-panel" data-theme-customizer-panel class="theme-customizer-panel hidden">
    <div class="theme-customizer-tabs" role="tablist" aria-label="Customization">
      <button type="button" role="tab" id="tab-btn-colors" aria-selected="true" class="theme-customizer-tab active" data-tab-target="colors" aria-label="Colors"><i class="fa-solid fa-palette" aria-hidden="true"></i></button>
      <button type="button" role="tab" id="tab-btn-layout" aria-selected="false" tabindex="-1" class="theme-customizer-tab" data-tab-target="layout" aria-label="Layout"><i class="fa-solid fa-table-columns" aria-hidden="true"></i></button>
      <button type="button" role="tab" id="tab-btn-optimization" aria-selected="false" tabindex="-1" class="theme-customizer-tab" data-tab-target="optimization" aria-label="Optimization"><i class="fa-solid fa-battery-half" aria-hidden="true"></i></button>
    </div>

    <div id="tab-pane-colors" role="tabpanel" class="theme-customizer-tab-pane active" data-tab-pane="colors">
      <button type="button" data-theme-mode="dark" aria-pressed="true">Dark</button>
      <button type="button" data-theme-mode="light" aria-pressed="false">Light</button>
      <button type="button" data-theme-accent="crimson" aria-pressed="true"><i class="check-icon"></i></button>
      <button type="button" data-theme-accent="emerald" aria-pressed="false"><i class="check-icon opacity-0"></i></button>
    </div>

    <div id="tab-pane-layout" role="tabpanel" class="theme-customizer-tab-pane hidden" data-tab-pane="layout">
      <button type="button" data-theme-layout="classic" aria-pressed="true">Classic</button>
      <button type="button" data-theme-layout="sidebar" aria-pressed="false">Sidebar</button>
      <button type="button" data-community-position="side" aria-pressed="true">Side</button>
      <button type="button" data-community-position="bottom" aria-pressed="false">Bottom</button>
    </div>

    <div id="tab-pane-optimization" role="tabpanel" class="theme-customizer-tab-pane hidden" data-tab-pane="optimization">
      <div class="data-saver-placeholder">Optimization Content</div>
    </div>

    <button type="button" data-theme-reset>Reset</button>
  </div>
</body>
</html>`, {
      url: 'https://forum.example.test',
      runScripts: 'outside-only',
    });
    window = dom.window;
    document = window.document;
    window.eval(source);
  });

  afterEach(() => {
    window.close();
  });

  it('switches between all three tabs and activates corresponding panels on click', () => {
    const tabColors = document.querySelector('#tab-btn-colors');
    const tabLayout = document.querySelector('#tab-btn-layout');
    const tabOpt = document.querySelector('#tab-btn-optimization');
    const paneColors = document.querySelector('#tab-pane-colors');
    const paneLayout = document.querySelector('#tab-pane-layout');
    const paneOpt = document.querySelector('#tab-pane-optimization');

    expect(tabColors.classList.contains('active')).toBe(true);
    expect(tabColors.getAttribute('aria-selected')).toBe('true');
    expect(tabLayout.classList.contains('active')).toBe(false);
    expect(tabLayout.getAttribute('aria-selected')).toBe('false');
    expect(tabOpt.classList.contains('active')).toBe(false);
    expect(tabOpt.getAttribute('aria-selected')).toBe('false');

    expect(paneColors.classList.contains('hidden')).toBe(false);
    expect(paneLayout.classList.contains('hidden')).toBe(true);
    expect(paneOpt.classList.contains('hidden')).toBe(true);

    tabOpt.click();

    expect(tabOpt.classList.contains('active')).toBe(true);
    expect(tabOpt.getAttribute('aria-selected')).toBe('true');
    expect(tabColors.classList.contains('active')).toBe(false);
    expect(tabColors.getAttribute('aria-selected')).toBe('false');
    expect(paneOpt.classList.contains('hidden')).toBe(false);
    expect(paneColors.classList.contains('hidden')).toBe(true);
    expect(paneLayout.classList.contains('hidden')).toBe(true);

    tabLayout.click();

    expect(tabLayout.classList.contains('active')).toBe(true);
    expect(tabLayout.getAttribute('aria-selected')).toBe('true');
    expect(paneLayout.classList.contains('hidden')).toBe(false);
    expect(paneOpt.classList.contains('hidden')).toBe(true);
  });

  it('supports keyboard navigation across tabs via Arrow keys, Home and End', () => {
    const tabColors = document.querySelector('#tab-btn-colors');
    const tabLayout = document.querySelector('#tab-btn-layout');
    const tabOpt = document.querySelector('#tab-btn-optimization');
    const paneOpt = document.querySelector('#tab-pane-optimization');
    const paneColors = document.querySelector('#tab-pane-colors');

    tabColors.focus();
    document.dispatchEvent(new window.KeyboardEvent('keydown', { key: 'ArrowRight', bubbles: true }));

    expect(tabLayout.classList.contains('active')).toBe(true);
    expect(tabLayout.getAttribute('aria-selected')).toBe('true');

    document.dispatchEvent(new window.KeyboardEvent('keydown', { key: 'ArrowRight', bubbles: true }));

    expect(tabOpt.classList.contains('active')).toBe(true);
    expect(tabOpt.getAttribute('aria-selected')).toBe('true');
    expect(paneOpt.classList.contains('hidden')).toBe(false);

    document.dispatchEvent(new window.KeyboardEvent('keydown', { key: 'Home', bubbles: true }));

    expect(tabColors.classList.contains('active')).toBe(true);
    expect(paneColors.classList.contains('hidden')).toBe(false);

    document.dispatchEvent(new window.KeyboardEvent('keydown', { key: 'End', bubbles: true }));

    expect(tabOpt.classList.contains('active')).toBe(true);
    expect(paneOpt.classList.contains('hidden')).toBe(false);
  });

  it('sets community position cookie and updates aria-pressed states', () => {
    const sideBtn = document.querySelector('button[data-community-position="side"]');
    const bottomBtn = document.querySelector('button[data-community-position="bottom"]');

    expect(sideBtn.getAttribute('aria-pressed')).toBe('true');
    expect(bottomBtn.getAttribute('aria-pressed')).toBe('false');

    window.ThemeManager.applyCommunityPosition('bottom', { skipReload: true });

    expect(bottomBtn.getAttribute('aria-pressed')).toBe('true');
    expect(sideBtn.getAttribute('aria-pressed')).toBe('false');
    expect(window.ThemeManager.getState().communityPosition).toBe('bottom');
    expect(document.cookie).toContain('community_layout_position=bottom');

    window.ThemeManager.applyCommunityPosition('side', { skipReload: true });

    expect(sideBtn.getAttribute('aria-pressed')).toBe('true');
    expect(bottomBtn.getAttribute('aria-pressed')).toBe('false');
    expect(window.ThemeManager.getState().communityPosition).toBe('side');
    expect(document.cookie).toContain('community_layout_position=side');
  });

  it('resets community position to side and restores colors tab on reset click', () => {
    window.ThemeManager.applyCommunityPosition('bottom', { skipReload: true });
    expect(window.ThemeManager.getState().communityPosition).toBe('bottom');

    const tabOpt = document.querySelector('#tab-btn-optimization');
    tabOpt.click();
    expect(tabOpt.classList.contains('active')).toBe(true);

    const resetBtn = document.querySelector('button[data-theme-reset]');
    resetBtn.click();

    expect(window.ThemeManager.getState().communityPosition).toBe('side');
    const sideBtn = document.querySelector('button[data-community-position="side"]');
    const bottomBtn = document.querySelector('button[data-community-position="bottom"]');
    expect(sideBtn.getAttribute('aria-pressed')).toBe('true');
    expect(bottomBtn.getAttribute('aria-pressed')).toBe('false');

    const tabColors = document.querySelector('#tab-btn-colors');
    expect(tabColors.classList.contains('active')).toBe(true);
  });
});
