(function (root, factory) {
    if (typeof define === 'function' && define.amd) {
        define([], factory);
    } else if (typeof module === 'object' && module.exports) {
        module.exports = factory();
    } else {
        root.AdminDirtyForms = factory();
    }
})(typeof self !== 'undefined' ? self : this, function () {
    'use strict';

    let dirtyBypassed = false;

    function getMetaConfig() {
        const meta = document.querySelector('meta[data-swal-config]');
        return {
            title: meta?.dataset?.swalUnsavedTitle || '',
            text: meta?.dataset?.swalUnsavedText || '',
            leave: meta?.dataset?.swalUnsavedLeave || '',
            stay: meta?.dataset?.swalUnsavedStay || ''
        };
    }

    function isFormDirty(form) {
        if (!form || form.dataset.ignoreDirty === 'true') return false;
        const elements = form.elements;
        for (let i = 0; i < elements.length; i++) {
            const el = elements[i];
            if (el.disabled || el.dataset.ignoreDirty === 'true') continue;
            const type = (el.type || '').toLowerCase();
            if (type === 'submit' || type === 'button' || type === 'reset' || type === 'hidden') continue;
            if (type === 'checkbox' || type === 'radio') {
                if (el.checked !== el.defaultChecked) return true;
            } else if (el.tagName === 'SELECT') {
                for (let j = 0; j < el.options.length; j++) {
                    if (el.options[j].selected !== el.options[j].defaultSelected) return true;
                }
            } else if (el.value !== el.defaultValue) {
                return true;
            }
        }
        return false;
    }

    function isAnyFormDirty() {
        const forms = document.querySelectorAll('form:not([data-ignore-dirty="true"])');
        for (let i = 0; i < forms.length; i++) {
            if (isFormDirty(forms[i])) return true;
        }
        return false;
    }

    function updateFormDirtyState(form) {
        if (!form) return;
        const dirty = isFormDirty(form);
        form.classList.toggle('is-form-dirty', dirty);
        const bar = form.querySelector('.admin-sticky-save-bar') || document.querySelector('.admin-sticky-save-bar');
        if (bar) {
            bar.classList.toggle('is-visible', dirty);
        }
    }

    function promptDirty() {
        if (dirtyBypassed || !isAnyFormDirty()) return Promise.resolve(true);
        const cfg = getMetaConfig();
        if (window.Swal && typeof window.Swal.fire === 'function') {
            return window.Swal.fire({
                title: cfg.title,
                text: cfg.text,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: cfg.leave,
                cancelButtonText: cfg.stay,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#475569'
            }).then((res) => !!res.isConfirmed);
        }
        return Promise.resolve(true);
    }

    function bindDirtyForms(base) {
        const root = base || document;
        const forms = root.querySelectorAll ? root.querySelectorAll('form') : [];
        for (let k = 0; k < forms.length; k++) {
            const form = forms[k];
            if (form.dataset.dirtyBound === 'true') continue;
            form.dataset.dirtyBound = 'true';
            form.addEventListener('input', function () { updateFormDirtyState(form); });
            form.addEventListener('change', function () { updateFormDirtyState(form); });
            form.addEventListener('submit', function () {
                form.classList.remove('is-form-dirty');
                const bar = form.querySelector('.admin-sticky-save-bar') || document.querySelector('.admin-sticky-save-bar');
                if (bar) bar.classList.remove('is-visible');
            });
        }
    }

    function isBypassed() {
        return dirtyBypassed;
    }

    function setBypassed(bypassed) {
        dirtyBypassed = Boolean(bypassed);
    }

    return {
        getMetaConfig,
        isFormDirty,
        isAnyFormDirty,
        updateFormDirtyState,
        promptDirty,
        bindDirtyForms,
        isBypassed,
        setBypassed
    };
});

