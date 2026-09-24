(function () {
    'use strict';

    var config = document.querySelector('[data-live-config]');
    if (!config) {
        return;
    }

    var root = document.querySelector('[data-live-thread]');
    var threadId = root ? root.dataset.liveThread : '';
    var userId = config.dataset.userId || '0';
    var hub = config.dataset.mercureHub;
    var baseTopic = config.dataset.topicBase.replace(/\/$/, '') + '/realtime/threads/' + threadId;
    var presence = root ? root.querySelector('[data-live-presence]') : null;
    var textarea = root ? root.querySelector('textarea[name="content"]') : null;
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
        if (payload.event === 'vote_updated' && root) {
            var score = root.querySelector('[data-vote-score="' + payload.post_id + '"]');
            if (score) {
                score.textContent = String(payload.score);
            }
        }
        if (payload.event === 'reaction.updated' && root) {
            var postEl = root.querySelector('[data-post-id="' + payload.post_id + '"]');
            if (postEl) {
                var reactionBtn = postEl.querySelector('[data-type="' + payload.reaction_type + '"]');
                if (reactionBtn) {
                    var countEl = reactionBtn.querySelector('.count');
                    var current = parseInt(countEl && countEl.textContent ? countEl.textContent : '0', 10) || 0;
                    var next = payload.action === 'added' ? current + 1 : Math.max(0, current - 1);
                    if (countEl) {
                        countEl.textContent = next > 0 ? String(next) : '';
                    }
                }
            }
        }
        if ((payload.title || payload.message) && window.AppNotify) {
            window.AppNotify.toast(payload.message || payload.title, 'info');
        }
    }

    if (hub && window.EventSource && root) {
        streams.forEach(function (stream) {
            var source = new EventSource(hub + '?topic=' + encodeURIComponent(baseTopic + '/' + stream));
            source.onmessage = handleEvent;
        });
    }

    if (hub && window.EventSource && userId !== '0') {
        var notifications = new EventSource(hub + '?topic=' + encodeURIComponent('user.' + userId + '.notifications'));
        notifications.onmessage = handleEvent;
    }

    var presenceUrl = root ? (root.dataset.presenceUrl || '') : '';
    var typingUrl = root ? (root.dataset.typingUrl || '') : '';

    if (root && presenceUrl) {
        fetch(presenceUrl, { method: 'POST', headers: { 'X-CSRF-Token': csrfToken(), 'Accept': 'application/json' } })
            .then(function (response) { return response.json(); })
            .then(function (payload) { renderPresence(payload.data ? payload.data.members || [] : []); })
            .catch(function () { return null; });
        window.addEventListener('pagehide', function () {
            fetch(presenceUrl, { method: 'DELETE', keepalive: true, headers: { 'X-CSRF-Token': csrfToken(), 'Accept': 'application/json' } }).catch(function () { return null; });
        });
    }

    if (textarea && typingUrl) {
        var lastSent = 0;
        textarea.addEventListener('input', function () {
            var now = Date.now();
            if (now - lastSent < 1500) {
                return;
            }
            lastSent = now;
            fetch(typingUrl, { method: 'POST', headers: { 'X-CSRF-Token': csrfToken(), 'Accept': 'application/json' } }).catch(function () { return null; });
        });
    }
}());
