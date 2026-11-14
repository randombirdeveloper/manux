export const HtmxEvent = Object.freeze({
  configRequest: 'htmx:config:request',
  beforeRequest: 'htmx:before:request',
  afterRequest: 'htmx:after:request',
  beforeSwap: 'htmx:before:swap',
  afterSwap: 'htmx:after:swap',
  afterSettle: 'htmx:after:settle',
  beforeCleanup: 'htmx:before:cleanup',
  afterInit: 'htmx:after:init',
  responseError: 'htmx:response:error',
  error: 'htmx:error',
  beforeHistoryRestore: 'htmx:before:history:restore',
  headBeforeAdd: 'htmx:head:before:add',
  headBeforeRemove: 'htmx:head:before:remove',
});

export const AppEvent = Object.freeze({
  beforePageChange: 'app:beforePageChange',
  pageReady: 'app:pageReady',
  cleanup: 'app:cleanup',
  historyRestored: 'app:historyRestored',
  assetLoadError: 'app:assetLoadError',
});

export const HtmxHeader = Object.freeze({
  boosted: 'HX-Boosted',
  historyRestore: 'HX-History-Restore-Request',
  requestType: 'HX-Request-Type',
});

export const HttpHeaderName = Object.freeze({
  csrfToken: 'X-CSRF-Token',
  layoutVersion: 'X-Layout-Version',
});

export const HttpStatus = Object.freeze({
  ok: 200,
  unauthorized: 401,
  forbidden: 403,
  notFound: 404,
  requestTimeout: 408,
  csrfExpired: 419,
  unprocessableEntity: 422,
  tooManyRequests: 429,
  serverError: 500,
});

export const HttpMethod = Object.freeze({
  get: 'GET',
});

export const PageNavigationTimeoutMs = 15000;

