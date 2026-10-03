import { describe, it, expect, beforeEach, vi } from 'vitest';
import fs from 'fs';
import path from 'path';

describe('postbit permalink click handler', () => {
    beforeEach(() => {
        window.HTMLElement.prototype.scrollIntoView = vi.fn();
        document.head.innerHTML = '<meta name="csrf-token" content="test-csrf-token">';
        document.body.innerHTML = `
            <div id="post-10" data-post-id="10" class="postbit">
                <div class="postbit__header">
                    <div class="postbit__header-actions">
                        <span class="postbit__number">#1</span>
                        <a href="#post-10"
                           class="postbit__permalink"
                           data-action="copy-permalink"
                           data-post-id="10"
                           data-copied-msg="Bağlantı panoya kopyalandı!"
                           role="button">
                            <i class="fa-solid fa-link text-xs"></i>
                        </a>
                    </div>
                </div>
            </div>
            <div data-swal-config data-swal-copied-msg="Bağlantı panoya kopyalandı!"></div>
        `;

        global.Swal = {
            fire: vi.fn(),
        };

        Object.assign(navigator, {
            clipboard: {
                writeText: vi.fn().mockResolvedValue(undefined),
            },
        });

        const scriptContent = fs.readFileSync(
            path.resolve(__dirname, '../../themes/default/assets/js/postbit-actions.js'),
            'utf-8'
        );
        new Function(scriptContent)();
    });

    it('copies permalink url to clipboard and shows toast on click', async () => {
        const linkBtn = document.querySelector('.postbit__permalink');
        expect(linkBtn).not.toBeNull();

        linkBtn.click();
        await new Promise((resolve) => setTimeout(resolve, 20));

        expect(navigator.clipboard.writeText).toHaveBeenCalledTimes(1);
        const calledUrl = navigator.clipboard.writeText.mock.calls[0][0];
        expect(calledUrl).toContain('#post-10');

        expect(global.Swal.fire).toHaveBeenCalledWith(
            expect.objectContaining({
                icon: 'success',
                title: 'Bağlantı panoya kopyalandı!',
                toast: true,
            })
        );

        const postEl = document.getElementById('post-10');
        expect(postEl.classList.contains('postbit--highlighted')).toBe(true);
        expect(window.HTMLElement.prototype.scrollIntoView).toHaveBeenCalled();
    });

    it('falls back to execCommand when navigator.clipboard is unavailable', async () => {
        const originalClipboard = navigator.clipboard;
        delete navigator.clipboard;
        document.execCommand = vi.fn();

        const linkBtn = document.querySelector('[data-action="copy-permalink"]');
        linkBtn.click();
        await new Promise((resolve) => setTimeout(resolve, 20));

        expect(document.execCommand).toHaveBeenCalledWith('copy');
        expect(global.Swal.fire).toHaveBeenCalledWith(
            expect.objectContaining({
                icon: 'success',
                title: 'Bağlantı panoya kopyalandı!',
                toast: true,
            })
        );

        navigator.clipboard = originalClipboard;
    });
});
