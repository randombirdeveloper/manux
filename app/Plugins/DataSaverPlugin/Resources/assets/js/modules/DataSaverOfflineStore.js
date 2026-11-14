const DB_NAME = 'forum-offline';
const DB_VERSION = 2;
const STORE_NAME = 'threads';
const MAX_ITEMS = 50;

let dbInstance = null;

export function openDatabase() {
    if (dbInstance) return Promise.resolve(dbInstance);

    return new Promise((resolve, reject) => {
        if (typeof indexedDB === 'undefined') {
            resolve(null);
            return;
        }

        const req = indexedDB.open(DB_NAME, DB_VERSION);
        req.onupgradeneeded = (e) => {
            const db = e.target.result;
            if (e.oldVersion < 2) {
                if (db.objectStoreNames.contains('offline_pages')) {
                    db.deleteObjectStore('offline_pages');
                }
                if (db.objectStoreNames.contains('dom_cache')) {
                    db.deleteObjectStore('dom_cache');
                }
            }
            if (!db.objectStoreNames.contains(STORE_NAME)) {
                db.createObjectStore(STORE_NAME, { keyPath: 'id' });
            }
        };
        req.onsuccess = () => {
            dbInstance = req.result;
            resolve(dbInstance);
        };
        req.onerror = () => reject(req.error);
    });
}

export function notifyDataSaver(text, icon = 'info') {
    if (typeof window.AppNotify?.toast === 'function') {
        window.AppNotify.toast(text, icon);
        return;
    }
    if (typeof window.Swal !== 'undefined' && typeof window.Swal.fire === 'function') {
        window.Swal.fire({
            title: text,
            icon: icon,
            timer: 3000,
            showConfirmButton: false,
            toast: true,
            position: 'top-end'
        });
        return;
    }
    window.dispatchEvent(new CustomEvent('data-saver-notification', { detail: { message: text, type: icon } }));
}

export function getSavedThreadsCount(db) {
    return new Promise((resolve) => {
        if (!db) {
            resolve(0);
            return;
        }
        const tx = db.transaction(STORE_NAME, 'readonly');
        const store = tx.objectStore(STORE_NAME);
        const req = store.count();
        req.onsuccess = () => resolve(req.result);
        req.onerror = () => resolve(0);
    });
}

export function getAllSavedThreads() {
    return openDatabase().then(db => {
        if (!db) return Promise.resolve([]);
        return new Promise((resolve) => {
            const tx = db.transaction(STORE_NAME, 'readonly');
            const store = tx.objectStore(STORE_NAME);
            const req = store.getAll();
            req.onsuccess = () => resolve(req.result || []);
            req.onerror = () => resolve([]);
        });
    });
}

export function deleteSavedThread(threadId) {
    return openDatabase().then(db => {
        if (!db) return Promise.resolve();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(STORE_NAME, 'readwrite');
            const store = tx.objectStore(STORE_NAME);
            const req = store.delete(threadId);
            req.onsuccess = resolve;
            req.onerror = () => reject(req.error);
        });
    });
}

export async function saveThreadForOffline(threadId) {
    let i18n = window.DataSaverI18n || null;
    if (!i18n && typeof document !== 'undefined') {
        const el = document.getElementById('data-saver-i18n');
        if (el) {
            try {
                i18n = JSON.parse(el.textContent || '{}');
                window.DataSaverI18n = i18n;
            } catch {}
        }
    }
    i18n = i18n || {};
    try {
        const db = await openDatabase();
        if (!db) return;
        const count = await getSavedThreadsCount(db);
        if (count >= MAX_ITEMS) {
            const quotaMsg = i18n.offline_storage_full || 'Offline storage quota exceeded (Maximum 50 pages).';
            notifyDataSaver(quotaMsg, 'warning');
            return;
        }

        const offlineTpl = window.__appConfig?.api?.threadOfflineTemplate || '';
        if (!offlineTpl) return;
        const res = await fetch(offlineTpl.replace(':id', String(threadId)) + '?page=1', {
            headers: { 'Accept': 'application/json' }
        });
        if (!res.ok) throw new Error('API request failed');

        const payload = await res.json();
        const tx = db.transaction(STORE_NAME, 'readwrite');
        const store = tx.objectStore(STORE_NAME);

        store.put({
            id: threadId,
            title: payload.thread?.title || '',
            savedAt: new Date().toISOString(),
            payload: payload
        });

        await new Promise((resolve, reject) => {
            tx.oncomplete = resolve;
            tx.onerror = () => reject(tx.error);
        });

        const successMsg = i18n.offline_saved_success || '';
        notifyDataSaver(successMsg, 'success');
    } catch (_) {
        const errorMsg = i18n.offline_save_error || '';
        notifyDataSaver(errorMsg, 'error');
    }
}
