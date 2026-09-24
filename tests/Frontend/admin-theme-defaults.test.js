import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { JSDOM, VirtualConsole } from 'jsdom';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';

describe('Admin Theme Defaults Live Preview and Form', () => {
    const scriptSource = readFileSync(
        resolve(__dirname, '../../themes/default/assets/js/admin-theme-edit.js'),
        'utf8'
    );

    let dom;
    let window;
    let document;

    const createEnvironment = () => {
        const html = `
            <!doctype html>
            <html>
            <head></head>
            <body>
                <form id="theme-defaults-form">
                    <input type="radio" name="mode" value="dark" checked />
                    <input type="radio" name="mode" value="ocean" />
                    <input type="radio" name="mode" value="light" />
                    <input type="radio" name="mode" value="midnight" />

                    <button type="button" class="color-mode-tab-btn" data-mode="dark">Dark</button>
                    <button type="button" class="color-mode-tab-btn" data-mode="ocean">Ocean</button>
                    <button type="button" class="color-mode-tab-btn" data-mode="light">Light</button>
                    <button type="button" class="color-mode-tab-btn" data-mode="midnight">Midnight</button>

                    <input type="radio" name="accent" value="crimson" checked />
                    <input type="radio" name="accent" value="emerald" />
                    <input type="radio" name="accent" value="custom" id="accent-radio-custom" />

                    <div id="custom-hex-wrap" class="hidden">
                        <input type="color" id="custom-hex-picker" value="#9333ea" />
                        <input type="text" id="custom-hex-text" value="#9333ea" />
                        <span id="custom-accent-swatch"></span>
                    </div>

                    <div id="mode-colors-dark" class="mode-color-pane">
                        <input type="text" name="mode_colors[dark][--color-bg]" value="#0D1016" id="input-dark-bg" />
                        <input type="text" name="mode_colors[dark][--color-surface]" value="#151A23" id="input-dark-surface" />
                        <input type="text" name="mode_colors[dark][--color-surface-elevated]" value="#1C2330" />
                        <input type="text" name="mode_colors[dark][--color-border]" value="#2B3443" />
                        <input type="text" name="mode_colors[dark][--color-text]" value="#F1F5F9" />
                        <input type="text" name="mode_colors[dark][--color-text-muted]" value="#A8B3C5" />
                        <input type="color" class="token-color-picker" data-target="input-dark-bg" value="#0D1016" />
                    </div>

                    <div id="mode-colors-ocean" class="mode-color-pane hidden">
                        <input type="text" name="mode_colors[ocean][--color-bg]" value="#090e1a" />
                        <input type="text" name="mode_colors[ocean][--color-surface]" value="#0f172a" />
                        <input type="text" name="mode_colors[ocean][--color-surface-elevated]" value="#131d33" />
                        <input type="text" name="mode_colors[ocean][--color-border]" value="#1e293b" />
                        <input type="text" name="mode_colors[ocean][--color-text]" value="#f1f5f9" />
                        <input type="text" name="mode_colors[ocean][--color-text-muted]" value="#94a3b8" />
                    </div>

                    <div id="theme-live-preview-box">
                        <div id="preview-card">
                            <div id="preview-avatar"></div>
                            <h4 id="preview-title">Title</h4>
                            <span id="preview-subtitle">Subtitle</span>
                            <p id="preview-paragraph">Text</p>
                            <div id="preview-input-wrap"></div>
                            <button id="preview-btn-primary" type="button">Primary</button>
                            <button id="preview-btn-outline" type="button">Outline</button>
                        </div>
                    </div>
                </form>
            </body>
            </html>
        `;

        const virtualConsole = new VirtualConsole();
        virtualConsole.sendTo(console, { omitJSDOMErrors: true });

        dom = new JSDOM(html, {
            url: 'https://forum.example.test',
            runScripts: 'outside-only',
            virtualConsole,
        });

        window = dom.window;
        document = window.document;

        window.eval(scriptSource);
        document.dispatchEvent(new window.Event('DOMContentLoaded'));
    };

    beforeEach(() => {
        createEnvironment();
    });

    afterEach(() => {
        vi.restoreAllMocks();
    });

    it('updates live preview colors on accent change', () => {
        const previewBtn = document.getElementById('preview-btn-primary');
        expect(previewBtn.style.backgroundColor).toBe('rgb(217, 20, 56)');

        const emeraldRadio = document.querySelector('input[name="accent"][value="emerald"]');
        emeraldRadio.checked = true;
        emeraldRadio.dispatchEvent(new window.Event('change', { bubbles: true }));

        expect(previewBtn.style.backgroundColor).toBe('rgb(5, 150, 105)');
    });

    it('shows custom hex wrapper when custom accent is chosen and updates preview', () => {
        const customRadio = document.getElementById('accent-radio-custom');
        const customWrap = document.getElementById('custom-hex-wrap');
        const previewBtn = document.getElementById('preview-btn-primary');

        expect(customWrap.classList.contains('hidden')).toBe(true);

        customRadio.checked = true;
        customRadio.dispatchEvent(new window.Event('change', { bubbles: true }));

        expect(customWrap.classList.contains('hidden')).toBe(false);
        expect(previewBtn.style.backgroundColor).toBe('rgb(147, 51, 234)');
    });

    it('switches mode tab and displays corresponding pane', () => {
        const oceanRadio = document.querySelector('input[name="mode"][value="ocean"]');
        const darkPane = document.getElementById('mode-colors-dark');
        const oceanPane = document.getElementById('mode-colors-ocean');

        expect(oceanPane.classList.contains('hidden')).toBe(true);

        oceanRadio.checked = true;
        oceanRadio.dispatchEvent(new window.Event('change', { bubbles: true }));

        expect(oceanPane.classList.contains('hidden')).toBe(false);
        expect(darkPane.classList.contains('hidden')).toBe(true);
    });

    it('updates preview background immediately when color picker changes', () => {
        const picker = document.querySelector('.token-color-picker');
        const previewBox = document.getElementById('theme-live-preview-box');

        picker.value = '#112233';
        picker.dispatchEvent(new window.Event('input', { bubbles: true }));

        expect(previewBox.style.backgroundColor).toBe('rgb(17, 34, 51)');
    });
});
