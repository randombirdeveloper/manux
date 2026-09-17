(function () {
    'use strict';

    document.addEventListener('htmx:configRequest', function (event) {
        var token = document.querySelector('meta[name="csrf-token"]');
        if (token && event.detail && event.detail.headers) {
            event.detail.headers['X-CSRF-Token'] = token.content;
        }
    });

    document.addEventListener('htmx:beforeSwap', function (event) {
        var status = event.detail && event.detail.xhr ? event.detail.xhr.status : 0;
        var isBoosted = Boolean(event.detail && (event.detail.boosted || (event.detail.requestConfig && event.detail.requestConfig.boosted)));
        var target = event.detail ? event.detail.target : null;
        var isMainTarget = target === document.body || (target && target.id === 'main-content');

        if (status === 403 || status === 404) {
            if (isBoosted || isMainTarget) {
                event.detail.shouldSwap = true;
                event.detail.isError = false;
                var requestPath = (event.detail.pathInfo && event.detail.pathInfo.requestPath) || (event.detail.requestConfig && event.detail.requestConfig.path);
                if (requestPath && (isBoosted || isMainTarget) && typeof window !== 'undefined' && window.history && window.history.pushState) {
                    window.history.pushState({}, '', requestPath);
                }
            }
        }
    });

    document.addEventListener('htmx:responseError', function (event) {
        var config = document.querySelector('[data-live-config]');
        if (window.AppNotify && config) {
            window.AppNotify.error(config.dataset.requestFailed, config.dataset.errorTitle);
        }
    });
}());
