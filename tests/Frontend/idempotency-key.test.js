import { describe, it, expect, beforeEach } from 'vitest';
import {
  generateUuidV4,
  ensureIdempotencyKey,
  regenerateIdempotencyKey,
  getIdempotencyHeaders,
  attachIdempotencyListeners,
} from '../../themes/default/assets/js/core/idempotency.js';

describe('Frontend Idempotency Key', () => {
  beforeEach(() => {
    document.body.innerHTML = '';
  });

  it('generates a valid UUIDv4 string', () => {
    const uuid = generateUuidV4();
    expect(uuid).toMatch(/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i);
  });

  it('ensureIdempotencyKey creates hidden input with UUID on form', () => {
    const form = document.createElement('form');
    document.body.appendChild(form);

    const key = ensureIdempotencyKey(form);
    const input = form.querySelector('input[name="_idempotency_key"]');

    expect(input).not.toBeNull();
    expect(input?.value).toBe(key);
    expect(key).toMatch(/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i);

    const keyAgain = ensureIdempotencyKey(form);
    expect(keyAgain).toBe(key);
  });

  it('regenerateIdempotencyKey updates key to a fresh UUID', () => {
    const form = document.createElement('form');
    document.body.appendChild(form);

    const key1 = ensureIdempotencyKey(form);
    const key2 = regenerateIdempotencyKey(form);

    expect(key1).not.toBe(key2);
    const input = form.querySelector('input[name="_idempotency_key"]');
    expect(input?.value).toBe(key2);
  });

  it('getIdempotencyHeaders returns correct header format', () => {
    const form = document.createElement('form');
    document.body.appendChild(form);

    const headers = getIdempotencyHeaders(form);
    expect(headers['X-Idempotency-Key']).toBeDefined();
    expect(headers['X-Idempotency-Key']).toMatch(/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i);
  });

  it('attaches listener that prevents double submission', () => {
    attachIdempotencyListeners();

    const form = document.createElement('form');
    form.setAttribute('data-idempotent', 'true');
    const submitBtn = document.createElement('button');
    submitBtn.type = 'submit';
    form.appendChild(submitBtn);
    document.body.appendChild(form);

    let submitCount = 0;
    form.addEventListener('submit', (e) => {
      if (!e.defaultPrevented) {
        submitCount++;
      }
    });

    form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
    expect(submitCount).toBe(1);
    expect(form.dataset.submitting).toBe('true');
    expect(submitBtn.disabled).toBe(true);

    form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
    expect(submitCount).toBe(1);
  });
});
