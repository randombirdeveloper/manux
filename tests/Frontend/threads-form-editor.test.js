import { describe, it, expect, beforeEach, vi } from 'vitest';
import fs from 'fs';
import path from 'path';

describe('ThreadsForm with RichEditor Integration', () => {
    let scriptCode;

    beforeEach(() => {
        document.body.innerHTML = '';
        if (!scriptCode) {
            const scriptPath = path.resolve(__dirname, '../../themes/default/assets/js/threads-form.js');
            scriptCode = fs.readFileSync(scriptPath, 'utf8');
        }
        const fn = new Function(scriptCode);
        fn();
    });

    it('initializes threads form without wiping initial textarea content', () => {
        document.body.innerHTML = `
            <div class="thread-composer">
                <form id="threadForm">
                    <input type="text" id="inputTitle" value="My Thread Title">
                    <select id="selectCategory">
                        <option value="1" selected>General</option>
                    </select>
                    <select id="selectPrefix">
                        <option value="">No Prefix</option>
                        <option value="2" selected>News</option>
                    </select>
                    <input type="checkbox" id="togglePinned" checked>
                    <input type="checkbox" id="toggleLocked">
                    <input type="checkbox" id="toggleAdult">
                    <div class="rich-editor-container" data-rich-editor="true">
                        <textarea id="inputContent" name="content">Pre-existing valuable content</textarea>
                    </div>
                    <button type="button" id="btnTogglePreview">Preview</button>
                </form>
                <div id="threadPreviewPanel" class="hidden">
                    <h2 id="previewTitle"></h2>
                    <span id="previewCategoryText"></span>
                    <span id="previewPrefixBadge" class="hidden"><span id="previewPrefixText"></span></span>
                    <span id="previewPinnedBadge" class="hidden">Pinned</span>
                    <span id="previewLockedBadge" class="hidden">Locked</span>
                    <span id="previewAdultBadge" class="hidden">+18</span>
                    <div id="previewContent"></div>
                </div>
            </div>
        `;

        window.initThreadsForm(document);

        const textarea = document.querySelector('#inputContent');
        expect(textarea.value).toBe('Pre-existing valuable content');

        const btnPreview = document.querySelector('#btnTogglePreview');
        const previewPanel = document.querySelector('#threadPreviewPanel');
        const previewTitle = document.querySelector('#previewTitle');
        const previewCat = document.querySelector('#previewCategoryText');
        const previewContent = document.querySelector('#previewContent');
        const previewPinned = document.querySelector('#previewPinnedBadge');

        btnPreview.click();
        expect(previewPanel.classList.contains('hidden')).toBe(false);
        expect(previewTitle.textContent).toBe('My Thread Title');
        expect(previewCat.textContent).toBe('General');
        expect(previewPinned.classList.contains('hidden')).toBe(false);
        expect(previewContent.textContent).toBe('Pre-existing valuable content');
    });

    it('updates preview card on rich-editor:change event', () => {
        document.body.innerHTML = `
            <div class="thread-composer">
                <form id="threadForm">
                    <input type="text" id="inputTitle" value="Title">
                    <div class="rich-editor-container" data-rich-editor="true">
                        <textarea id="inputContent" name="content">Initial</textarea>
                    </div>
                    <button type="button" id="btnTogglePreview">Preview</button>
                </form>
                <div id="threadPreviewPanel">
                    <div id="previewContent">Initial</div>
                </div>
            </div>
        `;

        window.initThreadsForm(document);

        const form = document.querySelector('#threadForm');
        const textarea = document.querySelector('#inputContent');
        const previewContent = document.querySelector('#previewContent');

        textarea.value = 'Updated via RichEditor';
        form.dispatchEvent(new CustomEvent('rich-editor:change', { bubbles: true }));

        expect(previewContent.textContent).toBe('Updated via RichEditor');
    });
});
