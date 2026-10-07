import { beforeEach, vi } from 'vitest';
import { setupAppConfig } from './routes.js';

class MemoryStorage {
  constructor() {
    this.store = new Map();
  }
  getItem(key) {
    return this.store.has(String(key)) ? this.store.get(String(key)) : null;
  }
  setItem(key, value) {
    this.store.set(String(key), String(value));
  }
  removeItem(key) {
    this.store.delete(String(key));
  }
  clear() {
    this.store.clear();
  }
  get length() {
    return this.store.size;
  }
  key(index) {
    return Array.from(this.store.keys())[index] ?? null;
  }
}

if (typeof window !== 'undefined') {
  try {
    Object.defineProperty(window, 'localStorage', {
      value: new MemoryStorage(),
      writable: true,
      configurable: true,
    });
  } catch {}

  try {
    Object.defineProperty(window, 'sessionStorage', {
      value: new MemoryStorage(),
      writable: true,
      configurable: true,
    });
  } catch {}

  try {
    if (window._virtualConsole) {
      window._virtualConsole.removeAllListeners('jsdomError');
      window._virtualConsole.on('jsdomError', (e) => {
        if (e?.type === 'not implemented' || (typeof e?.message === 'string' && e.message.includes('Not implemented'))) {
          return;
        }
        console.error(e?.stack, e?.detail);
      });
    }
  } catch {}

  try {
    if (typeof window.location?.reload === 'function') {
      window.location.reload = vi.fn();
    }
  } catch {}

  const originalConsoleError = console.error;
  console.error = (...args) => {
    const first = args[0];
    const msg = first instanceof Error ? first.message : String(first || '');
    if (msg.includes('Not implemented: navigation') || msg.includes('Not implemented: location.reload') || msg.includes('Not implemented: window.scrollTo')) {
      return;
    }
    originalConsoleError(...args);
  };

  try {
    window.scrollTo = vi.fn();
  } catch {}

  if (typeof window.ResizeObserver !== 'function') {
    window.ResizeObserver = class {
      observe() {}
      unobserve() {}
      disconnect() {}
    };
  }

  if (typeof window.IntersectionObserver !== 'function') {
    window.IntersectionObserver = class {
      observe() {}
      unobserve() {}
      disconnect() {}
    };
  }

  setupAppConfig(window);
}

beforeEach(() => {
  if (typeof window !== 'undefined') {
    setupAppConfig(window);
  }
});
