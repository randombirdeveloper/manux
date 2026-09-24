import { describe, it, expect, beforeEach, vi } from 'vitest';
import { initWebVitals, getRating, getVitalsSnapshot } from '../../themes/default/assets/js/core/vitals.js';
import { onLCP, onCLS, onINP, onTTFB, onFCP } from 'web-vitals';

vi.mock('web-vitals', () => ({
  onLCP: vi.fn(),
  onCLS: vi.fn(),
  onINP: vi.fn(),
  onTTFB: vi.fn(),
  onFCP: vi.fn(),
}));

describe('Core Web Vitals', () => {
  beforeEach(() => {
    window.__vitals = undefined;
    delete window.__vitalsInitialized;
    window.__vitalsSampleRate = 0;
    vi.restoreAllMocks();
    vi.clearAllMocks();
  });

  it('calculates ratings correctly for LCP thresholds', () => {
    expect(getRating('lcp', 1500)).toBe('good');
    expect(getRating('lcp', 2500)).toBe('good');
    expect(getRating('lcp', 3500)).toBe('needs-improvement');
    expect(getRating('lcp', 4500)).toBe('poor');
  });

  it('calculates ratings correctly for CLS thresholds', () => {
    expect(getRating('cls', 0.05)).toBe('good');
    expect(getRating('cls', 0.1)).toBe('good');
    expect(getRating('cls', 0.2)).toBe('needs-improvement');
    expect(getRating('cls', 0.35)).toBe('poor');
  });

  it('calculates ratings correctly for INP and FID thresholds', () => {
    expect(getRating('inp', 150)).toBe('good');
    expect(getRating('inp', 300)).toBe('needs-improvement');
    expect(getRating('inp', 600)).toBe('poor');
    expect(getRating('fid', 80)).toBe('good');
    expect(getRating('fid', 200)).toBe('needs-improvement');
    expect(getRating('fid', 400)).toBe('poor');
  });

  it('calculates ratings correctly for FCP thresholds', () => {
    expect(getRating('fcp', 1200)).toBe('good');
    expect(getRating('fcp', 1800)).toBe('good');
    expect(getRating('fcp', 2400)).toBe('needs-improvement');
    expect(getRating('fcp', 3500)).toBe('poor');
  });

  it('initializes window.__vitals and reports navigation TTFB', () => {
    const reportCallback = vi.fn();
    const fakeNavEntry = {
      responseStart: 350,
      requestStart: 150,
    };

    const originalGetEntries = window.performance?.getEntriesByType;
    window.performance = window.performance || {};
    window.performance.getEntriesByType = vi.fn((type) => {
      if (type === 'navigation') {
        return [fakeNavEntry];
      }
      return [];
    });

    initWebVitals({ onReport: reportCallback });

    const snapshot = getVitalsSnapshot();
    expect(snapshot.ttfb).toBe(200);
    expect(reportCallback).toHaveBeenCalledWith({
      name: 'TTFB',
      value: 200,
      rating: 'good',
    });

    if (originalGetEntries) {
      window.performance.getEntriesByType = originalGetEntries;
    }
  });

  it('returns default object if getVitalsSnapshot is called before init', () => {
    delete window.__vitals;
    const snap = getVitalsSnapshot();
    expect(snap).toEqual({ lcp: 0, fid: 0, cls: 0, ttfb: 0, inp: 0 });
  });

  it('keeps startTime errors observable by other error handlers', () => {
    initWebVitals();

    const listener = vi.fn();
    const event = new ErrorEvent('error', {
      message: "Cannot read properties of undefined (reading 'startTime')",
      cancelable: true,
    });

    window.addEventListener('error', listener);
    try {
      expect(window.dispatchEvent(event)).toBe(true);
      expect(event.defaultPrevented).toBe(false);
      expect(listener).toHaveBeenCalledWith(event);
    } finally {
      window.removeEventListener('error', listener);
    }
  });

  it('registers each metric once across repeated initialization', () => {
    initWebVitals();
    initWebVitals();

    for (const register of [onLCP, onCLS, onINP, onTTFB, onFCP]) {
      expect(register).toHaveBeenCalledTimes(1);
    }
  });

  it('reports metrics with empty performance entries without reading startTime', () => {
    const onReport = vi.fn();
    initWebVitals({ onReport });
    const reportINP = onINP.mock.calls[0][0];

    expect(() => reportINP({ value: 8, entries: [] })).not.toThrow();
    expect(getVitalsSnapshot().inp).toBe(8);
    expect(onReport).toHaveBeenCalledWith({ name: 'INP', value: 8, rating: 'good' });
  });
});
