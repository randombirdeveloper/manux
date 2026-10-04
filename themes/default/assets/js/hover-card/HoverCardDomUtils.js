export function getCardI18n() {
    try {
        return JSON.parse(document.getElementById('user-hover-card')?.dataset.i18n || '{}');
    } catch (_) {
        return {};
    }
}

export function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

export function resolveUrl(templateUrl, id) {
    return (templateUrl || '').replace(':id', String(id));
}

export function redirectToLogin() {
    const cardEl = document.getElementById('user-hover-card');
    const loginUrl = cardEl?.dataset.loginUrl || window.__appConfig?.routes?.login || '';
    if (loginUrl) {
        window.location.href = loginUrl + (loginUrl.includes('?') ? '&' : '?') + 'return_to=' + encodeURIComponent(window.location.pathname);
    }
}

export function showSwalNotice(icon, text, timer = 2200) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({ icon, text, timer, showConfirmButton: false });
    }
}
