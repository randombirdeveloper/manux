import { describe, it, expect, beforeEach, vi } from 'vitest';
import fs from 'fs';
import path from 'path';

describe('live-interactions', () => {
    let mockEventSources = [];

    beforeEach(() => {
        document.head.innerHTML = '<meta name="csrf-token" content="csrf-xyz">';
        document.body.innerHTML = `
            <div data-live-config
                 data-user-id="42"
                 data-mercure-hub="https://hub.example.com/.well-known/mercure"
                 data-topic-base="https://hub.example.com"
                 data-readers-label=":count reading"
                 data-typing-label=":user is typing...">
            </div>
            <div data-live-thread="99">
                <div data-live-presence></div>
                <textarea name="content"></textarea>
                <div data-vote-score="105">3</div>
            </div>
        `;

        mockEventSources = [];
        global.EventSource = vi.fn(function (url) {
            this.url = url;
            this.onmessage = null;
            this.close = vi.fn();
            mockEventSources.push(this);
        });

        window.AppNotify = {
            toast: vi.fn(),
        };

        const scriptContent = fs.readFileSync(
            path.resolve(__dirname, '../../resources/assets/js/live-interactions.js'),
            'utf-8'
        );
        new Function(scriptContent)();
    });

    it('subscribes to EventSource streams for the active thread', () => {
        expect(global.EventSource).toHaveBeenCalled();
        expect(mockEventSources.length).toBeGreaterThan(0);
        expect(mockEventSources[0].url).toContain('https://hub.example.com/.well-known/mercure');
    });

    it('renders presence badges when member update event arrives', () => {
        const es = mockEventSources[0];
        expect(es).toBeDefined();

        const messageEvent = {
            data: JSON.stringify({
                event: 'presence_update',
                members: [
                    { user_id: 42, username: 'alice' },
                    { user_id: 88, username: 'bob' },
                ],
            }),
        };

        es.onmessage(messageEvent);

        const presence = document.querySelector('[data-live-presence]');
        expect(presence.textContent).toContain('2 reading');
        expect(presence.textContent).toContain('alice');
        expect(presence.textContent).toContain('bob');
    });

    it('updates vote score in real time upon vote_updated event', () => {
        const es = mockEventSources[0];
        expect(es).toBeDefined();

        const voteEvent = {
            data: JSON.stringify({
                event: 'vote_updated',
                post_id: 105,
                score: 14,
            }),
        };

        es.onmessage(voteEvent);

        const scoreElement = document.querySelector('[data-vote-score="105"]');
        expect(scoreElement.textContent).toBe('14');
    });

    it('triggers toast notification when typing event arrives', () => {
        const es = mockEventSources[0];
        expect(es).toBeDefined();

        const typingEvent = {
            data: JSON.stringify({
                event: 'typing',
                username: 'alice',
            }),
        };

        es.onmessage(typingEvent);

        expect(window.AppNotify.toast).toHaveBeenCalledWith('alice is typing...', 'info');
    });

    it('closes all EventSource instances when app:cleanup is dispatched', () => {
        expect(mockEventSources.length).toBeGreaterThan(0);
        document.dispatchEvent(new CustomEvent('app:cleanup'));

        mockEventSources.forEach((es) => {
            expect(es.close).toHaveBeenCalled();
        });
        expect(window.__liveInteractionsActiveSources?.size).toBe(0);
    });
});

