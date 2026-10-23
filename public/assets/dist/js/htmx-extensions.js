(function () {
    'use strict';

    function refreshCsrfToken(callback) {
        var xhr = new XMLHttpRequest();
        xhr.open('GET', '/api/v1/csrf-token', true);
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.onreadystatechange = function () {
            if (xhr.readyState === 4) {
                if (xhr.status >= 200 && xhr.status < 300) {
                    try {
                        var res = JSON.parse(xhr.responseText);
                        var token = res.token || (res.data && res.data.token);
                        if (token) {
                            var meta = document.querySelector('meta[name="csrf-token"]');
                            if (!meta) {
                                meta = document.createElement('meta');
                                meta.name = 'csrf-token';
                                document.head.appendChild(meta);
                            }
                            meta.content = token;
                            var inputs = document.querySelectorAll('input[name="_token"], input[name="csrf_token"]');
                            for (var i = 0; i < inputs.length; i++) {
                                inputs[i].value = token;
                            }
                            if (typeof callback === 'function') {
                                callback(token);
                            }
                            return;
                        }
                    } catch (e) {
                    }
                }
                if (typeof callback === 'function') {
                    callback(null);
                }
            }
        };
        xhr.send();
    }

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

        if (status === 419) {
            event.detail.shouldSwap = false;
            event.detail.isError = false;
            var requestConfig = event.detail.requestConfig;
            if (requestConfig && !requestConfig._csrfRetried && window.htmx) {
                requestConfig._csrfRetried = true;
                refreshCsrfToken(function (newToken) {
                    if (newToken) {
                        if (requestConfig.headers) {
                            requestConfig.headers['X-CSRF-Token'] = newToken;
                        }
                        var verb = requestConfig.verb || 'GET';
                        var path = requestConfig.path;
                        if (path && window.htmx.ajax) {
                            window.htmx.ajax(verb, path, {
                                target: event.detail.target,
                                swap: event.detail.swapConfig ? event.detail.swapConfig.swapStyle : 'innerHTML',
                                headers: requestConfig.headers,
                                values: requestConfig.parameters,
                                source: event.detail.elt
                            });
                        }
                    } else {
                        var liveConfig = document.querySelector('[data-live-config]');
                        if (window.AppNotify && liveConfig && liveConfig.dataset.csrfFailed) {
                            window.AppNotify.warning(liveConfig.dataset.csrfFailed, liveConfig.dataset.errorTitle);
                        }
                    }
                });
            }
            return;
        }

        if (status === 403 || status === 404) {
            if (isBoosted || isMainTarget) {
                var responseText = event.detail.xhr ? (event.detail.xhr.responseText || '') : '';
                var requestPath = (event.detail.pathInfo && event.detail.pathInfo.requestPath) || (event.detail.requestConfig && event.detail.requestConfig.path);
                if (responseText.indexOf('maintenance-body') !== -1 && typeof document !== 'undefined' && document.body && document.body.classList.contains('site-shell')) {
                    event.detail.shouldSwap = false;
                    event.detail.isError = false;
                    if (requestPath && typeof window !== 'undefined' && window.location) {
                        window.location.href = requestPath;
                    }
                    return;
                }
                event.detail.shouldSwap = true;
                event.detail.isError = false;
            }
        }
    });

    document.addEventListener('htmx:responseError', function (event) {
        var status = event.detail && event.detail.xhr ? event.detail.xhr.status : 0;
        if (status === 419) {
            return;
        }
        var config = document.querySelector('[data-live-config]');
        if (window.AppNotify && config) {
            window.AppNotify.error(config.dataset.requestFailed, config.dataset.errorTitle);
        }
    });
}());
