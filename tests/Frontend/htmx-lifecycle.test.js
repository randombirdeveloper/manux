import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest';
import { initHtmxLifecycle } from '../../themes/default/assets/js/core/htmx-lifecycle.js';

const pageReady = (transitionType) => document.dispatchEvent(new CustomEvent('app:pageReady', {
  detail: { transitionType, navigationId: 1 },
}));

describe('htmx lifecycle', () => {
  beforeAll(() => {
    window.scrollTo = vi.fn();
    initHtmxLifecycle();
  });

  beforeEach(() => {
    document.title = 'Thread list';
    document.body.innerHTML = `
      <div id="page-announcer" role="status" aria-live="polite"></div>
      <main id="main-content"></main>
    `;
    window.scrollTo.mockClear();
  });

  it('announces the new title, focuses main content and scrolls to top after an htmx transition', () => {
    pageReady('htmx');

    expect(document.getElementById('page-announcer').textContent).toBe('Thread list');
    expect(document.getElementById('main-content').getAttribute('tabindex')).toBe('-1');
    expect(document.activeElement).toBe(document.getElementById('main-content'));
    expect(window.scrollTo).toHaveBeenCalledWith({ top: 0, behavior: 'instant' });
  });

  it('raises app:historyRestored only for history transitions', () => {
    const restored = vi.fn();
    document.addEventListener('app:historyRestored', restored);

    pageReady('htmx');
    expect(restored).not.toHaveBeenCalled();

    window.scrollTo.mockClear();

    pageReady('history');
    expect(restored).toHaveBeenCalledTimes(1);
    expect(document.getElementById('page-announcer').textContent).toBe('Thread list');
    expect(window.scrollTo).not.toHaveBeenCalled();

    document.removeEventListener('app:historyRestored', restored);
  });

  it('stays silent for the initial page readiness', () => {
    pageReady('initial');

    expect(document.getElementById('page-announcer').textContent).toBe('');
    expect(document.activeElement).not.toBe(document.getElementById('main-content'));
  });
});

