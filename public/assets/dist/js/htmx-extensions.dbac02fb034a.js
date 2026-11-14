(function () {
    'use strict';

    if (window.__htmxExtensionsBound) {
        return;
    }
    window.__htmxExtensionsBound = true;

    var CSRF_HEADER = 'X-CSRF-Token';
    var CSRF_RETRY_HEADER = 'X-CSRF-Retry';
    var CSRF_STATUS = 419;
    var CSRF_ENDPOINT = '/api/v1/csrf-token';
    var TOKEN_INPUT_SELECTOR = 'input[name="_token"], input[name="csrf_token"]';

    function csrfMeta() {
        return document.querySelector('meta[name="csrf-token"]');
    }

    function navigationConfig() {
        return document.querySelector('meta[name="navigation-config"]') || document.querySelector('[data-live-config]');
    }

    function csrfEndpoint() {
        var config = navigationConfig();
        return (config && config.dataset && config.dataset.csrfUrl) || CSRF_ENDPOINT;
    }

    function notify(level, messageKey) {
        var config = navigationConfig();
        if (!window.AppNotify || !config || !config.dataset || !config.dataset[messageKey]) {
            return;
        }
        window.AppNotify[level](config.dataset[messageKey], config.dataset.errorTitle);
    }

    function applyToken(token) {
        var meta = csrfMeta();
        if (!meta) {
            meta = document.createElement('meta');
            meta.name = 'csrf-token';
            document.head.appendChild(meta);
        }
        meta.content = token;
        document.querySelectorAll(TOKEN_INPUT_SELECTOR).forEach(function (input) {
            input.value = token;
        });
    }

    function refreshCsrfToken() {
        var endpoint = csrfEndpoint();
        var signal = typeof AbortSignal !== 'undefined' && typeof AbortSignal.timeout === 'function' ? AbortSignal.timeout(5000) : undefined;
        return fetch(endpoint, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
            signal: signal
        })
            .then(function (response) {
                return response.ok ? response.json() : null;
            })
            .then(function (body) {
                var token = body && (body.token || (body.data && body.data.token));
                if (token) {
                    applyToken(token);
                }
                return token || null;
            })
            .catch(function () {
                notify('warning', 'csrfFailed');
                return null;
            });
    }

    function requestValues(ctx) {
        var body = ctx.request.body;
        if (body instanceof FormData || body instanceof URLSearchParams) {
            return Object.fromEntries(body.entries());
        }
        return {};
    }

    function retryRequest(ctx, token) {
        var headers = {};
        headers[CSRF_HEADER] = token;
        headers[CSRF_RETRY_HEADER] = '1';
        return window.htmx.ajax(ctx.request.method, ctx.request.action, {
            source: ctx.sourceElement,
            target: ctx.target,
            swap: ctx.swap,
            select: ctx.select,
            headers: headers,
            values: requestValues(ctx)
        });
    }

    document.addEventListener('htmx:config:request', function (event) {
        var ctx = event.detail && event.detail.ctx;
        var meta = csrfMeta();
        if (ctx && ctx.request && meta) {
            ctx.request.headers[CSRF_HEADER] = meta.content;
        }
    });

    document.addEventListener('htmx:after:request', function (event) {
        var ctx = event.detail && event.detail.ctx;
        if (!ctx || !ctx.response || ctx.response.status !== CSRF_STATUS) {
            return;
        }
        event.preventDefault();
        if (ctx.request.headers[CSRF_RETRY_HEADER] || !window.htmx) {
            notify('warning', 'csrfFailed');
            return;
        }
        refreshCsrfToken().then(function (token) {
            if (!token) {
                notify('warning', 'csrfFailed');
                return;
            }
            retryRequest(ctx, token);
        });
    });

    document.addEventListener('htmx:response:error', function (event) {
        var ctx = event.detail && event.detail.ctx;
        if (!ctx || !ctx.response || ctx.response.status === CSRF_STATUS) {
            return;
        }
        notify('error', 'requestFailed');
    });
}());
