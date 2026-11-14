export const generateUuidV4 = () => {
  if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
    return crypto.randomUUID();
  }
  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
    const r = (Math.random() * 16) | 0;
    const v = c === 'x' ? r : (r & 0x3) | 0x8;
    return v.toString(16);
  });
};

export const ensureIdempotencyKey = (form) => {
  if (!form || !(form instanceof HTMLElement)) {
    return generateUuidV4();
  }

  let input = form.querySelector('input[name="_idempotency_key"]');
  if (!input) {
    input = document.createElement('input');
    input.type = 'hidden';
    input.name = '_idempotency_key';
    input.value = generateUuidV4();
    form.appendChild(input);
  } else if (!input.value) {
    input.value = generateUuidV4();
  }

  return input.value;
};

export const regenerateIdempotencyKey = (form) => {
  if (!form || !(form instanceof HTMLElement)) {
    return generateUuidV4();
  }

  let input = form.querySelector('input[name="_idempotency_key"]');
  const newKey = generateUuidV4();
  if (!input) {
    input = document.createElement('input');
    input.type = 'hidden';
    input.name = '_idempotency_key';
    form.appendChild(input);
  }
  input.value = newKey;
  return newKey;
};

export const getIdempotencyHeaders = (form) => {
  const key = ensureIdempotencyKey(form);
  return {
    'X-Idempotency-Key': key,
  };
};

export const attachIdempotencyListeners = () => {
  document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!form || !(form instanceof HTMLFormElement)) return;

    if (form.dataset.idempotent === 'true' || form.getAttribute('data-idempotent') === 'true') {
      if (form.dataset.submitting === 'true') {
        e.preventDefault();
        e.stopImmediatePropagation();
        return;
      }

      form.dataset.submitting = 'true';
      ensureIdempotencyKey(form);

      const submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
      if (submitBtn && !submitBtn.disabled) {
        submitBtn.dataset.originalDisabled = 'false';
        submitBtn.disabled = true;
      }
    }
  }, true);

  document.addEventListener('htmx:config:request', (e) => {
    const elt = e.detail?.ctx?.sourceElement;
    if (!elt) return;

    const form = elt.closest('form');
    if (form && (form.dataset.idempotent === 'true' || form.getAttribute('data-idempotent') === 'true')) {
      const key = ensureIdempotencyKey(form);
      e.detail.ctx.request.headers['X-Idempotency-Key'] = key;
    }
  });

  document.addEventListener('htmx:finally:request', (e) => {
    const elt = e.detail?.ctx?.sourceElement;
    if (!elt) return;

    const form = elt.closest('form');
    if (form && (form.dataset.idempotent === 'true' || form.getAttribute('data-idempotent') === 'true')) {
      form.dataset.submitting = 'false';
      regenerateIdempotencyKey(form);

      const submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
      if (submitBtn && submitBtn.dataset.originalDisabled === 'false') {
        submitBtn.disabled = false;
        delete submitBtn.dataset.originalDisabled;
      }
    }
  });
};
