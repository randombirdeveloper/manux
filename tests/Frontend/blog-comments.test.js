import { describe, it, expect, beforeEach, vi, afterEach } from 'vitest';
import { initBlogComments } from '../../themes/default/assets/js/blog-comments.js';

describe('Blog Comments Module', () => {
    let originalLocation;
    let originalClipboard;

    beforeEach(() => {
        originalLocation = window.location;
        delete window.location;
        window.location = { reload: vi.fn(), href: 'https://example.com/blog/test-post' };

        originalClipboard = navigator.clipboard;
        navigator.clipboard = {
            writeText: vi.fn().mockResolvedValue(undefined),
        };

        window.Swal = {
            fire: vi.fn().mockResolvedValue({ isConfirmed: true }),
        };

        document.body.innerHTML = `
            <div class="blog-article-layout">
                <button type="button" class="blog-share-btn blog-share-btn--copy"
                    data-copy-url="https://example.com/blog/test-post"
                    data-success-msg="URL copied"
                    data-error-msg="Copy failed">
                    <i class="fa-solid fa-link"></i>
                </button>

                <div class="blog-comment" id="comment-42">
                    <button type="button" class="blog-comment__reply-btn" data-reply-to="42" data-author-name="Jane Doe">
                        Reply
                    </button>
                </div>

                <form action="/api/v1/blog/1/comments" method="POST" data-blog-comment-form="true">
                    <input type="hidden" name="parent_id" value="" id="comment-parent-id" />
                    <div class="blog-reply-indicator" id="reply-indicator" style="display: none;">
                        <span id="reply-target-name"></span>
                        <button type="button" id="btn-cancel-reply">Cancel</button>
                    </div>
                    <textarea name="content">My draft comment</textarea>
                    <button type="submit" class="blog-btn blog-btn--primary">Submit</button>
                </form>
            </div>
        `;
    });

    afterEach(() => {
        window.location = originalLocation;
        navigator.clipboard = originalClipboard;
        vi.restoreAllMocks();
    });

    it('sets up reply target and displays indicator when reply button is clicked', () => {
        initBlogComments(document);

        const replyBtn = document.querySelector('.blog-comment__reply-btn');
        const parentIdInput = document.querySelector('#comment-parent-id');
        const replyIndicator = document.querySelector('#reply-indicator');
        const replyTargetName = document.querySelector('#reply-target-name');

        replyBtn.click();

        expect(parentIdInput.value).toBe('42');
        expect(replyTargetName.textContent).toBe('Jane Doe');
        expect(replyIndicator.style.display).toBe('flex');
    });

    it('clears reply target and hides indicator when cancel reply is clicked', () => {
        initBlogComments(document);

        const replyBtn = document.querySelector('.blog-comment__reply-btn');
        const cancelBtn = document.querySelector('#btn-cancel-reply');
        const parentIdInput = document.querySelector('#comment-parent-id');
        const replyIndicator = document.querySelector('#reply-indicator');

        replyBtn.click();
        expect(parentIdInput.value).toBe('42');

        cancelBtn.click();
        expect(parentIdInput.value).toBe('');
        expect(replyIndicator.style.display).toBe('none');
    });

    it('locks submit button and reloads page on successful submission', async () => {
        global.fetch = vi.fn().mockResolvedValue({
            ok: true,
            json: async () => ({ success: true, message: 'Yorum eklendi' }),
        });

        initBlogComments(document);

        const form = document.querySelector('[data-blog-comment-form="true"]');
        const submitBtn = form.querySelector('button[type="submit"]');

        const submitPromise = form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
        expect(submitBtn.disabled).toBe(true);
        expect(submitBtn.classList.contains('is-loading')).toBe(true);

        await submitPromise;
        await new Promise(resolve => setTimeout(resolve, 10));

        expect(window.Swal.fire).toHaveBeenCalledWith(expect.objectContaining({
            icon: 'success',
            text: 'Yorum eklendi',
            toast: true,
        }));
        expect(window.location.reload).toHaveBeenCalled();
    });

    it('unlocks submit button, keeps textarea draft, and shows error toast on failure', async () => {
        global.fetch = vi.fn().mockResolvedValue({
            ok: false,
            json: async () => ({ success: false, error: 'Spam detected' }),
        });

        initBlogComments(document);

        const form = document.querySelector('[data-blog-comment-form="true"]');
        const submitBtn = form.querySelector('button[type="submit"]');
        const textarea = form.querySelector('textarea');

        form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
        await new Promise(resolve => setTimeout(resolve, 10));

        expect(submitBtn.disabled).toBe(false);
        expect(submitBtn.classList.contains('is-loading')).toBe(false);
        expect(textarea.value).toBe('My draft comment');
        expect(window.Swal.fire).toHaveBeenCalledWith(expect.objectContaining({
            icon: 'error',
            text: 'Spam detected',
            toast: true,
        }));
    });

    it('prevents double submission while request is inflight', async () => {
        let resolveFetch;
        global.fetch = vi.fn().mockImplementation(() => new Promise((resolve) => {
            resolveFetch = resolve;
        }));

        initBlogComments(document);

        const form = document.querySelector('[data-blog-comment-form="true"]');

        form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
        expect(global.fetch).toHaveBeenCalledTimes(1);

        form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
        expect(global.fetch).toHaveBeenCalledTimes(1);

        resolveFetch({
            ok: true,
            json: async () => ({ success: true, message: 'Done' }),
        });
        await new Promise(resolve => setTimeout(resolve, 10));
    });

    it('copies url to clipboard and shows toast alert', async () => {
        initBlogComments(document);

        const copyBtn = document.querySelector('[data-copy-url]');
        await copyBtn.click();
        await new Promise(resolve => setTimeout(resolve, 10));

        expect(navigator.clipboard.writeText).toHaveBeenCalledWith('https://example.com/blog/test-post');
        expect(window.Swal.fire).toHaveBeenCalledWith(expect.objectContaining({
            icon: 'success',
            text: 'URL copied',
            toast: true,
        }));
    });

    it('shows error toast when clipboard copy fails', async () => {
        navigator.clipboard.writeText = vi.fn().mockRejectedValue(new Error('Permission denied'));

        initBlogComments(document);

        const copyBtn = document.querySelector('[data-copy-url]');
        await copyBtn.click();
        await new Promise(resolve => setTimeout(resolve, 10));

        expect(window.Swal.fire).toHaveBeenCalledWith(expect.objectContaining({
            icon: 'error',
            text: 'Copy failed',
            toast: true,
        }));
    });
});
