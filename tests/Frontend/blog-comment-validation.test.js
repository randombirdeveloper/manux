import { describe, it, expect, beforeEach, vi, afterEach } from 'vitest';
import { initBlogComments } from '../../themes/default/assets/js/blog-comments.js';

describe('Blog Comment Form Validation & Status Cards', () => {
    let originalLocation;

    beforeEach(() => {
        originalLocation = window.location;
        delete window.location;
        window.location = { reload: vi.fn(), href: 'https://example.com/blog/test-post' };

        window.Swal = {
            fire: vi.fn().mockResolvedValue({ isConfirmed: true }),
        };

        document.body.innerHTML = `
            <form action="/api/v1/blog/1/comments" method="POST" data-blog-comment-form="true" novalidate data-no-inline-error
                  data-msg-required="Bu alan zorunludur."
                  data-msg-email="Gecerli bir e-posta adresi giriniz."
                  data-msg-min-length="Bu alan en az :min karakter olmalidir.">
                
                <div class="blog-comment-form-error hidden" data-form-error aria-live="assertive">
                    <div class="status-card status-card--danger">
                        <div class="status-card__message"></div>
                    </div>
                </div>

                <div id="blog-guest-fields">
                    <div class="blog-form-group">
                        <input type="text" name="guest_name" id="guest_name" required class="blog-form-input" />
                        <div class="blog-comment-field-error hidden" data-field-error="guest_name" id="err-guest_name">
                            <div class="status-card status-card--danger">
                                <div class="status-card__message"></div>
                            </div>
                        </div>
                    </div>
                    <div class="blog-form-group">
                        <input type="email" name="guest_email" id="guest_email" required class="blog-form-input" />
                        <div class="blog-comment-field-error hidden" data-field-error="guest_email" id="err-guest_email">
                            <div class="status-card status-card--danger">
                                <div class="status-card__message"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <input type="checkbox" name="is_anonymous" id="is_anonymous" value="1" />

                <div class="blog-form-group">
                    <textarea name="content" id="comment-content" required minlength="5" class="blog-form-textarea"></textarea>
                    <div class="blog-comment-field-error hidden" data-field-error="content" id="err-comment-content">
                        <div class="status-card status-card--danger">
                            <div class="status-card__message"></div>
                        </div>
                    </div>
                </div>

                <button type="submit" class="blog-btn blog-btn--primary">Submit</button>
            </form>
        `;
    });

    afterEach(() => {
        window.location = originalLocation;
        vi.restoreAllMocks();
    });

    it('blocks submission and shows status cards when required fields are empty without sending HTTP request', () => {
        global.fetch = vi.fn();
        initBlogComments(document);

        const form = document.querySelector('[data-blog-comment-form="true"]');
        form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));

        expect(global.fetch).not.toHaveBeenCalled();

        const nameErr = form.querySelector('[data-field-error="guest_name"]');
        const emailErr = form.querySelector('[data-field-error="guest_email"]');
        const contentErr = form.querySelector('[data-field-error="content"]');

        expect(nameErr.classList.contains('hidden')).toBe(false);
        expect(nameErr.querySelector('.status-card__message').textContent).toBe('Bu alan zorunludur.');

        expect(emailErr.classList.contains('hidden')).toBe(false);
        expect(emailErr.querySelector('.status-card__message').textContent).toBe('Bu alan zorunludur.');

        expect(contentErr.classList.contains('hidden')).toBe(false);
        expect(contentErr.querySelector('.status-card__message').textContent).toBe('Bu alan zorunludur.');

        const guestNameInput = form.querySelector('#guest_name');
        expect(guestNameInput.getAttribute('aria-invalid')).toBe('true');
        expect(guestNameInput.getAttribute('aria-describedby')).toBe('err-guest_name');
    });

    it('validates email format and minimum content length', () => {
        global.fetch = vi.fn();
        initBlogComments(document);

        const form = document.querySelector('[data-blog-comment-form="true"]');
        const nameInput = form.querySelector('#guest_name');
        const emailInput = form.querySelector('#guest_email');
        const contentInput = form.querySelector('#comment-content');

        nameInput.value = 'John Doe';
        emailInput.value = 'not-an-email';
        contentInput.value = 'abc';

        form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));

        expect(global.fetch).not.toHaveBeenCalled();

        const emailErr = form.querySelector('[data-field-error="guest_email"]');
        expect(emailErr.classList.contains('hidden')).toBe(false);
        expect(emailErr.querySelector('.status-card__message').textContent).toBe('Gecerli bir e-posta adresi giriniz.');

        const contentErr = form.querySelector('[data-field-error="content"]');
        expect(contentErr.classList.contains('hidden')).toBe(false);
        expect(contentErr.querySelector('.status-card__message').textContent).toBe('Bu alan en az 5 karakter olmalidir.');
    });

    it('clears error cards in realtime when user inputs valid content', () => {
        initBlogComments(document);

        const form = document.querySelector('[data-blog-comment-form="true"]');
        form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));

        const nameErr = form.querySelector('[data-field-error="guest_name"]');
        expect(nameErr.classList.contains('hidden')).toBe(false);

        const nameInput = form.querySelector('#guest_name');
        nameInput.value = 'John Doe';
        nameInput.dispatchEvent(new Event('input', { bubbles: true }));

        expect(nameErr.classList.contains('hidden')).toBe(true);
        expect(nameInput.hasAttribute('aria-invalid')).toBe(false);
    });

    it('clears guest field errors when anonymous comment is toggled', () => {
        initBlogComments(document);

        const form = document.querySelector('[data-blog-comment-form="true"]');
        form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));

        const nameErr = form.querySelector('[data-field-error="guest_name"]');
        const emailErr = form.querySelector('[data-field-error="guest_email"]');
        expect(nameErr.classList.contains('hidden')).toBe(false);
        expect(emailErr.classList.contains('hidden')).toBe(false);

        const anonCheck = form.querySelector('#is_anonymous');
        anonCheck.checked = true;
        anonCheck.dispatchEvent(new Event('change', { bubbles: true }));

        expect(nameErr.classList.contains('hidden')).toBe(true);
        expect(emailErr.classList.contains('hidden')).toBe(true);

        const nameInput = form.querySelector('#guest_name');
        const emailInput = form.querySelector('#guest_email');
        expect(nameInput.disabled).toBe(true);
        expect(emailInput.disabled).toBe(true);
    });

    it('maps server-side field validation errors into status cards', async () => {
        global.fetch = vi.fn().mockResolvedValue({
            ok: false,
            json: async () => ({
                success: false,
                errors: {
                    guest_email: ['Bu e-posta adresi kara listede.'],
                    content: ['Icerik yasakli kelimeler iceriyor.']
                }
            }),
        });

        initBlogComments(document);

        const form = document.querySelector('[data-blog-comment-form="true"]');
        form.querySelector('#guest_name').value = 'John';
        form.querySelector('#guest_email').value = 'john@example.com';
        form.querySelector('#comment-content').value = 'Valid length message';

        form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
        await new Promise(resolve => setTimeout(resolve, 10));

        const emailErr = form.querySelector('[data-field-error="guest_email"]');
        const contentErr = form.querySelector('[data-field-error="content"]');

        expect(emailErr.classList.contains('hidden')).toBe(false);
        expect(emailErr.querySelector('.status-card__message').textContent).toBe('Bu e-posta adresi kara listede.');

        expect(contentErr.classList.contains('hidden')).toBe(false);
        expect(contentErr.querySelector('.status-card__message').textContent).toBe('Icerik yasakli kelimeler iceriyor.');
    });

    it('shows general form error card on unmatched server error', async () => {
        global.fetch = vi.fn().mockResolvedValue({
            ok: false,
            json: async () => ({
                success: false,
                error: 'Yorum gonderim limitine ulastiniz.'
            }),
        });

        initBlogComments(document);

        const form = document.querySelector('[data-blog-comment-form="true"]');
        form.querySelector('#guest_name').value = 'John';
        form.querySelector('#guest_email').value = 'john@example.com';
        form.querySelector('#comment-content').value = 'Valid length message';

        form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
        await new Promise(resolve => setTimeout(resolve, 10));

        const formErr = form.querySelector('[data-form-error]');
        expect(formErr.classList.contains('hidden')).toBe(false);
        expect(formErr.querySelector('.status-card__message').textContent).toBe('Yorum gonderim limitine ulastiniz.');
    });
});
