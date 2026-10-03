import { describe, it, expect, beforeEach, vi } from 'vitest';
import fs from 'fs';
import path from 'path';

describe('Thread Responsive Layout and Quote Integration', () => {
    const rawActionsScript = fs.readFileSync(
        path.resolve(__dirname, '../../themes/default/assets/js/postbit-actions.js'),
        'utf-8'
    );

    beforeEach(() => {
        document.body.innerHTML = `
            <div id="reply-editor" class="card">
                <textarea id="thread-reply-textarea" name="content"></textarea>
            </div>
            <div class="postbit" id="post-500">
                <div class="postbit__actions-bar">
                    <button type="button"
                            data-action="quote"
                            data-author="Alex"
                            data-content="Hello World">Quote</button>
                </div>
            </div>
        `;

        Element.prototype.scrollIntoView = vi.fn();

        new Function(rawActionsScript)();
    });

    it('appends quote without overwriting existing draft in reply textarea', () => {
        const textarea = document.querySelector('#thread-reply-textarea');
        textarea.value = 'Existing draft text';

        let inputEventFired = false;
        textarea.addEventListener('input', () => {
            inputEventFired = true;
        });

        const quoteBtn = document.querySelector('[data-action="quote"]');
        quoteBtn.click();

        expect(textarea.value).toContain('Existing draft text');
        expect(textarea.value).toContain('> **Alex:**');
        expect(textarea.value).toContain('> Hello World');
        expect(inputEventFired).toBe(true);
        expect(Element.prototype.scrollIntoView).toHaveBeenCalled();
    });

    it('sets initial quote when textarea is empty', () => {
        const textarea = document.querySelector('#thread-reply-textarea');
        textarea.value = '';

        const quoteBtn = document.querySelector('[data-action="quote"]');
        quoteBtn.click();

        expect(textarea.value.startsWith('> **Alex:**\n> Hello World\n\n')).toBe(true);
    });
});
