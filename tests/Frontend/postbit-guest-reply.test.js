import { describe, it, expect, beforeEach, vi } from 'vitest';
import { PostbitReplyEditor } from '../../themes/default/assets/js/postbit/PostbitReplyEditor.js';

describe('PostbitReplyEditor Guest Nickname Flow', () => {
    beforeEach(() => {
        document.head.innerHTML = '<meta name="csrf-token" content="test-csrf-token">';
        document.body.innerHTML = `
            <div id="guest-nickname-modal" class="guest-nickname-modal hidden">
                <input type="text" id="modal-guest-nickname-input" name="nickname" value="" />
                <div id="guest-nickname-feedback" class="hidden"></div>
            </div>
            <form id="reply-form" action="/threads/1/reply" method="POST" data-require-guest-nickname="true">
                <input type="text" name="guest_nickname" value="" />
                <textarea id="thread-reply-textarea">Sample reply text</textarea>
                <button type="submit" id="reply-submit-btn">Reply</button>
            </form>
        `;
    });

    it('opens guest nickname modal if guest nickname input is missing on submit', async () => {
        const replyForm = document.getElementById('reply-form');
        const modal = document.getElementById('guest-nickname-modal');
        const modalInput = document.getElementById('modal-guest-nickname-input');
        const focusSpy = vi.spyOn(modalInput, 'focus');

        const submitEvent = new Event('submit', { cancelable: true });
        await PostbitReplyEditor.handleReplySubmit(submitEvent, replyForm, 'draft_key');

        expect(submitEvent.defaultPrevented).toBe(true);
        expect(modal.classList.contains('hidden')).toBe(false);
        expect(focusSpy).toHaveBeenCalled();
    });

    it('opens guest nickname modal and displays error message when API responds with 422 guest_nickname_required', async () => {
        const replyForm = document.getElementById('reply-form');
        const guestNicknameInput = replyForm.querySelector('input[name="guest_nickname"]');
        guestNicknameInput.value = 'ValidGuest';

        const modal = document.getElementById('guest-nickname-modal');
        const feedback = document.getElementById('guest-nickname-feedback');

        const fetchSpy = vi.spyOn(global, 'fetch').mockResolvedValueOnce({
            status: 422,
            ok: false,
            json: async () => ({
                success: false,
                code: 'guest_nickname_required',
                error: 'Rumuz zorunludur'
            })
        });

        const submitEvent = new Event('submit', { cancelable: true });
        await PostbitReplyEditor.handleReplySubmit(submitEvent, replyForm, 'draft_key');

        expect(modal.classList.contains('hidden')).toBe(false);
        expect(feedback.classList.contains('hidden')).toBe(false);
        expect(feedback.textContent).toBe('Rumuz zorunludur');

        fetchSpy.mockRestore();
    });

    it('syncs guest nickname input when guest:nickname-saved event is dispatched', () => {
        PostbitReplyEditor.setupReplyEditor();
        const replyForm = document.getElementById('reply-form');
        const guestNicknameInput = replyForm.querySelector('input[name="guest_nickname"]');

        expect(guestNicknameInput.value).toBe('');

        document.dispatchEvent(new CustomEvent('guest:nickname-saved', {
            detail: { nickname: 'SyncdGuest' }
        }));

        expect(guestNicknameInput.value).toBe('SyncdGuest');
    });
});
