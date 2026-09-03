(function () {
    'use strict';

    const AdminUtils = {
        escapeHtml(str) {
            if (str === null || str === undefined) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        },

        interpolate(template, values) {
            return Object.entries(values || {}).reduce(
                (result, [key, value]) => result.replaceAll(`:${key}`, String(value)),
                template || ''
            );
        },

        safeInternalUrl(value) {
            try {
                const parsed = new URL(String(value || ''), window.location.origin);
                return parsed.origin === window.location.origin ? parsed.href : '';
            } catch {
                return '';
            }
        },

        debounce(fn, delay = 150) {
            let timer = null;
            return function (...args) {
                clearTimeout(timer);
                timer = setTimeout(() => fn.apply(this, args), delay);
            };
        },

        isSafeEditorUrl(value, allowDataImage = false) {
            try {
                if (allowDataImage && /^data:image\/(?:png|gif|jpeg|webp);base64,/i.test(value)) return true;
                const url = new URL(value, window.location.origin);
                return ['http:', 'https:', 'mailto:'].includes(url.protocol);
            } catch {
                return false;
            }
        },

        sanitizeEditorMarkup(markup) {
            const documentFragment = new DOMParser().parseFromString(String(markup || ''), 'text/html');
            const allowedTags = new Set(['A', 'B', 'BLOCKQUOTE', 'BR', 'CODE', 'DEL', 'EM', 'H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'I', 'IMG', 'LI', 'OL', 'P', 'PRE', 'S', 'SPAN', 'STRONG', 'U', 'UL']);
            Array.from(documentFragment.body.querySelectorAll('*')).reverse().forEach(element => {
                if (!allowedTags.has(element.tagName)) {
                    element.replaceWith(...Array.from(element.childNodes));
                    return;
                }
                const href = element.getAttribute('href');
                const src = element.getAttribute('src');
                Array.from(element.attributes).forEach(attribute => element.removeAttribute(attribute.name));
                if (element.tagName === 'A') {
                    if (href && AdminUtils.isSafeEditorUrl(href, false)) {
                        element.setAttribute('href', href);
                        element.setAttribute('rel', 'noopener noreferrer');
                    } else {
                        element.removeAttribute('href');
                    }
                }
                if (element.tagName === 'IMG') {
                    if (src && AdminUtils.isSafeEditorUrl(src, true)) {
                        element.setAttribute('src', src);
                        element.setAttribute('alt', '');
                    } else {
                        element.remove();
                    }
                }
            });
            return documentFragment.body.innerHTML;
        }
    };

    window.AdminUtils = AdminUtils;
    if (typeof module !== 'undefined' && module.exports) {
        module.exports = AdminUtils;
    }
})();
