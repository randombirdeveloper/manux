(function () {
    'use strict';

    var root = document.querySelector('[data-live-thread]');
    var config = document.querySelector('[data-live-config]');
    if (!root || !config) {
        return;
    }

    var threadId = root.dataset.liveThread;
    var hub = config.dataset.mercureHub;
    var baseTopic = config.dataset.topicBase.replace(/\/$/, '') + '/realtime/threads/' + threadId;
    var presence = root.querySelector('[data-live-presence]');
    var textarea = root.querySelector('textarea[name="content"]');
    var streams = ['typing', 'presence', 'votes', 'notifications'];

    function csrfToken() {
        var token = document.querySelector('meta[name="csrf-token"]');
        return token ? token.content : '';
    }

    function renderPresence(members) {
        if (!presence) {
            return;
        }
        presence.replaceChildren();
        var label = document.createElement('span');
        label.textContent = config.dataset.readersLabel.replace(':count', String(members.length));
        presence.appendChild(label);
        members.forEach(function (member) {
            var badge = document.createElement('span');
            badge.className = 'badge px-2 py-1 rounded bg-dark-surface text-xs';
            badge.textContent = member.username || String(member.user_id);
            presence.appendChild(badge);
        });
    }

    function handleEvent(event) {
        var payload;
        try {
            payload = JSON.parse(event.data);
        } catch (error) {
            return;
        }
        if (payload.members) {
            renderPresence(payload.members);
        }
        if (payload.event === 'typing' && window.AppNotify) {
            window.AppNotify.toast(config.dataset.typingLabel.replace(':user', payload.username || ''), 'info');
        }
        if (payload.event === 'vote_updated') {
            var score = root.querySelector('[data-vote-score="' + payload.post_id + '"]');
            if (score) {
                score.textContent = String(payload.score);
            }
        }
    }

    if (hub && window.EventSource) {
        streams.forEach(function (stream) {
            var source = new EventSource(hub + '?topic=' + encodeURIComponent(baseTopic + '/' + stream));
            source.onmessage = handleEvent;
        });
    }

    fetch('/api/v1/threads/' + threadId + '/presence', { method: 'POST', headers: { 'X-CSRF-Token': csrfToken(), 'Accept': 'application/json' } })
        .then(function (response) { return response.json(); })
        .then(function (payload) { renderPresence(payload.data ? payload.data.members || [] : []); })
        .catch(function () { return null; });

    if (textarea) {
        var lastSent = 0;
        textarea.addEventListener('input', function () {
            var now = Date.now();
            if (now - lastSent < 1500) {
                return;
            }
            lastSent = now;
            fetch('/api/v1/threads/' + threadId + '/typing', { method: 'POST', headers: { 'X-CSRF-Token': csrfToken(), 'Accept': 'application/json' } }).catch(function () { return null; });
        });
    }
}());
