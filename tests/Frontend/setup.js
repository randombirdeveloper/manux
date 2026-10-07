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

  if (typeof window.scrollTo !== 'function') {
    window.scrollTo = vi.fn();
  }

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
