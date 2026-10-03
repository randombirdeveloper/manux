import { describe, it, expect, beforeEach } from 'vitest';

describe('head-support contract and stylesheet swapping', () => {
    beforeEach(() => {
        document.head.innerHTML = '';
        document.body.innerHTML = '';
    });

    it('validates head-support attributes and preserved script tags', () => {
        document.head.setAttribute('hx-head', 'merge');
        document.body.setAttribute('hx-boost', 'true');
        document.body.setAttribute('hx-ext', 'head-support');

        expect(document.head.getAttribute('hx-head')).toBe('merge');
        expect(document.body.getAttribute('hx-boost')).toBe('true');
        expect(document.body.getAttribute('hx-ext')).toContain('head-support');

        const htmxScript = document.createElement('script');
        htmxScript.id = 'script-htmx';
        htmxScript.setAttribute('hx-preserve', 'true');
        document.head.appendChild(htmxScript);

        const headSupportScript = document.createElement('script');
        headSupportScript.id = 'script-htmx_ext_head_support';
        headSupportScript.setAttribute('hx-preserve', 'true');
        document.head.appendChild(headSupportScript);

        expect(document.getElementById('script-htmx')?.getAttribute('hx-preserve')).toBe('true');
        expect(document.getElementById('script-htmx_ext_head_support')?.getAttribute('hx-preserve')).toBe('true');
    });

    it('simulates stylesheet merging and prevents duplicate core stylesheets', () => {
        const coreStyle = document.createElement('link');
        coreStyle.rel = 'stylesheet';
        coreStyle.id = 'style-theme_core';
        coreStyle.href = '/themes/default/assets/css/style.css';
        document.head.appendChild(coreStyle);

        const profileStyle = document.createElement('link');
        profileStyle.rel = 'stylesheet';
        profileStyle.id = 'style-profile_css';
        profileStyle.href = '/themes/default/assets/css/profile.css';
        document.head.appendChild(profileStyle);

        expect(document.querySelectorAll('#style-theme_core').length).toBe(1);
        expect(document.querySelectorAll('#style-profile_css').length).toBe(1);

        const newPageStyles = [
            { id: 'style-theme_core', href: '/themes/default/assets/css/style.css' },
            { id: 'style-messages_css', href: '/themes/default/assets/css/pages/messages.css' },
        ];

        const existingStyleIds = new Set(
            Array.from(document.querySelectorAll('link[rel="stylesheet"][id]')).map((el) => el.id)
        );
        const newStyleIds = new Set(newPageStyles.map((s) => s.id));

        existingStyleIds.forEach((id) => {
            if (id !== 'style-theme_core' && !newStyleIds.has(id)) {
                document.getElementById(id)?.remove();
            }
        });

        newPageStyles.forEach((s) => {
            if (!document.getElementById(s.id)) {
                const link = document.createElement('link');
                link.rel = 'stylesheet';
                link.id = s.id;
                link.href = s.href;
                document.head.appendChild(link);
            }
        });

        expect(document.querySelectorAll('#style-theme_core').length).toBe(1);
        expect(document.getElementById('style-profile_css')).toBeNull();
        expect(document.getElementById('style-messages_css')).not.toBeNull();
    });
});
