import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { JSDOM } from 'jsdom';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';

describe.each(['resources/assets/js/theme-customizer.js', 'public/assets/js/theme-customizer.js'])('theme customizer runtime isolation: %s', (scriptPath) => {
  const source = readFileSync(resolve(__dirname, '../..', scriptPath), 'utf8');
  let dom;
  let runtime;

  beforeEach(() => {
    dom = new JSDOM('<!doctype html><html><body></body></html>', {
      url: 'https://forum.example.test',
      runScripts: 'outside-only',
    });
    runtime = dom.window;
  });

  afterEach(() => {
    dom.window.close();
  });

  it('preserves timers and existing error handlers while applying the saved theme', () => {
    const timeout = runtime.setTimeout;
    const idle = vi.fn();
    const onError = vi.fn();
    runtime.requestIdleCallback = idle;
    runtime.onerror = onError;
    runtime.localStorage.setItem('theme_mode', 'light');
    runtime.localStorage.setItem('theme_accent', 'indigo');

    runtime.eval(source);

    expect(runtime.setTimeout).toBe(timeout);
    expect(runtime.requestIdleCallback).toBe(idle);
    expect(runtime.onerror).toBe(onError);
    expect(runtime.document.documentElement.dataset.theme).toBe('light');
    expect(runtime.document.documentElement.classList.contains('accent-indigo')).toBe(true);
  });

  it('does not cancel or stop propagation of startTime errors', () => {
    runtime.eval(source);
    const listener = vi.fn();
    runtime.addEventListener('error', listener);
    const event = new runtime.ErrorEvent('error', {
      message: "Cannot read properties of undefined (reading 'startTime')",
      cancelable: true,
    });

    expect(runtime.dispatchEvent(event)).toBe(true);
    expect(event.defaultPrevented).toBe(false);
    expect(listener).toHaveBeenCalledWith(event);
  });
});
