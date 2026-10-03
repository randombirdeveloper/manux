import { describe, it, expect, beforeEach, vi, afterEach, beforeAll } from 'vitest';
import { routePath } from './routes.js';

describe('Auth Flow Frontend Interactions', () => {
  beforeAll(async () => {
    await import('../../themes/default/assets/js/auth.js');
  });

  beforeEach(() => {
    vi.useFakeTimers();
    document.body.innerHTML = `
      <div data-theme="dark" class="dark">
        <button type="button" data-theme-toggle>
          <span data-icon-sun class="hidden">Sun</span>
          <span data-icon-moon>Moon</span>
        </button>

        <form class="auth-form" action="${routePath('login.post')}" method="POST">
          <div class="auth-field">
            <input type="password" id="test-password" value="secret" />
            <button type="button" data-password-toggle="test-password" data-label-show="Show" data-label-hide="Hide">
              <span data-icon-show>Show</span>
              <span data-icon-hide class="hidden">Hide</span>
            </button>
            <div data-caps-warning class="hidden">Caps on</div>
          </div>
          <button type="submit" data-loading-text="Loading...">
            <span data-spinner class="hidden">Spinner</span>
            <span data-submit-text>Submit</span>
          </button>
        </form>

        <div data-countdown-container data-countdown-seconds="3" data-ready-container="ready-box">
          <button type="button" data-resend-button disabled>Resend</button>
          <span data-countdown-timer>3</span>
        </div>
        <div id="ready-box" class="hidden">Ready!</div>
      </div>
    `;

    const store = {};
    const mockStorage = {
      getItem: vi.fn((key) => store[key] || null),
      setItem: vi.fn((key, val) => { store[key] = String(val); }),
      removeItem: vi.fn((key) => { delete store[key]; }),
      clear: vi.fn(() => { Object.keys(store).forEach(k => delete store[k]); })
    };
    Object.defineProperty(window, 'localStorage', { value: mockStorage, writable: true });
    Object.defineProperty(globalThis, 'localStorage', { value: mockStorage, writable: true });

    delete window.Swal;
    if (typeof window.initAuth === 'function') {
      window.initAuth();
    }
  });

  afterEach(() => {
    vi.useRealTimers();
  });

  it('toggles password visibility', () => {
    const input = document.getElementById('test-password');
    const button = document.querySelector('[data-password-toggle="test-password"]');

    expect(input.type).toBe('password');
    button.click();
    expect(input.type).toBe('text');
    expect(button.getAttribute('aria-pressed')).toBe('true');

    button.click();
    expect(input.type).toBe('password');
    expect(button.getAttribute('aria-pressed')).toBe('false');
  });

  it('prevents double form submission', () => {
    const form = document.querySelector('.auth-form');
    const submitBtn = form.querySelector('button[type="submit"]');

    form.dispatchEvent(new Event('submit', { cancelable: true }));

    expect(form.dataset.submitting).toBe('true');
    expect(submitBtn.disabled).toBe(true);
    expect(submitBtn.getAttribute('aria-busy')).toBe('true');
    expect(submitBtn.querySelector('[data-submit-text]').textContent).toBe('Loading...');
  });

  it('decrements countdown and enables resend button', () => {
    const timer = document.querySelector('[data-countdown-timer]');
    const resendBtn = document.querySelector('[data-resend-button]');
    const readyBox = document.getElementById('ready-box');

    expect(resendBtn.disabled).toBe(true);

    vi.advanceTimersByTime(1000);
    expect(timer.textContent).toBe('2');

    vi.advanceTimersByTime(2000);
    expect(resendBtn.disabled).toBe(false);
    expect(readyBox.classList.contains('hidden')).toBe(false);
  });

  it('toggles theme between dark and light', () => {
    const toggle = document.querySelector('[data-theme-toggle]');
    const root = document.documentElement;

    root.setAttribute('data-theme', 'dark');
    root.classList.remove('light');
    root.classList.add('dark');

    toggle.click();
    expect(root.getAttribute('data-theme')).toBe('light');
    expect(root.classList.contains('light')).toBe(true);

    toggle.click();
    expect(root.getAttribute('data-theme')).toBe('dark');
    expect(root.classList.contains('dark')).toBe(true);
  });

  it('synchronizes stored theme accent from localStorage on init', () => {
    const root = document.documentElement;
    localStorage.setItem('theme_accent', 'emerald');

    if (typeof window.initAuth === 'function') {
      window.initAuth();
    }

    expect(root.dataset.themeAccent).toBe('emerald');
    expect(root.classList.contains('accent-emerald')).toBe(true);
    localStorage.removeItem('theme_accent');
  });
});
