import { vi } from 'vitest';

export const makeCtx = ({
  method = 'GET',
  boosted,
  isBoosted,
  restore = false,
  target = document.getElementById('main-content'),
  status,
  url = '',
  text = '',
  source = document.body,
  headers = {},
} = {}) => {
  const requestHeaders = { ...headers };
  const shouldBoost = boosted !== undefined ? boosted : (isBoosted !== undefined ? isBoosted : true);
  if (shouldBoost) requestHeaders['HX-Boosted'] = 'true';
  if (restore) requestHeaders['HX-History-Restore-Request'] = 'true';

  const ctx = {
    sourceElement: source,
    target,
    swap: 'innerHTML',
    request: { method, action: url, headers: requestHeaders, abort: vi.fn() },
    text,
  };

  if (status !== undefined) {
    ctx.response = { status, headers: new Headers(), raw: { url } };
  }

  return ctx;
};

export const htmxEvent = (name, ctx, extraDetail = {}) => new CustomEvent(name, {
  bubbles: true,
  cancelable: true,
  detail: { ctx, ...extraDetail },
});

export const abortError = () => Object.assign(new Error('aborted'), { name: 'AbortError' });

