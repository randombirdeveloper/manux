(function () {
    'use strict';

    if (!('serviceWorker' in navigator)) {
        return;
    }

    var DB_NAME = 'forum-offline-v2';
    var DB_VERSION = 2;

    function openDatabase() {
        return new Promise(function (resolve, reject) {
            if (!('indexedDB' in window)) {
                reject(new Error('IndexedDB not supported'));
                return;
            }
            var request = indexedDB.open(DB_NAME, DB_VERSION);
            request.onupgradeneeded = function (event) {
                var db = event.target.result;
                if (!db.objectStoreNames.contains('threads')) {
                    db.createObjectStore('threads', { keyPath: 'url' });
                }
                if (!db.objectStoreNames.contains('mutations')) {
                    db.createObjectStore('mutations', { keyPath: 'client_mutation_id' });
                }
            };
            request.onsuccess = function (event) {
                resolve(event.target.result);
            };
            request.onerror = function (event) {
                reject(event.target.error);
            };
        });
    }

    function queueMutation(actionType, payload) {
        var mutationId = 'mut_' + Date.now() + '_' + Math.random().toString(36).substring(2, 9);
        var mutation = {
            client_mutation_id: mutationId,
            action_type: actionType,
            payload: payload,
            created_at: new Date().toISOString()
        };

        return openDatabase().then(function (db) {
            return new Promise(function (resolve, reject) {
                var tx = db.transaction('mutations', 'readwrite');
                var store = tx.objectStore('mutations');
                var req = store.put(mutation);
                req.onsuccess = function () { resolve(mutation); };
                req.onerror = function () { reject(req.error); };
            });
        });
    }

    function getPendingMutations() {
        return openDatabase().then(function (db) {
            return new Promise(function (resolve, reject) {
                var tx = db.transaction('mutations', 'readonly');
                var store = tx.objectStore('mutations');
                var req = store.getAll();
                req.onsuccess = function () { resolve(req.result || []); };
                req.onerror = function () { reject(req.error); };
            });
        });
    }

    function removeSyncedMutations(syncedIds) {
        if (!syncedIds || syncedIds.length === 0) {
            return Promise.resolve();
        }
        return openDatabase().then(function (db) {
            return new Promise(function (resolve, reject) {
                var tx = db.transaction('mutations', 'readwrite');
                var store = tx.objectStore('mutations');
                for (var i = 0; i < syncedIds.length; i++) {
                    store.delete(syncedIds[i]);
                }
                tx.oncomplete = function () { resolve(); };
                tx.onerror = function () { reject(tx.error); };
            });
        });
    }

    function syncOfflineMutations() {
        if (!navigator.onLine) {
            return Promise.resolve();
        }

        return getPendingMutations().then(function (mutations) {
            if (mutations.length === 0) {
                return null;
            }

            var syncUrl = window.__appConfig?.api?.pwaSync || document.querySelector('meta[name="pwa-sync-url"]')?.getAttribute('content') || '';
            if (!syncUrl) {
                return null;
            }

            return fetch(syncUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ mutations: mutations })
            })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data && data.success && data.data && data.data.synced_ids) {
                    return removeSyncedMutations(data.data.synced_ids);
                }
            })
            .catch(function () {
                return null;
            });
        });
    }

    function cacheCurrentThread() {
        var thread = document.querySelector('[data-live-thread]');
        if (!thread) {
            return;
        }

        openDatabase().then(function (db) {
            var tx = db.transaction('threads', 'readwrite');
            tx.objectStore('threads').put({
                url: window.location.pathname,
                title: document.title,
                html: thread.outerHTML,
                saved_at: new Date().toISOString()
            });
        }).catch(function () {
            return null;
        });
    }

    function notifyNetworkStatus(isOnline) {
        var eventName = isOnline ? 'app:online' : 'app:offline';
        window.dispatchEvent(new CustomEvent(eventName, { detail: { online: isOnline } }));

        if (typeof window.Swal === 'function') {
            var titleAttr = isOnline ? 'data-swal-online' : 'data-swal-offline';
            var element = document.querySelector('[' + titleAttr + ']');
            var message = element ? element.getAttribute(titleAttr) : (isOnline ? 'Online' : 'Offline');

            window.Swal.fire({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                icon: isOnline ? 'success' : 'info',
                title: message
            });
        }
    }

    window.addEventListener('load', function () {
        navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function () {
            return null;
        });
        cacheCurrentThread();
        syncOfflineMutations();
    });

    window.addEventListener('online', function () {
        notifyNetworkStatus(true);
        syncOfflineMutations();
    });

    window.addEventListener('offline', function () {
        notifyNetworkStatus(false);
    });

    window.PwaManager = {
        queueMutation: queueMutation,
        getPendingMutations: getPendingMutations,
        syncOfflineMutations: syncOfflineMutations,
        cacheCurrentThread: cacheCurrentThread
    };
}());
