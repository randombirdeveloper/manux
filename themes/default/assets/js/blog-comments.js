function showFieldError(cform, fieldName, message) {
    const errorBox = cform.querySelector(`[data-field-error="${fieldName}"]`);
    const field = cform.querySelector(`[name="${fieldName}"]`);
    if (errorBox) {
        const msgEl = errorBox.querySelector('.status-card__message, .status-card__title') || errorBox;
        msgEl.textContent = message;
        errorBox.classList.remove('hidden');
    }
    if (field) {
        field.setAttribute('aria-invalid', 'true');
        field.setAttribute('aria-describedby', `err-${fieldName}`);
        field.classList.add('is-invalid', 'border-rose-500');
    }
}

function clearFieldError(cform, fieldName) {
    const errorBox = cform.querySelector(`[data-field-error="${fieldName}"]`);
    const field = cform.querySelector(`[name="${fieldName}"]`);
    if (errorBox) {
        errorBox.classList.add('hidden');
    }
    if (field) {
        field.removeAttribute('aria-invalid');
        field.removeAttribute('aria-describedby');
        field.classList.remove('is-invalid', 'border-rose-500');
    }
}

function showFormError(cform, message) {
    const errorBox = cform.querySelector('[data-form-error]');
    if (errorBox) {
        const msgEl = errorBox.querySelector('.status-card__message, .status-card__title') || errorBox;
        msgEl.textContent = message;
        errorBox.classList.remove('hidden');
    }
}

function clearFormError(cform) {
    const errorBox = cform.querySelector('[data-form-error]');
    if (errorBox) {
        errorBox.classList.add('hidden');
    }
}

function validateCommentForm(cform) {
    clearFormError(cform);
    let isValid = true;
    let firstInvalid = null;

    const msgRequired = cform.getAttribute('data-msg-required') || '';
    const msgEmail = cform.getAttribute('data-msg-email') || '';
    const msgMinLength = cform.getAttribute('data-msg-min-length') || '';

    const inputs = cform.querySelectorAll('input:not([type="hidden"]):not(:disabled), textarea:not(:disabled)');
    inputs.forEach((field) => {
        const fieldName = field.getAttribute('name');
        if (!fieldName) return;

        const val = field.value.trim();
        const isRequired = field.hasAttribute('required');

        if (isRequired && val === '') {
            isValid = false;
            showFieldError(cform, fieldName, msgRequired || field.validationMessage);
            if (!firstInvalid) firstInvalid = field;
            return;
        }

        if (field.type === 'email' && val !== '') {
            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailPattern.test(val)) {
                isValid = false;
                showFieldError(cform, fieldName, msgEmail || field.validationMessage);
                if (!firstInvalid) firstInvalid = field;
                return;
            }
        }

        const minLen = parseInt(field.getAttribute('minlength') || '0', 10);
        if (minLen > 0 && val.length < minLen) {
            isValid = false;
            const text = msgMinLength ? msgMinLength.replace(':min', String(minLen)) : field.validationMessage;
            showFieldError(cform, fieldName, text);
            if (!firstInvalid) firstInvalid = field;
            return;
        }

        clearFieldError(cform, fieldName);
    });

    if (!isValid && firstInvalid) {
        firstInvalid.focus();
    }

    return isValid;
}

export function unmountBlogComments() {}

export function initBlogComments(scope = document) {
    const root = (scope && typeof scope.querySelectorAll === 'function') ? scope : document;
    const commentForms = root.querySelectorAll('[data-blog-comment-form="true"]:not([data-bound="1"])');

    commentForms.forEach((cform) => {
        cform.setAttribute('data-bound', '1');

        const parentIdInput = cform.querySelector('#comment-parent-id');
        const replyIndicator = cform.querySelector('#reply-indicator');
        const replyTargetName = cform.querySelector('#reply-target-name');
        const btnCancelReply = cform.querySelector('#btn-cancel-reply');
        const submitBtn = cform.querySelector('button[type="submit"]');

        root.querySelectorAll('.blog-comment__reply-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const replyToId = btn.getAttribute('data-reply-to');
                const author = btn.getAttribute('data-author-name') || '';

                if (parentIdInput) parentIdInput.value = replyToId;
                if (replyTargetName) replyTargetName.textContent = author;
                if (replyIndicator) replyIndicator.style.display = 'flex';

                if (typeof cform.scrollIntoView === 'function') {
                    cform.scrollIntoView({ behavior: 'smooth' });
                }
                const textarea = cform.querySelector('textarea');
                if (textarea) textarea.focus();
            });
        });

        if (btnCancelReply) {
            btnCancelReply.addEventListener('click', () => {
                if (parentIdInput) parentIdInput.value = '';
                if (replyIndicator) replyIndicator.style.display = 'none';
            });
        }

        const anonCheck = cform.querySelector('input[name="is_anonymous"]');
        const guestFields = cform.querySelector('#blog-guest-fields');
        if (anonCheck && guestFields) {
            const toggleGuestFields = () => {
                const isAnon = anonCheck.checked;
                guestFields.style.display = isAnon ? 'none' : '';
                guestFields.querySelectorAll('input').forEach((inp) => {
                    inp.disabled = isAnon;
                    if (isAnon) {
                        inp.removeAttribute('required');
                        const fieldName = inp.getAttribute('name');
                        if (fieldName) clearFieldError(cform, fieldName);
                    } else {
                        inp.setAttribute('required', 'required');
                    }
                });
            };
            anonCheck.addEventListener('change', toggleGuestFields);
            toggleGuestFields();
        }

        cform.querySelectorAll('input, textarea').forEach((inputEl) => {
            inputEl.addEventListener('input', () => {
                const fieldName = inputEl.getAttribute('name');
                if (fieldName) {
                    clearFieldError(cform, fieldName);
                }
                clearFormError(cform);
            });
        });

        cform.addEventListener('submit', async (e) => {
            e.preventDefault();

            if (!validateCommentForm(cform)) {
                return;
            }

            if (cform.dataset.submitting === '1') {
                return;
            }

            cform.dataset.submitting = '1';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.classList.add('is-loading');
            }

            const actionUrl = cform.getAttribute('action');
            const formData = new FormData(cform);

            try {
                const res = await fetch(actionUrl, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    body: formData,
                });
                const data = await res.json();

                if (res.ok && data.success) {
                    if (window.Swal) {
                        await window.Swal.fire({
                            icon: 'success',
                            text: data.message || '',
                            toast: true,
                            position: 'top-end',
                            timer: 2000,
                            showConfirmButton: false,
                        });
                    }
                    window.location.reload();
                } else {
                    delete cform.dataset.submitting;
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.classList.remove('is-loading');
                    }

                    if (data.errors && typeof data.errors === 'object') {
                        let firstErrField = null;
                        Object.entries(data.errors).forEach(([fname, err]) => {
                            const msg = Array.isArray(err) ? (err[0] || '') : String(err);
                            showFieldError(cform, fname, msg);
                            if (!firstErrField) {
                                firstErrField = cform.querySelector(`[name="${fname}"]`);
                            }
                        });
                        if (firstErrField) {
                            firstErrField.focus();
                        }
                    } else if (data.error || data.message) {
                        showFormError(cform, data.error || data.message);
                        if (window.Swal) {
                            window.Swal.fire({
                                icon: 'error',
                                text: data.error || data.message || '',
                                toast: true,
                                position: 'top-end',
                                timer: 3500,
                                showConfirmButton: false,
                            });
                        }
                    }
                }
            } catch (err) {
                delete cform.dataset.submitting;
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.classList.remove('is-loading');
                }
                if (window.Swal) {
                    window.Swal.fire({
                        icon: 'error',
                        text: err?.message || '',
                        toast: true,
                        position: 'top-end',
                        timer: 3500,
                        showConfirmButton: false,
                    });
                }
            }
        });
    });

    const copyButtons = root.querySelectorAll('[data-copy-url]:not([data-copy-bound="1"])');
    copyButtons.forEach((btn) => {
        btn.setAttribute('data-copy-bound', '1');
        btn.addEventListener('click', async () => {
            const url = btn.getAttribute('data-copy-url') || window.location.href;
            const msg = btn.getAttribute('data-success-msg') || '';
            const errorMsg = btn.getAttribute('data-error-msg') || '';
            try {
                await navigator.clipboard.writeText(url);
                if (window.Swal) {
                    window.Swal.fire({
                        icon: 'success',
                        text: msg,
                        toast: true,
                        position: 'top-end',
                        timer: 2000,
                        showConfirmButton: false,
                    });
                }
            } catch (err) {
                if (window.Swal) {
                    window.Swal.fire({
                        icon: 'error',
                        text: errorMsg,
                        toast: true,
                        position: 'top-end',
                        timer: 2500,
                        showConfirmButton: false,
                    });
                }
            }
        });
    });
}

if (typeof window !== 'undefined') {
    window.initBlogComments = initBlogComments;

    if (window.PageModuleRegistry && typeof window.PageModuleRegistry.register === 'function') {
        window.PageModuleRegistry.register('blog-comments', {
            mount: (ctx) => initBlogComments(ctx?.root || document),
            unmount: () => unmountBlogComments(),
        });
    }

    document.addEventListener('htmx:afterSwap', (e) => {
        initBlogComments(e.detail?.target || document);
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => initBlogComments(document), { once: true });
    } else {
        initBlogComments(document);
    }
}
