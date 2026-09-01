document.addEventListener('DOMContentLoaded', function() {
    var pushContainer = document.querySelector('[data-push-notifications]');
    if (!pushContainer) return;

    var subscribeUrl = pushContainer.dataset.subscribeUrl;
    if ('serviceWorker' in navigator && 'PushManager' in window) {
        navigator.serviceWorker.register('/assets/js/sw.js').then(function(registration) {
            var btn = pushContainer.querySelector('[data-push-subscribe-btn]');
            if (btn) {
                btn.addEventListener('click', function() {
                    Notification.requestPermission().then(function(permission) {
                        if (permission === 'granted') {
                            pushContainer.setAttribute('data-push-status', 'granted');
                        }
                    });
                });
            }
        });
    }
});
