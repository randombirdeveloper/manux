import { HttpStatus, HttpMethod } from '../core/navigation-constants.js';
import { isPageNavigation, requestMethod, requestUrl, responseStatus } from '../core/htmx-request-info.js';

const FALLBACK_STORAGE_PREFIX = 'nav_fallback_';
const MAX_FALLBACK_ATTEMPTS = 1;

export const getNavigationConfig = () => {
  if (typeof document === 'undefined') return {};
  const meta = document.querySelector('meta[name="navigation-config"]')
    || document.querySelector('[data-live-config]')
    || document.querySelector('[data-swal-config]');
  return meta?.dataset || {};
};

export const showNavigationNotification = (type, message, title = '') => {
  if (typeof window === 'undefined') return;
  const config = getNavigationConfig();
  const alertTitle = title || config.errorTitle || message;
  if (window.AppNotify && typeof window.AppNotify[type] === 'function') {
    window.AppNotify[type](message, alertTitle);
    return;
  }
  if (typeof window.Swal?.fire === 'function') {
    window.Swal.fire({
      icon: type === 'warning' ? 'warning' : 'error',
      title: alertTitle,
      text: alertTitle !== message ? message : undefined,
      toast: true,
      position: 'top-end',
      showConfirmButton: false,
      timer: 4500,
      timerProgressBar: true,
    });
  }
};

const getFallbackAttempts = (url) => {
  if (typeof window === 'undefined' || !window.sessionStorage) return 0;
  try {
    const raw = window.sessionStorage.getItem(FALLBACK_STORAGE_PREFIX + url);
    return raw ? parseInt(raw, 10) || 0 : 0;
  } catch {
    return 0;
  }
};

const recordFallbackAttempt = (url) => {
  if (typeof window === 'undefined' || !window.sessionStorage) return;
  try {
    const count = getFallbackAttempts(url) + 1;
    window.sessionStorage.setItem(FALLBACK_STORAGE_PREFIX + url, String(count));
  } catch {
  }
};

export const clearFallbackAttempt = (url) => {
  if (typeof window === 'undefined' || !window.sessionStorage) return;
  try {
    window.sessionStorage.removeItem(FALLBACK_STORAGE_PREFIX + url);
  } catch {
  }
};

export const canFallbackToFullPage = (ctx) => {
  if (!isPageNavigation(ctx) || requestMethod(ctx) !== HttpMethod.get) {
    return false;
  }
  const url = requestUrl(ctx);
  if (!url) return false;
  return getFallbackAttempts(url) < MAX_FALLBACK_ATTEMPTS;
};

export const triggerFullPageFallback = (ctx) => {
  const url = requestUrl(ctx);
  if (!url || !canFallbackToFullPage(ctx)) return false;
  recordFallbackAttempt(url);
  window.location.href = url;
  return true;
};

export const handleNavigationErrorPolicy = (ctx, errorDetail = null) => {
  if (!ctx) return;
  const isAbort = errorDetail?.error?.name === 'AbortError' || ctx.superseded;
  if (isAbort) return;

  const config = getNavigationConfig();
  const status = responseStatus(ctx);
  const isBoosted = isPageNavigation(ctx);

  if (typeof navigator !== 'undefined' && navigator.onLine === false) {
    const offlineMsg = config.offline || '';
    if (offlineMsg) showNavigationNotification('error', offlineMsg);
    return;
  }

  if (status === HttpStatus.unauthorized) {
    const sessionExpired = config.sessionExpired || '';
    if (sessionExpired) showNavigationNotification('warning', sessionExpired);
    return;
  }

  if (status === HttpStatus.forbidden || status === HttpStatus.notFound) {
    if (!isBoosted) {
      const requestFailed = config.requestFailed || '';
      if (requestFailed) showNavigationNotification('error', requestFailed);
    }
    return;
  }

  if (status === HttpStatus.csrfExpired) {
    return;
  }

  if (status === HttpStatus.unprocessableEntity) {
    return;
  }

  if (status === HttpStatus.tooManyRequests) {
    const retryAfter = ctx.response?.headers?.get?.('Retry-After') || '';
    const retryingMsg = retryAfter ? (config.retrying || '') + ' (' + retryAfter + 's)' : (config.requestFailed || '');
    if (retryingMsg) showNavigationNotification('warning', retryingMsg);
    return;
  }

  if (status >= HttpStatus.serverError || status === 0 || errorDetail) {
    if (isBoosted && canFallbackToFullPage(ctx)) {
      triggerFullPageFallback(ctx);
      return;
    }
    const swal = document.querySelector('[data-swal-config]')?.dataset || {};
    const fallbackSwal = swal.swalReportFail || swal.swalError || '';
    const failedMsg = isBoosted ? (config.failed || config.requestFailed || fallbackSwal) : (config.requestFailed || fallbackSwal);
    if (failedMsg) showNavigationNotification('error', failedMsg);
  }
};
