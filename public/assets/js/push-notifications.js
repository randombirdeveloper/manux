document.addEventListener('DOMContentLoaded', function() {
    var pushContainer = document.querySelector('[data-push-notifications]');
    if (!pushContainer) return;

    var subscribeUrl = pushContainer.dataset.subscribeUrl || '/api/v1/push/subscribe';
    var unsubscribeUrl = pushContainer.dataset.unsubscribeUrl || '/api/v1/push/unsubscribe';
    var keyUrl = pushContainer.dataset.keyUrl || '/api/v1/push/key';

    if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
        pushContainer.setAttribute('data-push-status', 'unsupported');
        return;
    }

    navigator.serviceWorker.register('/sw.js').then(function(registration) {
        var btn = pushContainer.querySelector('[data-push-subscribe-btn]');
        if (btn) {
            btn.addEventListener('click', function() {
                Notification.requestPermission().then(function(permission) {
                    if (permission === 'granted') {
                        fetch(keyUrl)
                            .then(function(res) { return res.json(); })
                            .then(function(data) {
                                var publicKey = data.public_key;
                                return registration.pushManager.subscribe({
                                    userVisibleOnly: true,
                                    applicationServerKey: urlBase64ToUint8Array(publicKey)
                                });
                            })
                            .then(function(subscription) {
                                return fetch(subscribeUrl, {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'Accept': 'application/json'
                                    },
                                    body: JSON.stringify(subscription)
                                });
                            })
                            .then(function() {
                                pushContainer.setAttribute('data-push-status', 'granted');
                                if (window.Swal) {
                                    Swal.fire({
                                        icon: 'success',
                                        title: btn.dataset.swalSuccessTitle || 'Success',
                                        text: btn.dataset.swalSuccessText || 'Subscribed'
                                    });
                                }
                            });
                    } else if (permission === 'denied') {
                        pushContainer.setAttribute('data-push-status', 'denied');
                        if (window.Swal) {
                            Swal.fire({
                                icon: 'error',
                                title: btn.dataset.swalErrorTitle || 'Error',
                                text: btn.dataset.swalErrorText || 'Permission denied'
                            });
                        }
                    }
                });
            });
        }
    });

    function urlBase64ToUint8Array(base64String) {
        var padding = '='.repeat((4 - base64String.length % 4) % 4);
        var base64 = (base64String + padding).replace(/\-/g, '+').replace(/_/g, '/');
        var rawData = window.atob(base64);
        var outputArray = new Uint8Array(rawData.length);
        for (var i = 0; i < rawData.length; ++i) {
            outputArray[i] = rawData.charCodeAt(i);
        }
        return outputArray;
    }
});
