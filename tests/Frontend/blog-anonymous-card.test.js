import { describe, it, expect, beforeEach } from 'vitest';
import fs from 'fs';
import path from 'path';
import { initBlogComments } from '../../themes/default/assets/js/blog-comments.js';

describe('Blog Anonymous Comment Card', () => {
    const cssPath = path.resolve(__dirname, '../../themes/default/assets/css/blog/comments/form-and-toolbar.css');
    const cssContent = fs.readFileSync(cssPath, 'utf8');

    beforeEach(() => {
        document.body.innerHTML = `
            <form action="/api/v1/blog/1/comments" method="POST" data-blog-comment-form="true">
                <div id="blog-guest-fields">
                    <input type="text" name="guest_name" id="guest_name" required />
                    <input type="email" name="guest_email" id="guest_email" required />
                </div>

                <div class="blog-form-group blog-form-group--anonymous">
                    <label class="blog-anon-card" for="is_anonymous">
                        <input type="checkbox" name="is_anonymous" id="is_anonymous" value="1" class="blog-anon-card__input sr-only" aria-describedby="is_anonymous_help" />
                        <span class="blog-anon-card__icon" aria-hidden="true">
                            <i class="fa-solid fa-user-secret"></i>
                        </span>
                        <span class="blog-anon-card__content">
                            <span class="blog-anon-card__title">Anonim olarak yorum yap</span>
                            <small id="is_anonymous_help" class="blog-anon-card__desc blog-form-help">Adınız ve profiliniz gizlenecektir.</small>
                        </span>
                        <span class="blog-anon-card__indicator" aria-hidden="true">
                            <i class="fa-solid fa-check blog-anon-card__check"></i>
                        </span>
                    </label>
                </div>

                <textarea name="content" id="comment-content" required>Harika bir yazi!</textarea>
                <button type="submit">Gonder</button>
            </form>
        `;
    });

    it('has accessible DOM structure with aria-describedby linking checkbox to help text', () => {
        const checkbox = document.querySelector('#is_anonymous');
        const label = document.querySelector('.blog-anon-card');
        const helpText = document.querySelector('#is_anonymous_help');
        const icon = label.querySelector('.blog-anon-card__icon');
        const indicator = label.querySelector('.blog-anon-card__indicator');

        expect(checkbox).not.toBeNull();
        expect(checkbox.getAttribute('name')).toBe('is_anonymous');
        expect(checkbox.getAttribute('value')).toBe('1');
        expect(checkbox.getAttribute('aria-describedby')).toBe('is_anonymous_help');
        expect(helpText).not.toBeNull();
        expect(helpText.id).toBe('is_anonymous_help');

        expect(label.getAttribute('for')).toBe('is_anonymous');
        expect(icon.getAttribute('aria-hidden')).toBe('true');
        expect(indicator.getAttribute('aria-hidden')).toBe('true');
    });

    it('toggles checkbox state when clicking anywhere on the card or its inner elements', () => {
        initBlogComments(document);

        const checkbox = document.querySelector('#is_anonymous');
        const card = document.querySelector('.blog-anon-card');
        const icon = document.querySelector('.blog-anon-card__icon');
        const desc = document.querySelector('#is_anonymous_help');
        const indicator = document.querySelector('.blog-anon-card__indicator');

        expect(checkbox.checked).toBe(false);

        // Clicking the card label toggles
        card.click();
        expect(checkbox.checked).toBe(true);

        // Clicking icon toggles back
        icon.click();
        expect(checkbox.checked).toBe(false);

        // Clicking description toggles
        desc.click();
        expect(checkbox.checked).toBe(true);

        // Clicking indicator toggles back
        indicator.click();
        expect(checkbox.checked).toBe(false);
    });

    it('manages guest fields visibility when anonymous card is toggled', () => {
        initBlogComments(document);

        const checkbox = document.querySelector('#is_anonymous');
        const guestFields = document.querySelector('#blog-guest-fields');
        const nameInput = document.querySelector('#guest_name');
        const emailInput = document.querySelector('#guest_email');

        expect(guestFields.style.display).toBe('');
        expect(nameInput.disabled).toBe(false);
        expect(nameInput.hasAttribute('required')).toBe(true);

        // Toggle anonymous ON
        checkbox.checked = true;
        checkbox.dispatchEvent(new Event('change', { bubbles: true }));

        expect(guestFields.style.display).toBe('none');
        expect(nameInput.disabled).toBe(true);
        expect(emailInput.disabled).toBe(true);
        expect(nameInput.hasAttribute('required')).toBe(false);

        // Toggle anonymous OFF
        checkbox.checked = false;
        checkbox.dispatchEvent(new Event('change', { bubbles: true }));

        expect(guestFields.style.display).toBe('');
        expect(nameInput.disabled).toBe(false);
        expect(emailInput.disabled).toBe(false);
        expect(nameInput.getAttribute('required')).toBe('required');
    });

    it('includes is_anonymous=1 in form data only when card is selected', () => {
        const form = document.querySelector('form');
        const checkbox = document.querySelector('#is_anonymous');

        // When unchecked
        checkbox.checked = false;
        let formData = new FormData(form);
        expect(formData.get('is_anonymous')).toBeNull();

        // When checked
        checkbox.checked = true;
        formData = new FormData(form);
        expect(formData.get('is_anonymous')).toBe('1');
    });

    it('includes all required CSS card rules and states in form-and-toolbar.css', () => {
        // Base card styling
        expect(cssContent).toContain('.blog-anon-card {');
        expect(cssContent).toContain('var(--color-surface-elevated)');
        expect(cssContent).toContain('var(--color-border)');
        expect(cssContent).toContain('var(--shadow-sm');

        // Hover state
        expect(cssContent).toMatch(/\.blog-anon-card:hover\s*\{[^}]*border-color:\s*var\(--brand-border\)/);
        expect(cssContent).toMatch(/\.blog-anon-card:hover\s*\{[^}]*transform:\s*translateY\(-1px\)/);

        // Checked state
        expect(cssContent).toContain('.blog-anon-card:has(.blog-anon-card__input:checked)');
        expect(cssContent).toContain('var(--brand-muted-bg)');
        expect(cssContent).toContain('var(--color-primary)');

        // Keyboard focus
        expect(cssContent).toContain('.blog-anon-card:has(.blog-anon-card__input:focus-visible)');
        expect(cssContent).toMatch(/outline:\s*2px solid var\(--color-primary\)/);

        // Reduced motion
        expect(cssContent).toContain('@media (prefers-reduced-motion: reduce)');
        expect(cssContent).toContain('transition: none !important');
        expect(cssContent).toContain('transform: none !important');

        // Mobile responsiveness
        expect(cssContent).toContain('@media (max-width: 480px)');
    });
});
