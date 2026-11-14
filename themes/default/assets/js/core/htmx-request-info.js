import { HtmxHeader, HttpMethod } from './navigation-constants.js';

export const requestContext = (event) => event?.detail?.ctx ?? null;

export const requestHeader = (ctx, name) => ctx?.request?.headers?.[name];

export const requestMethod = (ctx) => String(ctx?.request?.method || HttpMethod.get).toUpperCase();

export const requestUrl = (ctx) => ctx?.request?.action || ctx?.response?.raw?.url || '';

export const responseStatus = (ctx) => ctx?.response?.status ?? 0;

export const responseUrl = (ctx) => ctx?.response?.raw?.url || '';

export const responseText = (ctx) => ctx?.text || '';

export const responseHeader = (ctx, name) => ctx?.response?.headers?.get?.(name) ?? null;

export const isBoostedRequest = (ctx) => requestHeader(ctx, HtmxHeader.boosted) === 'true';

export const isHistoryRestoreRequest = (ctx) => requestHeader(ctx, HtmxHeader.historyRestore) === 'true';

export const isMainTarget = (target) => Boolean(
  target
  && (target === document.body
    || target.id === 'main-content'
    || target.classList?.contains('site-main'))
);

export const isPageNavigation = (ctx) => Boolean(
  ctx && (isBoostedRequest(ctx) || isHistoryRestoreRequest(ctx) || isMainTarget(ctx.target))
);

export const isPageGetNavigation = (ctx) => isPageNavigation(ctx) && requestMethod(ctx) === HttpMethod.get;

export const requestNavigationId = (ctx) => ctx?.navigationId;

export const stampNavigationId = (ctx, navigationId) => {
  if (ctx) ctx.navigationId = navigationId;
};

export const swapTargetOf = (event) => event.detail?.ctx?.target ?? (event.target instanceof Element ? event.target : null);

