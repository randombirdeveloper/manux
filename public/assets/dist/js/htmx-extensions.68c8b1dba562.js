(function () {
    'use strict';

    document.addEventListener('htmx:configRequest', function (event) {
        var token = document.querySelector('meta[name="csrf-token"]');
        if (token && event.detail && event.detail.headers) {
            event.detail.headers['X-CSRF-Token'] = token.content;
        }
    });

    document.addEventListener('htmx:responseError', function (event) {
        var config = document.querySelector('[data-live-config]');
        if (window.AppNotify && config) {
            window.AppNotify.error(config.dataset.requestFailed, config.dataset.errorTitle);
        }
    });
}());
