(function () {
    'use strict';

    if (!('serviceWorker' in navigator)) {
        return;
    }

    window.addEventListener('load', function () {
        navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function () { return null; });
    });

    var thread = document.querySelector('[data-live-thread]');
    if (!thread || !('indexedDB' in window)) {
        return;
    }

    var request = indexedDB.open('forum-offline', 1);
    request.onupgradeneeded = function (event) {
        var database = event.target.result;
        if (!database.objectStoreNames.contains('threads')) {
            database.createObjectStore('threads', { keyPath: 'url' });
        }
    };
    request.onsuccess = function (event) {
        var database = event.target.result;
        var transaction = database.transaction('threads', 'readwrite');
        transaction.objectStore('threads').put({
            url: window.location.pathname,
            title: document.title,
            html: thread.outerHTML,
            saved_at: new Date().toISOString()
        });
    };
}());
