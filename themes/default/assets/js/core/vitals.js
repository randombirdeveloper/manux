import { onLCP, onCLS, onINP, onTTFB, onFCP } from 'web-vitals';

const RATING_THRESHOLDS = {
  lcp: [2500, 4000],
  fid: [100, 300],
  cls: [0.1, 0.25],
  ttfb: [800, 1800],
  inp: [200, 500],
  fcp: [1800, 3000],
};

export const getRating = (name, value) => {
  const metric = name.toLowerCase();
  const thresholds = RATING_THRESHOLDS[metric];
  if (!thresholds) {
    return 'unknown';
  }
  if (value <= thresholds[0]) {
    return 'good';
  }
  if (value <= thresholds[1]) {
    return 'needs-improvement';
  }
  return 'poor';
};

const getDeviceClass = () => {
  if (typeof window === 'undefined') {
    return 'unknown';
  }
  const width = window.innerWidth || 0;
  if (width < 768) {
    return 'mobile';
  }
  if (width < 1024) {
    return 'tablet';
  }
  return 'desktop';
};

const sendToServer = (detail) => {
  if (typeof window === 'undefined') {
    return;
  }

  const sampleRate = window.__vitalsSampleRate ?? 0.1;
  if (sampleRate <= 0 || Math.random() > sampleRate) {
    return;
  }

  const payload = {
    metric: detail.name,
    value: detail.value,
    rating: detail.rating,
    route: window.__currentRoute || '',
    device_class: getDeviceClass(),
    version: window.__appVersion || '1.0.0',
  };

  const vitalsEndpoint = window.__appConfig?.api?.webVitals || document.querySelector('meta[name="web-vitals-url"]')?.getAttribute('content') || '';
  if (vitalsEndpoint && typeof navigator !== 'undefined' && typeof navigator.sendBeacon === 'function') {
    navigator.sendBeacon(vitalsEndpoint, JSON.stringify(payload));
  }
};

export const initWebVitals = (options = {}) => {
  if (typeof window === 'undefined') {
    return;
  }

  if (window.__vitalsInitialized) {
    return;
  }
  window.__vitalsInitialized = true;

  window.__vitals = window.__vitals || {
    lcp: null,
    fid: null,
    cls: null,
    ttfb: null,
    inp: null,
    fcp: null,
  };

  const dispatchMetric = (name, value) => {
    const metric = name.toLowerCase();
    const rounded = metric === 'cls' ? Number(value.toFixed(4)) : Math.round(value);
    window.__vitals[metric] = rounded;

    const rating = getRating(metric, rounded);
    const detail = { name: metric.toUpperCase(), value: rounded, rating };

    if (typeof options.onReport === 'function') {
      options.onReport(detail);
    }

    window.dispatchEvent(new CustomEvent('vitals:metric', { detail }));

    sendToServer(detail);
  };

  try {
    if (typeof onLCP === 'function') {
      onLCP((metric) => {
        if (metric && typeof metric.value === 'number') {
          dispatchMetric('lcp', metric.value);
        }
      });
    }
    if (typeof onCLS === 'function') {
      onCLS((metric) => {
        if (metric && typeof metric.value === 'number') {
          dispatchMetric('cls', metric.value);
        }
      });
    }
    if (typeof onINP === 'function') {
      onINP((metric) => {
        if (metric && typeof metric.value === 'number') {
          dispatchMetric('inp', metric.value);
        }
      });
    }
    if (typeof onTTFB === 'function') {
      onTTFB((metric) => {
        if (metric && typeof metric.value === 'number') {
          dispatchMetric('ttfb', metric.value);
        }
      });
    }
    if (typeof onFCP === 'function') {
      onFCP((metric) => {
        if (metric && typeof metric.value === 'number') {
          dispatchMetric('fcp', metric.value);
        }
      });
    }
  } catch {
  }

  if (typeof performance !== 'undefined' && typeof performance.getEntriesByType === 'function') {
    const navEntries = performance.getEntriesByType('navigation');
    if (navEntries.length > 0) {
      const nav = navEntries[0];
      const ttfb = nav.responseStart - nav.requestStart;
      if (ttfb >= 0 && window.__vitals.ttfb === null) {
        dispatchMetric('ttfb', ttfb);
      }
    }
  }

  if (typeof PerformanceObserver === 'undefined') {
    return;
  }

  const observeType = (entryType, callback) => {
    try {
      if (PerformanceObserver.supportedEntryTypes && !PerformanceObserver.supportedEntryTypes.includes(entryType)) {
        return;
      }
      const observer = new PerformanceObserver((list) => {
        const entries = list.getEntries();
        for (let i = 0; i < entries.length; i++) {
          const entry = entries[i];
          if (entry) {
            callback(entry);
          }
        }
      });
      observer.observe({ type: entryType, buffered: true });
    } catch {
      return;
    }
  };

  observeType('first-input', (entry) => {
    if (!entry || typeof entry.processingStart !== 'number' || typeof entry.startTime !== 'number') {
      return;
    }
    const delay = entry.processingStart - entry.startTime;
    if (!Number.isNaN(delay) && delay >= 0) {
      dispatchMetric('fid', delay);
    }
  });
};

export const getVitalsSnapshot = () => {
  if (typeof window === 'undefined' || !window.__vitals) {
    return { lcp: 0, fid: 0, cls: 0, ttfb: 0, inp: 0 };
  }
  return {
    lcp: window.__vitals.lcp ?? 0,
    fid: window.__vitals.fid ?? 0,
    cls: window.__vitals.cls ?? 0,
    ttfb: window.__vitals.ttfb ?? 0,
    inp: window.__vitals.inp ?? 0,
  };
};
