import { showFieldError, clearFieldError, clearFormError } from './BlogCommentErrors.js';

export function validateCommentForm(cform) {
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
