export class GuestNicknameManager {
    constructor() {
        this.modal = document.getElementById('guest-nickname-modal');
        this.form = document.getElementById('guest-nickname-form');
        this.input = document.getElementById('modal-guest-nickname-input');
        this.feedback = document.getElementById('guest-nickname-feedback');
        this.submitBtn = document.getElementById('guest-nickname-submit-btn');
        this.closeBtn = this.modal?.querySelector('.guest-nickname-modal__close');
        this.cancelBtn = this.modal?.querySelector('.guest-nickname-modal__cancel');
        this.pendingForm = null;

        if (this.modal) {
            this.bindEvents();
        }
    }

    bindEvents() {
        if (this.modal && this.modal.dataset.guestModalBound !== 'true') {
            this.modal.dataset.guestModalBound = 'true';
            this.form?.addEventListener('submit', (e) => this.handleSubmit(e));
            this.closeBtn?.addEventListener('click', () => this.close());
            this.cancelBtn?.addEventListener('click', () => this.close());

            this.modal.addEventListener('click', (e) => {
                if (e.target === this.modal) {
                    this.close();
                }
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && this.isOpen()) {
                    this.close();
                }
            });
        }

        document.querySelectorAll('form[data-require-guest-nickname="true"]').forEach((form) => {
            if (form.dataset.guestFormBound === 'true') return;
            form.dataset.guestFormBound = 'true';
            form.addEventListener('submit', (e) => {
                const nicknameInput = form.querySelector('input[name="guest_nickname"]');
                const val = nicknameInput ? nicknameInput.value.trim() : '';
                if (!val) {
                    e.preventDefault();
                    this.pendingForm = form;
                    this.open();
                }
            });
        });
    }

    isOpen() {
        return this.modal && !this.modal.classList.contains('hidden');
    }

    open() {
        if (!this.modal) {
            return;
        }
        this.modal.classList.remove('hidden');
        this.clearFeedback();
        if (this.input) {
            this.input.focus();
            this.input.select();
        }
    }

    close() {
        if (!this.modal) {
            return;
        }
        this.modal.classList.add('hidden');
        this.clearFeedback();
        this.pendingForm = null;
    }

    clearFeedback() {
        if (this.feedback) {
            const msgEl = this.feedback.querySelector('.status-card__message') || this.feedback;
            msgEl.textContent = '';
            this.feedback.classList.add('hidden');
        }
        if (this.input) {
            this.input.classList.remove('border-danger');
        }
    }

    showFeedback(message) {
        if (this.feedback) {
            const msgEl = this.feedback.querySelector('.status-card__message') || this.feedback;
            msgEl.textContent = message;
            this.feedback.classList.remove('hidden');
        }
        if (this.input) {
            this.input.classList.add('border-danger');
            this.input.focus();
        }
        if (typeof window.Swal !== 'undefined' && window.Swal.fire) {
            window.Swal.fire({
                icon: 'warning',
                text: message,
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000
            });
        }
    }

    async handleSubmit(e) {
        e.preventDefault();
        const nickname = (this.input?.value || '').trim();
        const requiredMsg = this.modal?.dataset.msgRequired || '';

        if (nickname.length < 3 || nickname.length > 30) {
            this.showFeedback(requiredMsg);
            return;
        }

        const endpoint = this.modal?.dataset.endpoint || window.__appConfig?.api?.guestNickname || '';
        if (!endpoint) return;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        if (this.submitBtn) {
            this.submitBtn.disabled = true;
        }

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify({ nickname })
            });

            const data = await response.json();

            if (!response.ok || !data.success) {
                const errMsg = data.error || data.message || document.querySelector('[data-swal-config]')?.dataset?.swalError || '';
                this.showFeedback(errMsg);
                return;
            }

            document.querySelectorAll('input[name="guest_nickname"]').forEach((inp) => {
                inp.value = nickname;
            });

            const savedMsg = this.modal?.dataset.msgSaved || data.message || document.querySelector('[data-swal-config]')?.dataset?.swalSuccess || '';
            if (typeof window.Swal !== 'undefined' && window.Swal.fire) {
                window.Swal.fire({
                    icon: 'success',
                    text: savedMsg,
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 2000
                });
            }

            document.dispatchEvent(new CustomEvent('guest:nickname-saved', {
                detail: { nickname }
            }));

            const formToSubmit = this.pendingForm;
            this.close();

            if (formToSubmit) {
                if (typeof formToSubmit.requestSubmit === 'function') {
                    formToSubmit.requestSubmit();
                } else {
                    formToSubmit.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
                }
            }
        } catch (err) {
            this.showFeedback(err.message || document.querySelector('[data-swal-config]')?.dataset?.swalError || '');
        } finally {
            if (this.submitBtn) {
                this.submitBtn.disabled = false;
            }
        }
    }
}

export function initGuestNickname(root = document) {
    const container = root instanceof Element || root instanceof Document ? root : document;
    if (container.querySelector('#guest-nickname-modal') || document.getElementById('guest-nickname-modal')) {
        new GuestNicknameManager();
    }
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => initGuestNickname());
    } else {
        initGuestNickname();
    }

    document.addEventListener('htmx:after:swap', (e) => {
        initGuestNickname(e.target instanceof Element ? e.target : document);
    });
}
