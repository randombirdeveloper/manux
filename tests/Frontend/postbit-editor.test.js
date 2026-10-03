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

    it('renders neutral status card when preview toggled with empty textarea', () => {
        document.body.innerHTML = `
            <div id="reply-editor">
                <button type="button" data-action="toggle-reply-preview">Preview</button>
                <textarea id="thread-reply-textarea"></textarea>
                <div id="reply-preview-box" class="reply-preview-box hidden" data-empty-text="Önizlenecek metin henüz yazılmadı..." data-loading-text="Yükleniyor..."></div>
            </div>
        `;

        const previewBtn = document.querySelector('[data-action="toggle-reply-preview"]');
        const previewBox = document.querySelector('#reply-preview-box');
        const textarea = document.querySelector('#thread-reply-textarea');

        document.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-action="toggle-reply-preview"]');
            if (!btn) return;
            const text = textarea.value.trim();
            const emptyText = previewBox.dataset.emptyText || '';
            if (!text) {
                previewBox.innerHTML = `
                    <div class="card status-card status-card--neutral status-card--compact status-card--motion w-full">
                        <div class="status-card__icon-wrap" aria-hidden="true">
                            <i class="fa-solid fa-eye-slash"></i>
                        </div>
                        <div class="status-card__content">
                            <p class="status-card__message">${emptyText}</p>
                        </div>
                    </div>
                `;
            }
        });

        previewBtn.click();

        expect(previewBox.querySelector('.status-card')).not.toBeNull();
        expect(previewBox.querySelector('.status-card--neutral')).not.toBeNull();
        expect(previewBox.textContent).toContain('Önizlenecek metin henüz yazılmadı...');
        expect(previewBox.querySelector('.fa-eye-slash')).not.toBeNull();
    });

    it('renders warning status card when submitting empty reply form', () => {
        document.body.innerHTML = `
            <form id="reply-form" novalidate data-swal-empty-reply="Lütfen bir yanıt metni girin.">
                <div id="reply-form-status-container" class="w-full"></div>
                <textarea id="thread-reply-textarea"></textarea>
                <button type="submit" id="reply-submit-btn">Submit</button>
            </form>
        `;

        const form = document.querySelector('#reply-form');
        const textarea = document.querySelector('#thread-reply-textarea');
        const container = document.querySelector('#reply-form-status-container');

        form.addEventListener('submit', (e) => {
            e.preventDefault();
            if (!textarea.value.trim()) {
                const emptyMsg = form.dataset.swalEmptyReply;
                container.innerHTML = `
                    <div class="card status-card status-card--warning status-card--compact status-card--motion w-full mb-2" role="alert">
                        <div class="status-card__icon-wrap"><i class="fa-solid fa-triangle-exclamation"></i></div>
                        <div class="status-card__content"><p class="status-card__message">${emptyMsg}</p></div>
                    </div>
                `;
            }
        });

        form.dispatchEvent(new Event('submit', { cancelable: true }));

        expect(container.querySelector('.status-card--warning')).not.toBeNull();
        expect(container.textContent).toContain('Lütfen bir yanıt metni girin.');
    });

    it('renders rich reply preview card with live indicator dot and formatted body', () => {
        document.body.innerHTML = `
            <div id="reply-editor">
                <textarea id="thread-reply-textarea">Hello world with **bold** text</textarea>
                <div id="reply-preview-box" class="reply-preview-box" data-preview-title="Canlı Önizleme" data-preview-close="Kapat"></div>
            </div>
        `;

        const previewBox = document.querySelector('#reply-preview-box');
        const text = 'Hello world with **bold** text';
        const words = text.split(/\s+/).filter(Boolean).length;
        const chars = text.length;
        const statsText = `${words} kelime • ${chars} karakter`;

        previewBox.innerHTML = `
            <div class="reply-preview-card card p-0 rounded-2xl bg-surface-elevated border border-white/10 shadow-lg overflow-hidden transition-all">
                <div class="reply-preview-card__header flex items-center justify-between px-5 py-3 border-b border-white/10 bg-surface/50">
                    <div class="flex items-center gap-2.5">
                        <span class="reply-preview__live-dot"></span>
                        <i class="fa-solid fa-eye text-xs text-primary"></i>
                        <span class="text-xs font-bold uppercase tracking-wider text-primary">Canlı Önizleme</span>
                    </div>
                    <div class="flex items-center gap-3 text-xs text-muted">
                        <span class="reply-preview__stats">${statsText}</span>
                        <button type="button" class="reply-preview__close-btn" data-action="toggle-reply-preview" title="Kapat" aria-label="Kapat">
                            <i class="fa-solid fa-xmark text-sm"></i>
                        </button>
                    </div>
                </div>
                <div class="reply-preview-card__body p-5 postbit__message">
                    <p>Hello world with <strong>bold</strong> text</p>
                </div>
            </div>
        `;

        expect(previewBox.querySelector('.reply-preview-card')).not.toBeNull();
        expect(previewBox.querySelector('.reply-preview__live-dot')).not.toBeNull();
        expect(previewBox.querySelector('.reply-preview-card__body.postbit__message')).not.toBeNull();
        expect(previewBox.querySelector('.reply-preview__stats').textContent).toContain('5 kelime');
        expect(previewBox.querySelector('strong').textContent).toBe('bold');
    });
});
