import { clearFieldError } from './BlogCommentErrors.js';

export function bindReplyControls(root, cform) {
  const parentIdInput = cform.querySelector('#comment-parent-id');
  const replyIndicator = cform.querySelector('#reply-indicator');
  const replyTargetName = cform.querySelector('#reply-target-name');
  const btnCancelReply = cform.querySelector('#btn-cancel-reply');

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
}

export function bindAnonymousToggle(cform) {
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
}

export function bindCopyUrlButtons(root) {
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
      } catch {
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
