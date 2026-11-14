import { describe, it, expect, beforeEach, afterEach, vi } from 'vitest';
import {
  handleNavigationErrorPolicy,
  canFallbackToFullPage,
  triggerFullPageFallback,
  clearFallbackAttempt,
  getNavigationConfig,
  showNavigationNotification
} from '../../themes/default/assets/js/navigation/navigation-error-policy.js';
import { makeCtx } from './helpers/htmx-ctx.js';

describe('navigation-error-policy', () => {
  beforeEach(() => {
    document.head.innerHTML = `
      <meta name="navigation-config"
            data-failed="Page failed to load"
            data-offline="You are offline"
            data-retrying="Retrying..."
            data-session-expired="Session expired"
            data-request-failed="Action failed"
            data-error-title="Navigation Error"
            data-csrf-failed="CSRF mismatch"
            data-csrf-url="/api/v1/csrf-token">
    `;
    document.body.innerHTML = '<main id="main-content"></main>';
    sessionStorage.clear();
    window.AppNotify = {
      error: vi.fn(),
      warning: vi.fn(),
      info: vi.fn(),
    };
    window.Swal = {
      fire: vi.fn(),
    };
    vi.stubGlobal('location', {
      href: 'http://localhost/topics',
    });
  });

  afterEach(() => {
    vi.restoreAllMocks();
    sessionStorage.clear();
  });

  it('reads navigation configuration from meta element', () => {
    const config = getNavigationConfig();
    expect(config.failed).toBe('Page failed to load');
    expect(config.offline).toBe('You are offline');
    expect(config.csrfUrl).toBe('/api/v1/csrf-token');
  });

  it('notifies warning on 401 unauthorized', () => {
    const ctx = makeCtx({ status: 401 });
    handleNavigationErrorPolicy(ctx);
    expect(window.AppNotify.warning).toHaveBeenCalledWith(
      'Session expired',
      'Navigation Error'
    );
  });

  it('notifies error on 403 for non-boosted fragment requests', () => {
    const ctx = makeCtx({ status: 403, isBoosted: false, target: document.createElement('div') });
    handleNavigationErrorPolicy(ctx);
    expect(window.AppNotify.error).toHaveBeenCalledWith(
      'Action failed',
      'Navigation Error'
    );
  });

  it('does not notify for boosted 403/404 as error page is swapped into main', () => {
    const ctx = makeCtx({ status: 404, isBoosted: true });
    handleNavigationErrorPolicy(ctx);
    expect(window.AppNotify.error).not.toHaveBeenCalled();
  });

  it('ignores 419 CSRF expired so csrf handler can retry', () => {
    const ctx = makeCtx({ status: 419 });
    handleNavigationErrorPolicy(ctx);
    expect(window.AppNotify.error).not.toHaveBeenCalled();
    expect(window.AppNotify.warning).not.toHaveBeenCalled();
  });

  it('handles 429 rate limit with retry after header', () => {
    const ctx = makeCtx({ status: 429 });
    ctx.response.headers = new Headers({ 'Retry-After': '10' });
    handleNavigationErrorPolicy(ctx);
    expect(window.AppNotify.warning).toHaveBeenCalledWith(
      'Retrying... (10s)',
      'Navigation Error'
    );
  });

  it('allows exactly 1 full page fallback on 500 for boosted GET navigations', () => {
    const ctx = makeCtx({
      method: 'GET',
      url: '/topics/general',
      status: 500,
      isBoosted: true,
    });

    expect(canFallbackToFullPage(ctx)).toBe(true);
    handleNavigationErrorPolicy(ctx);
    expect(window.location.href).toBe('/topics/general');

    expect(canFallbackToFullPage(ctx)).toBe(false);
    handleNavigationErrorPolicy(ctx);
    expect(window.AppNotify.error).toHaveBeenCalledWith(
      'Page failed to load',
      'Navigation Error'
    );
  });

  it('shows error notification immediately on 500 for fragment requests', () => {
    const ctx = makeCtx({
      method: 'POST',
      url: '/api/v1/posts',
      status: 500,
      isBoosted: false,
      target: document.createElement('div'),
    });

    expect(canFallbackToFullPage(ctx)).toBe(false);
    handleNavigationErrorPolicy(ctx);
    expect(window.AppNotify.error).toHaveBeenCalledWith(
      'Action failed',
      'Navigation Error'
    );
  });

  it('shows offline notification when navigator is offline', () => {
    vi.stubGlobal('navigator', { onLine: false });
    const ctx = makeCtx({ status: 503, isBoosted: true });
    handleNavigationErrorPolicy(ctx);
    expect(window.AppNotify.error).toHaveBeenCalledWith(
      'You are offline',
      'Navigation Error'
    );
  });

  it('remains silent when request was aborted or superseded', () => {
    const ctx = makeCtx({ status: 0, superseded: true });
    handleNavigationErrorPolicy(ctx, { error: { name: 'AbortError' } });
    expect(window.AppNotify.error).not.toHaveBeenCalled();
    expect(window.AppNotify.warning).not.toHaveBeenCalled();
  });

  it('clears fallback attempt counter upon request', () => {
    const ctx = makeCtx({
      method: 'GET',
      url: '/test-page',
      status: 500,
      isBoosted: true,
    });
    triggerFullPageFallback(ctx);
    expect(canFallbackToFullPage(ctx)).toBe(false);
    clearFallbackAttempt('/test-page');
    expect(canFallbackToFullPage(ctx)).toBe(true);
  });
});
