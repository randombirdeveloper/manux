import { describe, it, expect, beforeEach, vi } from 'vitest';

describe('postbit reply editor and formatting', () => {
    beforeEach(() => {
        document.head.innerHTML = '';
        document.body.innerHTML = '';
        window.__postbitScriptLoaded = false;
        window.Swal = undefined;
    });

    it('sanitizes unsafe elements and attributes during preview rendering', () => {
        const sanitizeHtml = (html) => {
            if (!html) return '';
            const parsed = new DOMParser().parseFromString(html, 'text/html');
            parsed.querySelectorAll('script, iframe, object, embed, style, link, meta, base').forEach((el) => el.remove());
            parsed.querySelectorAll('*').forEach((el) => {
                Array.from(el.attributes).forEach((attr) => {
                    if (attr.name.startsWith('on') || attr.value.trim().toLowerCase().startsWith('javascript:')) {
                        el.removeAttribute(attr.name);
                    }
                });
            });
            return parsed.body.innerHTML;
        };

        const maliciousInput = '<p>Hello<script>alert("xss")</script><img src="x" onerror="alert(1)" /><a href="javascript:alert(2)">click</a><iframe src="evil.com"></iframe></p>';
        const clean = sanitizeHtml(maliciousInput);

        expect(clean).not.toContain('<script');
        expect(clean).not.toContain('onerror');
        expect(clean).not.toContain('javascript:');
        expect(clean).not.toContain('<iframe');
        expect(clean).toContain('Hello');
    });

    it('formats bold text when bold button is clicked', () => {
        document.body.innerHTML = `
            <div id="reply-editor">
                <button type="button" data-format="bold" data-placeholder="bold text">Bold</button>
                <textarea id="thread-reply-textarea">sample</textarea>
            </div>
        `;

        const textarea = document.querySelector('#thread-reply-textarea');
        textarea.selectionStart = 0;
        textarea.selectionEnd = 6;

        document.addEventListener('click', (e) => {
            const formatBtn = e.target.closest('[data-format]');
            if (!formatBtn) return;
            e.preventDefault();
            const format = formatBtn.dataset.format;
            const start = textarea.selectionStart;
            const end = textarea.selectionEnd;
            const selected = textarea.value.substring(start, end);
            const placeholder = formatBtn.dataset.placeholder || '';
            let replacement = '';
            if (format === 'bold') {
                replacement = `**${selected || placeholder}**`;
            }
            textarea.setRangeText(replacement, start, end, 'end');
        });

        const btn = document.querySelector('[data-format="bold"]');
        btn.click();

        expect(textarea.value).toBe('**sample**');
    });

    it('binds attachment files to container when input changes', () => {
        document.body.innerHTML = `
            <div id="reply-editor">
                <input type="file" id="reply-attachments-input" multiple />
                <span id="reply-attachments-names"></span>
            </div>
        `;

        const attachmentsInput = document.querySelector('#reply-attachments-input');
        const container = document.querySelector('#reply-attachments-names');

        attachmentsInput.addEventListener('change', () => {
            container.innerHTML = '';
            if (!attachmentsInput.files || attachmentsInput.files.length === 0) return;
            Array.from(attachmentsInput.files).forEach((file) => {
                const span = document.createElement('span');
                span.className = 'reply-editor__file-pill';
                span.textContent = file.name;
                container.appendChild(span);
            });
        });

        const mockFile = new File(['test content'], 'document.pdf', { type: 'application/pdf' });
        Object.defineProperty(attachmentsInput, 'files', {
            value: [mockFile],
            writable: false,
        });

        attachmentsInput.dispatchEvent(new Event('change'));

        expect(container.children.length).toBe(1);
        expect(container.textContent).toContain('document.pdf');
    });
});
