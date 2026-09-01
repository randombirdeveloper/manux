self.addEventListener('push', function(event) {
    if (!event.data) return;
    var data = event.data.json();
    var options = {
        body: data.body || '',
        icon: data.icon || '/assets/images/logo.png',
        data: { url: data.url || '/' }
    };
    event.waitUntil(self.registration.showNotification(data.title || 'Notification', options));
});

self.addEventListener('notificationclick', function(event) {
    event.notification.close();
    if (event.notification.data && event.notification.data.url) {
        event.waitUntil(clients.openWindow(event.notification.data.url));
    }
});
