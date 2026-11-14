(function () {
    'use strict';

    var COOKIE_NAME = 'manux_cookie_consent';
    var STORAGE_KEY = 'manux_cookie_consent_state';

    function getRoot() {
        return document.getElementById('kvkk-consent-root');
    }

    function readCookie(name) {
        var prefix = name + '=';
        var parts = document.cookie ? document.cookie.split(';') : [];
        for (var i = 0; i < parts.length; i++) {
            var part = parts[i].trim();
            if (part.indexOf(prefix) === 0) {
                return part.substring(prefix.length);
            }
        }
        return null;
    }

    function parseStoredConsent(expectedVersion) {
        var raw = readCookie(COOKIE_NAME);
        if (!raw) {
            try {
                raw = window.localStorage.getItem(STORAGE_KEY);
            } catch (e) {
                raw = null;
            }
        }
        if (!raw) {
            return null;
        }
        try {
            var decoded = JSON.parse(decodeURIComponent(raw));
            if (!decoded || typeof decoded !== 'object') {
                return null;
            }
            if (expectedVersion && decoded.version !== expectedVersion) {
                return null;
            }
            return decoded;
        } catch (e) {
            return null;
        }
    }

    function writeClientConsent(consent, expiryDays) {
        var days = parseInt(expiryDays || '365', 10);
        if (isNaN(days) || days < 1) {
            days = 365;
        }
        var maxAge = days * 86400;
        var expires = new Date(Date.now() + maxAge * 1000).toUTCString();
        var serialized = encodeURIComponent(JSON.stringify(consent));
        document.cookie = COOKIE_NAME + '=' + serialized + '; Expires=' + expires + '; Max-Age=' + maxAge + '; Path=/; SameSite=Lax';
        try {
            window.localStorage.setItem(STORAGE_KEY, JSON.stringify(consent));
            window.localStorage.setItem('cookieUsingNotified', '1');
        } catch (e) {
        }
    }

    function syncCheckboxes(consent) {
        var inputs = document.querySelectorAll('[data-kvkk-category]');
        for (var i = 0; i < inputs.length; i++) {
            var input = inputs[i];
            var cat = input.getAttribute('data-kvkk-category');
            if (cat === 'necessary') {
                input.checked = true;
            } else if (consent && typeof consent[cat] === 'boolean') {
                input.checked = consent[cat];
            }
        }
    }

    function updateUiState(hasConsent, consent) {
        var banner = document.getElementById('kvkk-notice-bar') || document.getElementById('kvkk-cookie-banner');
        var floating = document.getElementById('kvkk-floating-trigger');
        var modal = document.getElementById('kvkk-consent-modal');

        if (banner) {
            if (hasConsent) {
                banner.classList.add('kvkk-hidden');
            } else {
                banner.classList.remove('kvkk-hidden');
            }
        }
        if (floating) {
            if (hasConsent) {
                floating.classList.remove('kvkk-hidden');
            } else {
                floating.classList.add('kvkk-hidden');
            }
        }
        if (modal && hasConsent) {
            modal.classList.add('kvkk-hidden');
        }
        var activeBadges = document.querySelectorAll('[data-kvkk-status-active]');
        for (var a = 0; a < activeBadges.length; a++) {
            activeBadges[a].classList.toggle('kvkk-hidden', !hasConsent);
        }
        var noneBadges = document.querySelectorAll('[data-kvkk-status-none]');
        for (var n = 0; n < noneBadges.length; n++) {
            noneBadges[n].classList.toggle('kvkk-hidden', Boolean(hasConsent));
        }
        if (consent) {
            syncCheckboxes(consent);
            document.documentElement.setAttribute(
                'data-cookie-marketing',
                consent.marketing ? 'granted' : 'denied'
            );
            document.documentElement.setAttribute(
                'data-cookie-analytics',
                consent.analytics ? 'granted' : 'denied'
            );
            document.documentElement.setAttribute(
                'data-cookie-functional',
                consent.functional ? 'granted' : 'denied'
            );
        }
    }

    function openModal() {
        var modal = document.getElementById('kvkk-consent-modal');
        if (modal) {
            modal.classList.remove('kvkk-hidden');
        }
    }

    function closeModal() {
        var modal = document.getElementById('kvkk-consent-modal');
        if (modal) {
            modal.classList.add('kvkk-hidden');
        }
    }

    function collectCustomPreferences(scopeRoot) {
        var result = {
            necessary: true,
            functional: false,
            analytics: false,
            marketing: false
        };
        var container = scopeRoot || document;
        var inputs = container.querySelectorAll('[data-kvkk-category]');
        if (!inputs.length && container !== document) {
            inputs = document.querySelectorAll('[data-kvkk-category]');
        }
        for (var i = 0; i < inputs.length; i++) {
            var input = inputs[i];
            var key = input.getAttribute('data-kvkk-category');
            if (key && key !== 'necessary') {
                result[key] = Boolean(input.checked);
            }
        }
        return result;
    }

    function getCsrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? (meta.getAttribute('content') || '') : '';
    }

    function submitDecision(mode, triggerEl) {
        var root = getRoot();
        var version = root ? (root.getAttribute('data-policy-version') || '1.0') : '1.0';
        var expiryDays = root ? (root.getAttribute('data-expiry-days') || '365') : '365';
        var apiSave = root ? (root.getAttribute('data-api-save') || '/api/v1/kvkk-compliance/save') : '/api/v1/kvkk-compliance/save';
        var toastMsg = root ? (root.getAttribute('data-toast-saved') || '') : '';

        var scopeRoot = triggerEl
            ? (triggerEl.closest('#kvkk-consent-modal') || triggerEl.closest('.kvkk-legal-card') || document)
            : document;
        var custom = collectCustomPreferences(scopeRoot);
        var payload = {
            mode: mode,
            version: version,
            necessary: true,
            functional: mode === 'accept_all' ? true : (mode === 'reject_optional' ? false : custom.functional),
            analytics: mode === 'accept_all' ? true : (mode === 'reject_optional' ? false : custom.analytics),
            marketing: mode === 'accept_all' ? true : (mode === 'reject_optional' ? false : custom.marketing),
            updated_at: new Date().toISOString()
        };

        writeClientConsent(payload, expiryDays);
        updateUiState(true, payload);
        if (toastMsg && typeof window.showToast === 'function') {
            window.showToast(toastMsg, 'success');
        }

        var headers = {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        };
        var csrf = getCsrfToken();
        if (csrf) {
            headers['X-CSRF-Token'] = csrf;
        }

        fetch(apiSave, {
            method: 'POST',
            headers: headers,
            credentials: 'same-origin',
            body: JSON.stringify(payload)
        }).then(function (res) {
            if (!res.ok) {
                return null;
            }
            return res.json();
        }).then(function (data) {
            if (data && data.consent) {
                writeClientConsent(data.consent, expiryDays);
                updateUiState(true, data.consent);
            }
        }).catch(function () {
        });
    }

    function initConsentManager() {
        var root = getRoot();
        if (!root) {
            return;
        }
        var expectedVersion = root.getAttribute('data-policy-version') || '1.0';
        var stored = parseStoredConsent(expectedVersion);
        if (stored) {
            updateUiState(true, stored);
        } else {
            updateUiState(false, null);
        }
    }

    document.addEventListener('change', function (event) {
        var target = event.target;
        if (!(target instanceof HTMLInputElement)) {
            return;
        }
        var cat = target.getAttribute('data-kvkk-category');
        if (!cat || cat === 'necessary') {
            return;
        }
        var peerInputs = document.querySelectorAll('[data-kvkk-category="' + cat + '"]');
        for (var i = 0; i < peerInputs.length; i++) {
            if (peerInputs[i] !== target) {
                peerInputs[i].checked = target.checked;
            }
        }
    });

    document.addEventListener('click', function (event) {
        var target = event.target;
        if (!(target instanceof Element)) {
            return;
        }

        var openTrigger = target.closest('[data-kvkk-open-modal]');
        if (openTrigger) {
            event.preventDefault();
            openModal();
            return;
        }

        var closeTrigger = target.closest('[data-kvkk-close-modal]');
        if (closeTrigger) {
            event.preventDefault();
            closeModal();
            return;
        }

        var actionBtn = target.closest('[data-kvkk-action]');
        if (actionBtn) {
            event.preventDefault();
            var action = actionBtn.getAttribute('data-kvkk-action');
            if (action === 'accept_all' || action === 'reject_optional' || action === 'save_custom') {
                submitDecision(action, actionBtn);
            }
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeModal();
        }
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initConsentManager);
    } else {
        initConsentManager();
    }

    document.addEventListener('htmx:after:swap', initConsentManager);
})();
