import { describe, it, expect, beforeEach, vi } from 'vitest';
import { GuestNicknameManager } from '../../themes/default/assets/js/guest-nickname.js';

describe('GuestNicknameManager', () => {
    beforeEach(() => {
        document.body.innerHTML = `
            <div id="guest-nickname-modal" class="guest-nickname-modal hidden"
                 data-endpoint="/api/v1/auth/guest-nickname"
                 data-msg-saved="Nickname saved"
                 data-msg-required="Nickname required">
                <form id="guest-nickname-form">
                    <input type="text" id="modal-guest-nickname-input" name="nickname" value="" />
                    <div id="guest-nickname-feedback" class="hidden"></div>
                    <button type="button" class="guest-nickname-modal__close">Close</button>
                    <button type="button" class="guest-nickname-modal__cancel">Cancel</button>
                    <button type="submit" id="guest-nickname-submit-btn">Submit</button>
                </form>
            </div>
            <form id="test-composer-form" data-require-guest-nickname="true">
                <input type="text" name="guest_nickname" value="" />
                <button type="submit" id="submit-composer">Send</button>
            </form>
        `;
    });

    it('initializes and is closed by default', () => {
        const manager = new GuestNicknameManager();
        expect(manager.isOpen()).toBe(false);
    });

    it('opens and closes correctly', () => {
        const manager = new GuestNicknameManager();
        manager.open();
        expect(manager.isOpen()).toBe(true);

        manager.close();
        expect(manager.isOpen()).toBe(false);
    });

    it('rejects too short nickname without sending request', async () => {
        const manager = new GuestNicknameManager();
        const fetchSpy = vi.spyOn(global, 'fetch');
        manager.input.value = 'ab';

        const submitEvent = new Event('submit', { cancelable: true });
        manager.form.dispatchEvent(submitEvent);

        expect(fetchSpy).not.toHaveBeenCalled();
        expect(manager.feedback.classList.contains('hidden')).toBe(false);
        expect(manager.feedback.textContent).toBe('Nickname required');
    });

    it('submits valid nickname and updates page inputs', async () => {
        const manager = new GuestNicknameManager();
        const fetchSpy = vi.spyOn(global, 'fetch').mockResolvedValueOnce({
            ok: true,
            json: async () => ({ success: true, nickname: 'ValidGuest' }),
        });

        const eventListener = vi.fn();
        document.addEventListener('guest:nickname-saved', eventListener);

        manager.input.value = 'ValidGuest';
        await manager.handleSubmit(new Event('submit', { cancelable: true }));

        expect(fetchSpy).toHaveBeenCalledWith('/api/v1/auth/guest-nickname', expect.any(Object));
        expect(document.querySelector('input[name="guest_nickname"]').value).toBe('ValidGuest');
        expect(eventListener).toHaveBeenCalled();
        expect(manager.isOpen()).toBe(false);

        fetchSpy.mockRestore();
    });

    it('submits pending form via requestSubmit after modal saves nickname', async () => {
        const manager = new GuestNicknameManager();
        const composerForm = document.getElementById('test-composer-form');
        const requestSubmitSpy = vi.fn();
        composerForm.requestSubmit = requestSubmitSpy;

        composerForm.dispatchEvent(new Event('submit', { cancelable: true }));
        expect(manager.isOpen()).toBe(true);
        expect(manager.pendingForm).toBe(composerForm);

        const fetchSpy = vi.spyOn(global, 'fetch').mockResolvedValueOnce({
            ok: true,
            json: async () => ({ success: true, nickname: 'NewGuest' }),
        });

        manager.input.value = 'NewGuest';
        await manager.handleSubmit(new Event('submit', { cancelable: true }));

        expect(requestSubmitSpy).toHaveBeenCalled();
        expect(manager.isOpen()).toBe(false);

        fetchSpy.mockRestore();
    });
});
