export function showFieldError(cform, fieldName, message) {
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

export function clearFieldError(cform, fieldName) {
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

export function showFormError(cform, message) {
  const errorBox = cform.querySelector('[data-form-error]');
  if (errorBox) {
    const msgEl = errorBox.querySelector('.status-card__message, .status-card__title') || errorBox;
    msgEl.textContent = message;
    errorBox.classList.remove('hidden');
  }
}

export function clearFormError(cform) {
  const errorBox = cform.querySelector('[data-form-error]');
  if (errorBox) {
    errorBox.classList.add('hidden');
  }
}
