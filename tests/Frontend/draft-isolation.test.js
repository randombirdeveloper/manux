import { beforeAll, beforeEach, describe, it, expect, vi } from 'vitest';
import fs from 'fs';
import path from 'path';
import { routePath } from './routes.js';

describe('draft-isolation', () => {
    const rawPostbit = fs.readFileSync(
        path.resolve(__dirname, '../../themes/default/assets/js/postbit.js'),
        'utf-8'
    );
    const postbitScript = rawPostbit.replace(/^\s*import\s+[^;]+;/gm, '');

    let storageStore = new Map();

    beforeAll(() => {
        const mockStorage = {
            getItem: vi.fn((key) => (storageStore.has(key) ? storageStore.get(key) : null)),
            setItem: vi.fn((key, value) => { storageStore.set(key, String(value)); }),
            removeItem: vi.fn((key) => { storageStore.delete(key); }),
            clear: vi.fn(() => { storageStore.clear(); }),
            key: vi.fn((index) => Array.from(storageStore.keys())[index] || null),
            get length() {
                return storageStore.size;
            },
        };
        Object.defineProperty(window, 'localStorage', { value: mockStorage, configurable: true, writable: true });
        Object.defineProperty(global, 'localStorage', { value: mockStorage, configurable: true, writable: true });
    });

    beforeEach(() => {
        storageStore.clear();
        delete window.__postbitScriptLoaded;
        delete window.initPostbit;
        document.head.innerHTML = '<meta name="user-id" content="42">';
        document.body.innerHTML = `
            <form id="reply-form" action="${routePath('posts.store', { threadId: 15 })}" method="POST">
                <textarea id="thread-reply-textarea" name="content"></textarea>
                <button type="submit" id="reply-submit-btn">Send</button>
            </form>
            <form id="logout-form" action="${routePath('logout')}" method="POST">
                <button type="submit" id="logout-btn">Logout</button>
            </form>
        `;
        window.history.pushState({}, '', routePath('threads.show', { id: 15 }));
    });

    it('saves and restores drafts scoped by user id', () => {
        new Function(postbitScript)();

        const textarea = document.querySelector('#thread-reply-textarea');
        textarea.value = 'Draft text for user 42';
        textarea.dispatchEvent(new Event('input'));

        expect(localStorage.getItem('forum_reply_draft_u42_thread_15')).toBe('Draft text for user 42');
        expect(localStorage.getItem('forum_reply_draft_thread_15')).toBeNull();

        textarea.value = '';
        delete textarea.dataset.draftBound;
        window.initPostbit();

        expect(textarea.value).toBe('Draft text for user 42');
    });

    it('does not store drafts for guests', () => {
        document.head.innerHTML = '<meta name="user-id" content="0">';
        new Function(postbitScript)();

        const textarea = document.querySelector('#thread-reply-textarea');
        textarea.value = 'Guest should not persist';
        textarea.dispatchEvent(new Event('input'));

        expect(localStorage.getItem('forum_reply_draft_u0_thread_15')).toBeNull();
        expect(localStorage.getItem('forum_reply_draft_thread_15')).toBeNull();
    });

    it('isolates drafts between different users', () => {
        storageStore.set('forum_reply_draft_u42_thread_15', 'Secret note of user 42');

        document.head.innerHTML = '<meta name="user-id" content="99">';
        new Function(postbitScript)();

        const textarea = document.querySelector('#thread-reply-textarea');
        expect(textarea.value).toBe('');
    });

    it('clears draft storage keys on logout form submit', () => {
        storageStore.set('forum_reply_draft_u42_thread_15', 'To be cleared');
        storageStore.set('forum_reply_draft_u42_thread_20', 'Another draft');
        storageStore.set('unrelated_key', 'keep_me');

        new Function(postbitScript)();

        const logoutForm = document.querySelector('#logout-form');
        logoutForm.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));

        expect(localStorage.getItem('forum_reply_draft_u42_thread_15')).toBeNull();
        expect(localStorage.getItem('forum_reply_draft_u42_thread_20')).toBeNull();
        expect(localStorage.getItem('unrelated_key')).toBe('keep_me');
    });

    it('isolates drafts between different tenants', () => {
        document.head.innerHTML = '<meta name="user-id" content="42"><meta name="tenant-id" content="7">';
        new Function(postbitScript)();

        const textarea = document.querySelector('#thread-reply-textarea');
        textarea.value = 'Tenant 7 Draft';
        textarea.dispatchEvent(new Event('input'));

        expect(localStorage.getItem('forum_reply_draft_t7_u42_thread_15')).toBe('Tenant 7 Draft');
        expect(localStorage.getItem('forum_reply_draft_u42_thread_15')).toBeNull();
    });

    it('isolates drafts for multi-language URLs and explicit data-thread-id', () => {
        document.body.innerHTML = `
            <form id="reply-form" data-thread-id="77" action="${routePath('posts.store', { threadId: 77 }, 'tr')}" method="POST">
                <textarea id="thread-reply-textarea" name="content"></textarea>
                <button type="submit" id="reply-submit-btn">Send</button>
            </form>
        `;
        window.history.pushState({}, '', routePath('threads.show', { id: 77 }, 'tr'));

        new Function(postbitScript)();

        const textarea = document.querySelector('#thread-reply-textarea');
        textarea.value = 'Turkish Thread Draft';
        textarea.dispatchEvent(new Event('input'));

        expect(localStorage.getItem('forum_reply_draft_u42_thread_77')).toBe('Turkish Thread Draft');
        expect(localStorage.getItem('forum_reply_draft_u42_thread_current')).toBeNull();
    });
});
