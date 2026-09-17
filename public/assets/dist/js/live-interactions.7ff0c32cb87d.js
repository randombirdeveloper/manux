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

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.reaction-btn');
        if (!btn || !btn.dataset.endpoint) {
            return;
        }
        e.preventDefault();
        var endpoint = btn.dataset.endpoint;
        var isActive = btn.dataset.active === 'true';
        var method = isActive ? 'DELETE' : 'PUT';
        var csrf = btn.dataset.csrf || csrfToken();

        btn.dataset.active = isActive ? 'false' : 'true';
        btn.classList.toggle('bg-brand-500/20', !isActive);
        btn.classList.toggle('border-brand-500/50', !isActive);
        btn.classList.toggle('text-brand-300', !isActive);

        fetch(endpoint, {
            method: method,
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrf,
                'Accept': 'application/json'
            }
        }).then(function (res) {
            if (res.ok && res.status === 200) {
                return res.json();
            }
            if (!res.ok) {
                btn.dataset.active = isActive ? 'true' : 'false';
                btn.classList.toggle('bg-brand-500/20', isActive);
                btn.classList.toggle('border-brand-500/50', isActive);
                btn.classList.toggle('text-brand-300', isActive);
            }
            return null;
        }).then(function (data) {
            if (data && data.data && data.data.summary) {
                var countSpan = btn.querySelector('.count');
                var type = btn.dataset.type || btn.dataset.reactionType;
                var foundCount = 0;
                (data.data.summary.reactions || []).forEach(function (r) {
                    if (r.type === type) {
                        foundCount = r.count;
                    }
                });
                if (countSpan) {
                    countSpan.textContent = foundCount > 0 ? String(foundCount) : '';
                }
                if (typeof Swal !== 'undefined' && btn.dataset.active === 'true' && btn.dataset.swalTitle) {
                    Swal.fire({
                        title: btn.dataset.swalTitle,
                        icon: btn.dataset.swalIcon || 'success',
                        timer: 1500,
                        showConfirmButton: false,
                        toast: true,
                        position: 'top-end'
                    });
                }
            }
        }).catch(function () {
            btn.dataset.active = isActive ? 'true' : 'false';
            btn.classList.toggle('bg-brand-500/20', isActive);
            btn.classList.toggle('border-brand-500/50', isActive);
            btn.classList.toggle('text-brand-300', isActive);
            if (typeof Swal !== 'undefined' && btn.dataset.swalErrorTitle) {
                Swal.fire({
                    title: btn.dataset.swalErrorTitle,
                    icon: 'error',
                    timer: 2000,
                    showConfirmButton: false,
                    toast: true,
                    position: 'top-end'
                });
            }
        });
    });
}());
