(() => {
    if (window.__dmChatBridgeLoaded) {
        return;
    }
    window.__dmChatBridgeLoaded = true;

    let sseSource = null;
    let typingTimer = null;
    let isTypingSent = false;

    const escapeHtml = (str) => {
        const div = document.createElement('div');
        div.textContent = str || '';
        return div.innerHTML;
    };

    const formatTime = (dateStr) => {
        if (!dateStr) return '';
        const d = new Date(dateStr.replace(/-/g, '/'));
        if (isNaN(d.getTime())) return '';
        return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    };

    const getCsrfToken = () => {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    };

    const scrollToBottom = () => {
        const container = document.getElementById('dm-popover-messages-container');
        if (container) {
            container.scrollTop = container.scrollHeight;
        }
    };

    const buildStatusIcon = (status) => {
        if (status === 'read') {
            return `<span class="dm-status text-blue-500" title="Read"><i class="fa-solid fa-check-double text-[10px]"></i></span>`;
        }
        if (status === 'delivered') {
            return `<span class="dm-status text-slate-400" title="Delivered"><i class="fa-solid fa-check-double text-[10px]"></i></span>`;
        }
        return `<span class="dm-status text-slate-400" title="Sent"><i class="fa-solid fa-check text-[10px]"></i></span>`;
    };

    const renderMessageItem = (msg) => {
        const isMine = !!msg.is_mine;
        const isDeleted = !!msg.is_deleted;
        const msgId = msg.id || 0;
        const bodyText = escapeHtml(msg.body || '');
        const timeText = formatTime(msg.created_at);

        if (isMine) {
            const deleteBtn = !isDeleted
                ? `<button type="button" class="dm-delete-btn opacity-0 group-hover:opacity-100 text-slate-400 hover:text-red-500 transition-opacity p-0.5 cursor-pointer" data-id="${msgId}"><i class="fa-solid fa-trash-can text-[10px]"></i></button>`
                : '';
            const bubbleClass = isDeleted
                ? 'bg-slate-100 dark:bg-slate-800 text-slate-400 italic'
                : 'bg-brand-600 text-white';

            return `
                <div class="flex flex-col items-end gap-1 dm-msg-row" data-msg-id="${msgId}">
                    <div class="flex items-center gap-1.5 group">
                        ${deleteBtn}
                        <div class="rounded-2xl px-3 py-1.5 max-w-[82%] break-words ${bubbleClass}">
                            ${bodyText}
                        </div>
                    </div>
                    <div class="flex items-center gap-1 text-[10px] text-slate-400">
                        <span>${timeText}</span>
                        ${buildStatusIcon(msg.status || (msg.is_read ? 'read' : 'delivered'))}
                    </div>
                </div>
            `;
        }

        const bubbleClass = isDeleted
            ? 'bg-slate-100 dark:bg-slate-800 text-slate-400 italic'
            : 'bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100';

        return `
            <div class="flex flex-col items-start gap-1 dm-msg-row" data-msg-id="${msgId}">
                <div class="rounded-2xl px-3 py-1.5 max-w-[82%] break-words ${bubbleClass}">
                    ${bodyText}
                </div>
                <span class="text-[10px] text-slate-400">${timeText}</span>
            </div>
        `;
    };

    const updateMessageDeletedDom = (messageId) => {
        const row = document.querySelector(`.dm-msg-row[data-msg-id="${messageId}"]`);
        if (!row) return;
        const delBtn = row.querySelector('.dm-delete-btn');
        if (delBtn) delBtn.remove();
        const bubble = row.querySelector('.rounded-2xl');
        if (bubble) {
            bubble.className = 'rounded-2xl px-3 py-1.5 max-w-[82%] break-words bg-slate-100 dark:bg-slate-800 text-slate-400 italic';
            bubble.textContent = 'This message was deleted.';
        }
    };

    const updateSeenDom = (lastSeenId) => {
        const rows = document.querySelectorAll('.dm-msg-row');
        rows.forEach((row) => {
            const rowId = parseInt(row.getAttribute('data-msg-id') || '0', 10);
            if (rowId <= lastSeenId) {
                const statusSpan = row.querySelector('.dm-status');
                if (statusSpan) {
                    statusSpan.className = 'dm-status text-blue-500';
                    statusSpan.title = 'Read';
                    statusSpan.innerHTML = '<i class="fa-solid fa-check-double text-[10px]"></i>';
                }
            }
        });
    };

    const showTypingIndicator = (isTyping) => {
        const indicator = document.getElementById('dm-popover-typing-indicator');
        if (!indicator) return;
        if (isTyping) {
            indicator.classList.remove('hidden');
        } else {
            indicator.classList.add('hidden');
        }
    };

    const disconnectSse = () => {
        if (sseSource) {
            sseSource.close();
            sseSource = null;
        }
    };

    const connectSse = (conversationId) => {
        disconnectSse();
        if (conversationId <= 0) return;

        try {
            sseSource = new EventSource(`/api/v1/realtime/stream/dm_${conversationId}`);
            sseSource.addEventListener('new_dm', (e) => {
                try {
                    const payload = JSON.parse(e.data);
                    const container = document.getElementById('dm-popover-messages-container');
                    if (!container) return;
                    const item = payload.data || payload;
                    const activeInput = document.getElementById('dm-popover-active-cid');
                    const activeCid = parseInt(activeInput?.value || '0', 10);
                    if (parseInt(item.conversation_id, 10) === activeCid) {
                        const existing = document.querySelector(`.dm-msg-row[data-msg-id="${item.message_id}"]`);
                        if (!existing) {
                            container.insertAdjacentHTML('beforeend', renderMessageItem({
                                id: item.message_id,
                                sender_id: item.sender_id,
                                body: item.body,
                                created_at: item.created_at,
                                is_mine: false,
                                is_deleted: false,
                                status: 'delivered',
                            }));
                            scrollToBottom();
                            markConversationSeen(activeCid, item.message_id);
                        }
                    }
                } catch (err) {}
            });

            sseSource.addEventListener('dm_typing', (e) => {
                try {
                    const payload = JSON.parse(e.data);
                    const item = payload.data || payload;
                    showTypingIndicator(!!item.is_typing);
                } catch (err) {}
            });

            sseSource.addEventListener('dm_seen', (e) => {
                try {
                    const payload = JSON.parse(e.data);
                    const item = payload.data || payload;
                    updateSeenDom(parseInt(item.last_seen_message_id, 10));
                } catch (err) {}
            });

            sseSource.addEventListener('dm_message_deleted', (e) => {
                try {
                    const payload = JSON.parse(e.data);
                    const item = payload.data || payload;
                    updateMessageDeletedDom(parseInt(item.message_id, 10));
                } catch (err) {}
            });
        } catch (err) {}
    };

    const markConversationSeen = async (conversationId, lastSeenId) => {
        if (conversationId <= 0 || lastSeenId <= 0) return;
        try {
            await fetch(`/api/v1/dm/seen/${conversationId}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({ last_seen_message_id: lastSeenId }),
            });
        } catch (err) {}
    };

    const sendTypingStatus = async (conversationId, isTyping) => {
        if (conversationId <= 0) return;
        try {
            await fetch(`/api/v1/dm/typing/${conversationId}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({ is_typing: isTyping }),
            });
            isTypingSent = isTyping;
        } catch (err) {}
    };

    const deleteMessage = async (messageId) => {
        if (messageId <= 0) return;
        const doDelete = async () => {
            try {
                const res = await fetch(`/api/v1/dm/delete/${messageId}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                });
                const data = await res.json();
                if (data && (data.success || data.data?.success)) {
                    updateMessageDeletedDom(messageId);
                }
            } catch (err) {}
        };

        const i18n = window.ForumDmI18n || {};
        if (window.Swal) {
            window.Swal.fire({
                title: i18n.delete_title || '',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                confirmButtonText: i18n.delete_confirm || '',
                cancelButtonText: i18n.cancel || '',
            }).then((result) => {
                if (result.isConfirmed) {
                    doDelete();
                }
            });
        } else {
            doDelete();
        }
    };

    const loadMessages = async (conversationId) => {
        const container = document.getElementById('dm-popover-messages-container');
        if (!container || conversationId <= 0) return;

        try {
            const res = await fetch(`/api/v1/dm/messages/${conversationId}`);
            const json = await res.json();
            const list = json.data?.messages || json.messages || [];

            container.innerHTML = list.map(renderMessageItem).join('');
            scrollToBottom();

            if (list.length > 0) {
                const maxId = Math.max(...list.map((m) => m.id || 0));
                if (maxId > 0) {
                    markConversationSeen(conversationId, maxId);
                }
            }

            connectSse(conversationId);
        } catch (err) {}
    };

    window.openDmChat = async (recipientId, username = '') => {
        const id = parseInt(recipientId, 10);
        if (isNaN(id) || id <= 0) return;

        const chatWindow = document.getElementById('dm-chat-window');
        const activeCidInput = document.getElementById('dm-popover-active-cid');
        const inputField = document.getElementById('dm-popover-input-text');

        if (chatWindow) {
            chatWindow.classList.remove('hidden');
            if (activeCidInput) {
                activeCidInput.dataset.recipientId = String(id);
                activeCidInput.value = '0';
            }
            if (inputField) {
                if (username) {
                    inputField.placeholder = `@${username}...`;
                }
                inputField.focus();
            }

            try {
                const res = await fetch('/api/v1/dm/conversations');
                const json = await res.json();
                const convs = json.data?.conversations || json.conversations || [];
                const found = convs.find((c) => parseInt(c.recipient?.id, 10) === id);
                if (found) {
                    if (activeCidInput) activeCidInput.value = String(found.id);
                    await loadMessages(found.id);
                } else {
                    const container = document.getElementById('dm-popover-messages-container');
                    if (container) container.innerHTML = '';
                }
            } catch (err) {}
            return;
        }

        const messagesUrl = window.ForumDmConfig?.messagesUrl || window.__appConfig?.messagesUrl || '';
        window.location.href = `${messagesUrl}?to=${id}`;
    };

    const initDmChatBridge = (root) => {
        const container = root instanceof Element || root instanceof Document ? root : document;
        const toggleBtn = container.querySelector('#dm-toggle-btn') || document.getElementById('dm-toggle-btn');
        const chatClose = container.querySelector('#dm-chat-close') || document.getElementById('dm-chat-close');
        const chatWindow = container.querySelector('#dm-chat-window') || document.getElementById('dm-chat-window');
        const sendForm = container.querySelector('#dm-popover-send-form') || document.getElementById('dm-popover-send-form');
        const inputText = container.querySelector('#dm-popover-input-text') || document.getElementById('dm-popover-input-text');
        const activeCidInput = container.querySelector('#dm-popover-active-cid') || document.getElementById('dm-popover-active-cid');
        const containerEl = container.querySelector('#dm-popover-messages-container') || document.getElementById('dm-popover-messages-container');

        if (toggleBtn && chatWindow && !toggleBtn.__dmBound) {
            toggleBtn.__dmBound = true;
            toggleBtn.addEventListener('click', () => {
                chatWindow.classList.toggle('hidden');
                if (!chatWindow.classList.contains('hidden')) {
                    const cid = parseInt(activeCidInput?.value || '0', 10);
                    if (cid > 0) loadMessages(cid);
                } else {
                    disconnectSse();
                }
            });
        }

        if (chatClose && chatWindow && !chatClose.__dmBound) {
            chatClose.__dmBound = true;
            chatClose.addEventListener('click', () => {
                chatWindow.classList.add('hidden');
                disconnectSse();
            });
        }

        if (containerEl && !containerEl.__dmBound) {
            containerEl.__dmBound = true;
            containerEl.addEventListener('click', (e) => {
                const btn = e.target.closest('.dm-delete-btn');
                if (btn) {
                    const id = parseInt(btn.getAttribute('data-id') || '0', 10);
                    if (id > 0) deleteMessage(id);
                }
            });
        }

        if (inputText && activeCidInput && !inputText.__dmBound) {
            inputText.__dmBound = true;
            inputText.addEventListener('input', () => {
                const cid = parseInt(activeCidInput.value || '0', 10);
                if (cid <= 0) return;

                if (!isTypingSent) {
                    sendTypingStatus(cid, true);
                }
                clearTimeout(typingTimer);
                typingTimer = setTimeout(() => {
                    sendTypingStatus(cid, false);
                }, 3000);
            });
        }

        if (sendForm && inputText && activeCidInput && !sendForm.__dmBound) {
            sendForm.__dmBound = true;
            sendForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const content = inputText.value.trim();
                if (!content) return;

                const cid = parseInt(activeCidInput.value || '0', 10);
                const recipientId = parseInt(activeCidInput.dataset.recipientId || '0', 10);

                clearTimeout(typingTimer);
                if (cid > 0 && isTypingSent) {
                    sendTypingStatus(cid, false);
                }

                try {
                    const res = await fetch('/api/v1/dm/send', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': getCsrfToken(),
                        },
                        body: JSON.stringify({
                            conversation_id: cid,
                            recipient_id: recipientId,
                            content: content,
                        }),
                    });

                    const json = await res.json();
                    if (res.ok && (json.data || json.message_id)) {
                        const data = json.data || json;
                        inputText.value = '';
                        if (cid <= 0 && data.conversation_id) {
                            activeCidInput.value = String(data.conversation_id);
                            connectSse(data.conversation_id);
                        }

                        if (containerEl) {
                            containerEl.insertAdjacentHTML('beforeend', renderMessageItem({
                                id: data.message_id,
                                sender_id: 0,
                                body: data.body || content,
                                created_at: data.created_at || new Date().toISOString(),
                                is_mine: true,
                                is_deleted: false,
                                status: 'sent',
                            }));
                            scrollToBottom();
                        }
                    } else {
                        const errMsg = json.message || json.error || (window.ForumDmI18n?.send_failed || '');
                        if (window.Swal) {
                            window.Swal.fire({ icon: 'error', title: window.ForumDmI18n?.error_title || '', text: errMsg });
                        }
                    }
                } catch (err) {}
            });
        }
    };

    if (typeof window !== 'undefined') {
        window.initDmChatBridge = initDmChatBridge;
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => initDmChatBridge());
    } else {
        initDmChatBridge();
    }

    document.addEventListener('htmx:afterSwap', (e) => {
        initDmChatBridge(e.target instanceof Element ? e.target : document);
    });
})();
