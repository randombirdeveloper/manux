let globalMessagesState = {
  appEl: null,
  sseSource: null,
  typingTimer: null,
  isTypingSent: false,
  searchAbortController: null,
  searchTimer: null,
  unreadCount: 0,
};

export function destroyMessagesPage() {
  if (globalMessagesState.sseSource) {
    globalMessagesState.sseSource.close();
    globalMessagesState.sseSource = null;
  }
  if (globalMessagesState.typingTimer) {
    clearTimeout(globalMessagesState.typingTimer);
    globalMessagesState.typingTimer = null;
  }
  if (globalMessagesState.searchTimer) {
    clearTimeout(globalMessagesState.searchTimer);
    globalMessagesState.searchTimer = null;
  }
  if (globalMessagesState.searchAbortController) {
    globalMessagesState.searchAbortController.abort();
    globalMessagesState.searchAbortController = null;
  }
  if (globalMessagesState.appEl) {
    globalMessagesState.appEl.__messagesInitialized = false;
    globalMessagesState.appEl = null;
  }
  globalMessagesState.unreadCount = 0;
  globalMessagesState.isTypingSent = false;
}

export function initMessagesPage() {
  const appEl = document.getElementById('dm-messenger-app');
  if (!appEl || appEl.__messagesInitialized) {
    return;
  }
  destroyMessagesPage();
  appEl.__messagesInitialized = true;
  globalMessagesState.appEl = appEl;

  const currentUserId = parseInt(appEl.dataset.currentUserId || '0', 10);
  let activeCid = parseInt(appEl.dataset.activeCid || '0', 10);
  let recipientId = parseInt(appEl.dataset.recipientId || '0', 10);
  const csrfToken = appEl.dataset.csrf || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

  const endpointSend = appEl.dataset.endpointSend || '/api/v1/dm/send';
  const endpointDelete = appEl.dataset.endpointDelete || '/api/v1/dm/delete';
  const endpointTyping = appEl.dataset.endpointTyping || '/api/v1/dm/typing';
  const endpointSeen = appEl.dataset.endpointSeen || '/api/v1/dm/seen';
  const endpointStream = appEl.dataset.endpointStream || '/api/v1/realtime/stream/dm_';
  const endpointRecipients = appEl.dataset.endpointRecipients || '/api/v1/dm/recipients';

  const i18nDeleteConfirm = appEl.dataset.i18nDeleteConfirm || 'Delete message?';
  const i18nDeleted = appEl.dataset.i18nDeleted || 'This message was deleted.';
  const i18nConfirmYes = appEl.dataset.i18nConfirmYes || 'Yes';
  const i18nCancel = appEl.dataset.i18nCancel || 'Cancel';
  const i18nSending = appEl.dataset.i18nSending || 'Sending...';
  const i18nSendFailed = appEl.dataset.i18nSendFailed || 'Failed to send message. Please retry.';
  const i18nSearchNoResults = appEl.dataset.i18nSearchNoResults || 'No users found.';

  const searchInput = document.getElementById('dm-search-input');
  const convList = document.getElementById('dm-conversations-list');
  const messagesContainer = document.getElementById('dm-messages-container');
  const composerForm = document.getElementById('dm-composer-form');
  const composerInput = document.getElementById('dm-composer-input');
  const backBtn = document.getElementById('dm-back-btn');
  const typingIndicator = document.getElementById('dm-typing-indicator');
  const statusText = document.getElementById('dm-user-status-text');
  const scrollBottomBtn = document.getElementById('dm-scroll-bottom-btn');
  const scrollBadge = document.getElementById('dm-scroll-bottom-badge');
  const newChatBtn = document.getElementById('dm-new-chat-btn');
  const newChatView = document.getElementById('dm-new-chat-view');
  const newChatBackBtn = document.getElementById('dm-new-chat-back-btn');
  const activeChatWrapper = document.getElementById('dm-active-chat-wrapper');
  const noChatSelected = document.getElementById('dm-no-chat-selected');
  const recipientSearchInput = document.getElementById('dm-recipient-search-input');
  const recipientResults = document.getElementById('dm-recipient-results');
  const selectedRecipientCard = document.getElementById('dm-selected-recipient-card');
  const removeRecipientBtn = document.getElementById('dm-remove-recipient-btn');

  const scrollToBottom = (smooth = false) => {
    if (!messagesContainer) return;
    if (smooth && typeof messagesContainer.scrollTo === 'function') {
      messagesContainer.scrollTo({ top: messagesContainer.scrollHeight, behavior: 'smooth' });
    } else {
      messagesContainer.scrollTop = messagesContainer.scrollHeight;
    }
  };

  scrollToBottom(false);

  const autoResizeComposer = () => {
    if (!composerInput) return;
    composerInput.style.height = 'auto';
    composerInput.style.height = Math.min(composerInput.scrollHeight, 160) + 'px';
  };

  const showNewChatMode = () => {
    if (newChatView) newChatView.classList.remove('hidden');
    if (noChatSelected) noChatSelected.classList.add('hidden');
    if (activeChatWrapper) activeChatWrapper.classList.add('hidden');
    appEl.classList.add('dm-show-chat');
    if (convList) {
      convList.querySelectorAll('.dm-conv-item').forEach((item) => item.classList.remove('is-active'));
    }
    if (recipientSearchInput) {
      recipientSearchInput.value = '';
      recipientSearchInput.focus();
    }
    if (recipientResults) {
      recipientResults.innerHTML = '';
      recipientResults.classList.add('hidden');
    }
  };

  const hideNewChatMode = () => {
    if (newChatView) newChatView.classList.add('hidden');
    if (activeCid > 0 || recipientId > 0) {
      if (activeChatWrapper) activeChatWrapper.classList.remove('hidden');
    } else {
      if (noChatSelected) noChatSelected.classList.remove('hidden');
      appEl.classList.remove('dm-show-chat');
    }
  };

  if (newChatBtn) {
    newChatBtn.addEventListener('click', showNewChatMode);
  }

  document.querySelectorAll('[data-action="new-chat"]').forEach((btn) => {
    if (btn !== newChatBtn) {
      btn.addEventListener('click', showNewChatMode);
    }
  });

  if (newChatBackBtn) {
    newChatBackBtn.addEventListener('click', hideNewChatMode);
  }

  if (removeRecipientBtn) {
    removeRecipientBtn.addEventListener('click', () => {
      if (selectedRecipientCard) selectedRecipientCard.classList.add('hidden');
      recipientId = 0;
      const rInput = document.getElementById('dm-composer-recipient-id');
      if (rInput) rInput.value = '0';
      if (recipientSearchInput) {
        recipientSearchInput.value = '';
        recipientSearchInput.focus();
      }
    });
  }

  if (recipientSearchInput && recipientResults) {
    recipientSearchInput.addEventListener('input', (e) => {
      const q = (e.target.value || '').trim();
      clearTimeout(globalMessagesState.searchTimer);
      if (globalMessagesState.searchAbortController) {
        globalMessagesState.searchAbortController.abort();
      }

      if (q.length < 2) {
        recipientResults.innerHTML = '';
        recipientResults.classList.add('hidden');
        return;
      }

      globalMessagesState.searchTimer = setTimeout(async () => {
        globalMessagesState.searchAbortController = new AbortController();
        try {
          const res = await fetch(`${endpointRecipients}?q=${encodeURIComponent(q)}`, {
            signal: globalMessagesState.searchAbortController.signal,
            headers: {
              'Accept': 'application/json',
              'X-CSRF-TOKEN': csrfToken,
            },
          });
          if (!res.ok) return;
          const data = await res.json();
          const users = data.users || data.data?.users || [];
          recipientResults.innerHTML = '';

          if (users.length === 0) {
            const emptyEl = document.createElement('div');
            emptyEl.className = 'dm-recipient-empty';
            emptyEl.textContent = i18nSearchNoResults;
            recipientResults.appendChild(emptyEl);
          } else {
            users.forEach((u) => {
              const uId = parseInt(u.id, 10);
              const uName = u.username || '';
              const uAvatar = u.avatar_url || '';
              const uInitials = (uName.slice(0, 2) || 'U').toUpperCase();

              const btn = document.createElement('button');
              btn.type = 'button';
              btn.className = 'dm-recipient-item';
              btn.setAttribute('data-user-id', String(uId));
              btn.setAttribute('data-username', uName);

              btn.innerHTML = `
                <div class="dm-avatar-wrap dm-avatar-wrap--sm user-avatar-wrap relative overflow-hidden inline-flex items-center justify-center" data-user-avatar>
                  <div class="dm-avatar-initials avatar-fallback text-xs" data-avatar-fallback>${uInitials}</div>
                  ${uAvatar ? `<img src="${uAvatar}" alt="${uName}" class="dm-avatar-img user-avatar-img opacity-0" data-avatar-img width="28" height="28" />` : ''}
                </div>
                <span class="font-medium text-sm">${uName}</span>
              `;

              btn.addEventListener('click', () => {
                const existingConv = convList?.querySelector(`.dm-conv-item[data-username="${uName}"]`);
                if (existingConv) {
                  existingConv.click();
                  return;
                }
                recipientId = uId;
                const rInput = document.getElementById('dm-composer-recipient-id');
                if (rInput) rInput.value = String(uId);
                const cidInput = document.getElementById('dm-composer-cid');
                if (cidInput) cidInput.value = '0';
                activeCid = 0;

                const nameEl = document.getElementById('dm-selected-recipient-name');
                if (nameEl) nameEl.textContent = uName;
                const initialsEl = document.getElementById('dm-selected-recipient-initials');
                if (initialsEl) initialsEl.textContent = uInitials;
                const imgEl = document.getElementById('dm-selected-recipient-img');
                if (imgEl) {
                  if (uAvatar) {
                    imgEl.src = uAvatar;
                    imgEl.alt = uName;
                    imgEl.classList.remove('hidden');
                  } else {
                    imgEl.classList.add('hidden');
                  }
                }
                if (selectedRecipientCard) selectedRecipientCard.classList.remove('hidden');
                recipientResults.classList.add('hidden');

                const headerName = document.getElementById('dm-header-user-name');
                if (headerName) headerName.textContent = uName;
                const headerInitials = document.getElementById('dm-header-avatar-initials');
                if (headerInitials) headerInitials.textContent = uInitials;
                const headerImg = document.getElementById('dm-header-avatar-img');
                if (headerImg) {
                  if (uAvatar) {
                    headerImg.src = uAvatar;
                    headerImg.alt = uName;
                    headerImg.classList.remove('hidden');
                  } else {
                    headerImg.classList.add('hidden');
                  }
                }

                if (newChatView) newChatView.classList.add('hidden');
                if (activeChatWrapper) activeChatWrapper.classList.remove('hidden');
                if (noChatSelected) noChatSelected.classList.add('hidden');
                if (messagesContainer) messagesContainer.innerHTML = '';
                if (composerInput) {
                  composerInput.value = '';
                  autoResizeComposer();
                  composerInput.focus();
                }

                const url = new URL(window.location.href);
                url.searchParams.set('user', String(uId));
                url.searchParams.delete('c');
                window.history.pushState({}, '', url.toString());

                if (window.initAvatarFallbacks) {
                  window.initAvatarFallbacks(document.getElementById('dm-messenger-app'));
                }
              });

              recipientResults.appendChild(btn);
            });
          }
          recipientResults.classList.remove('hidden');
          if (window.initAvatarFallbacks) {
            window.initAvatarFallbacks(recipientResults);
          }
        } catch (_) {}
      }, 250);
    });
  }

  if (messagesContainer) {
    messagesContainer.addEventListener('scroll', () => {
      const isNearBottom = messagesContainer.scrollHeight - messagesContainer.scrollTop - messagesContainer.clientHeight < 40;
      if (isNearBottom && scrollBottomBtn) {
        scrollBottomBtn.classList.add('hidden');
        globalMessagesState.unreadCount = 0;
        if (scrollBadge) {
          scrollBadge.classList.add('hidden');
          scrollBadge.textContent = '0';
        }
      }
    });
  }

  if (scrollBottomBtn) {
    scrollBottomBtn.addEventListener('click', () => {
      scrollToBottom(true);
      scrollBottomBtn.classList.add('hidden');
      globalMessagesState.unreadCount = 0;
      if (scrollBadge) {
        scrollBadge.classList.add('hidden');
        scrollBadge.textContent = '0';
      }
    });
  }

  if (searchInput && convList) {
    searchInput.addEventListener('input', (e) => {
      const query = (e.target.value || '').trim().toLowerCase();
      const items = convList.querySelectorAll('.dm-conv-item');
      items.forEach((item) => {
        const username = (item.dataset.username || '').toLowerCase();
        if (username.includes(query)) {
          item.classList.remove('hidden');
        } else {
          item.classList.add('hidden');
        }
      });
    });
  }

  if (backBtn) {
    backBtn.addEventListener('click', () => {
      appEl.classList.remove('dm-show-chat');
      const url = new URL(window.location.href);
      url.searchParams.delete('c');
      url.searchParams.delete('user');
      url.searchParams.delete('to');
      window.history.pushState({}, '', url.toString());
      if (globalMessagesState.sseSource) {
        globalMessagesState.sseSource.close();
        globalMessagesState.sseSource = null;
      }
    });
  }

  const markMessageDeletedInDom = (msgId) => {
    const row = document.querySelector(`.dm-msg-row[data-msg-id="${msgId}"]`);
    if (!row) return;
    const delBtn = row.querySelector('.dm-delete-btn');
    if (delBtn) delBtn.remove();
    const bubble = row.querySelector('.dm-msg-bubble');
    if (bubble) {
      bubble.classList.add('is-deleted');
      bubble.textContent = i18nDeleted;
    }
    const statusEl = row.querySelector('.dm-status-indicator');
    if (statusEl) statusEl.remove();
  };

  const markMessagesReadInDom = (lastSeenId) => {
    document.querySelectorAll('.dm-msg-row.is-mine').forEach((row) => {
      const mId = parseInt(row.getAttribute('data-msg-id') || '0', 10);
      if (mId <= lastSeenId) {
        const icon = row.querySelector('.dm-check-icon');
        if (icon) {
          icon.className = 'fa-solid fa-check-double dm-check-icon is-read';
        }
      }
    });
  };

  if (messagesContainer) {
    messagesContainer.addEventListener('click', async (e) => {
      const delBtn = e.target.closest('.dm-delete-btn');
      if (!delBtn) return;
      const msgId = parseInt(delBtn.getAttribute('data-id') || '0', 10);
      if (msgId <= 0) return;

      const performDelete = async () => {
        try {
          const res = await fetch(`${endpointDelete}/${msgId}`, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': csrfToken,
              'Accept': 'application/json',
            },
          });
          const json = await res.json();
          if (res.ok && (json.success || json.data?.success)) {
            markMessageDeletedInDom(msgId);
          }
        } catch (_) {}
      };

      if (typeof window.Swal !== 'undefined') {
        window.Swal.fire({
          title: i18nDeleteConfirm,
          icon: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#ef4444',
          confirmButtonText: i18nConfirmYes,
          cancelButtonText: i18nCancel,
        }).then((result) => {
          if (result.isConfirmed) {
            performDelete();
          }
        });
      } else {
        performDelete();
      }
    });
  }

  const sendTypingStatus = async (isTyping) => {
    if (activeCid <= 0) return;
    try {
      await fetch(`${endpointTyping}/${activeCid}`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrfToken,
          'Accept': 'application/json',
        },
        body: JSON.stringify({ is_typing: isTyping }),
      });
      globalMessagesState.isTypingSent = isTyping;
    } catch (_) {}
  };

  if (composerInput) {
    autoResizeComposer();
    composerInput.addEventListener('input', () => {
      autoResizeComposer();
      if (activeCid <= 0) return;
      if (!globalMessagesState.isTypingSent) {
        sendTypingStatus(true);
      }
      clearTimeout(globalMessagesState.typingTimer);
      globalMessagesState.typingTimer = setTimeout(() => {
        sendTypingStatus(false);
      }, 2500);
    });

    composerInput.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') {
        if (e.isComposing) return;
        if (!e.shiftKey) {
          e.preventDefault();
          if (composerForm) {
            if (typeof composerForm.requestSubmit === 'function') {
              composerForm.requestSubmit();
            } else {
              composerForm.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
            }
          }
        }
      }
    });
  }

  if (composerForm && composerInput) {
    composerForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const content = composerInput.value.trim();
      if (!content) return;

      clearTimeout(globalMessagesState.typingTimer);
      if (activeCid > 0 && globalMessagesState.isTypingSent) {
        sendTypingStatus(false);
      }

      const sendBtn = document.getElementById('dm-composer-send-btn');
      if (sendBtn) sendBtn.disabled = true;
      composerInput.disabled = true;

      const tempId = 'temp_' + Date.now() + '_' + Math.random().toString(36).slice(2, 7);
      const timeStr = new Date().toTimeString().slice(0, 5);

      if (messagesContainer) {
        const rowEl = document.createElement('div');
        rowEl.className = 'dm-msg-row is-mine is-sending';
        rowEl.setAttribute('data-msg-id', tempId);
        rowEl.setAttribute('data-temp-id', tempId);

        const wrapper = document.createElement('div');
        wrapper.className = 'dm-msg-wrapper';

        const bubbleGroup = document.createElement('div');
        bubbleGroup.className = 'dm-bubble-group';

        const bubble = document.createElement('div');
        bubble.className = 'dm-msg-bubble';
        bubble.textContent = content;

        bubbleGroup.appendChild(bubble);

        const footer = document.createElement('div');
        footer.className = 'dm-msg-footer';

        const timeEl = document.createElement('time');
        timeEl.textContent = timeStr;

        const statusSpan = document.createElement('span');
        statusSpan.className = 'dm-status-indicator';
        statusSpan.setAttribute('data-status', 'sending');

        const spinner = document.createElement('i');
        spinner.className = 'fa-solid fa-spinner fa-spin dm-status-spinner';
        spinner.setAttribute('aria-hidden', 'true');

        const label = document.createElement('span');
        label.className = 'dm-status-label';
        label.textContent = i18nSending;

        statusSpan.appendChild(spinner);
        statusSpan.appendChild(label);

        footer.appendChild(timeEl);
        footer.appendChild(statusSpan);

        wrapper.appendChild(bubbleGroup);
        wrapper.appendChild(footer);
        rowEl.appendChild(wrapper);

        messagesContainer.appendChild(rowEl);
        scrollToBottom(true);
      }

      composerInput.value = '';
      autoResizeComposer();

      try {
        const res = await fetch(endpointSend, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json',
          },
          body: JSON.stringify({
            conversation_id: activeCid,
            recipient_id: recipientId,
            content: content,
          }),
        });

        const data = await res.json();
        if (res.ok && (data.data || data.message_id)) {
          const payload = data.data || data;
          const newMsgId = payload.message_id || payload.id || Date.now();
          const newCid = payload.conversation_id || activeCid;

          if (activeCid <= 0 && newCid > 0) {
            activeCid = newCid;
            const cidInput = document.getElementById('dm-composer-cid');
            if (cidInput) cidInput.value = String(newCid);
            const url = new URL(window.location.href);
            url.searchParams.set('c', String(newCid));
            url.searchParams.delete('user');
            window.history.pushState({}, '', url.toString());
            connectStream(newCid);
          }

          if (messagesContainer) {
            const optimisticRow = messagesContainer.querySelector(`.dm-msg-row[data-temp-id="${tempId}"]`);
            if (optimisticRow) {
              optimisticRow.classList.remove('is-sending');
              optimisticRow.removeAttribute('data-temp-id');
              optimisticRow.setAttribute('data-msg-id', String(newMsgId));

              const bubbleGroup = optimisticRow.querySelector('.dm-bubble-group');
              if (bubbleGroup) {
                const delBtn = document.createElement('button');
                delBtn.type = 'button';
                delBtn.className = 'dm-delete-btn';
                delBtn.setAttribute('data-id', String(newMsgId));
                delBtn.setAttribute('aria-label', i18nDeleteConfirm);
                delBtn.innerHTML = '<i class="fa-solid fa-trash-can" aria-hidden="true"></i>';
                bubbleGroup.prepend(delBtn);
              }

              const statusSpan = optimisticRow.querySelector('.dm-status-indicator');
              if (statusSpan) {
                statusSpan.setAttribute('data-status', 'sent');
                statusSpan.innerHTML = '<i class="fa-solid fa-check dm-check-icon" aria-hidden="true"></i>';
              }
            }
          }

          const activeConvItem = convList?.querySelector(`.dm-conv-item[data-cid="${activeCid}"]`);
          if (activeConvItem) {
            const snippet = activeConvItem.querySelector('.dm-conv-snippet');
            if (snippet) snippet.textContent = content;
            const timeEl = activeConvItem.querySelector('.dm-conv-time');
            if (timeEl) timeEl.textContent = timeStr;
            convList.prepend(activeConvItem);
          }
        } else {
          if (messagesContainer) {
            const failedRow = messagesContainer.querySelector(`.dm-msg-row[data-temp-id="${tempId}"]`);
            if (failedRow) failedRow.remove();
          }
          composerInput.value = content;
          autoResizeComposer();

          const errorMsg = data.message || data.error || i18nSendFailed;
          if (typeof window.Swal !== 'undefined') {
            window.Swal.fire({
              icon: 'error',
              title: 'Error',
              text: errorMsg,
            });
          }
        }
      } catch (_) {
        if (messagesContainer) {
          const failedRow = messagesContainer.querySelector(`.dm-msg-row[data-temp-id="${tempId}"]`);
          if (failedRow) failedRow.remove();
        }
        composerInput.value = content;
        autoResizeComposer();
        if (typeof window.Swal !== 'undefined') {
          window.Swal.fire({
            icon: 'error',
            title: 'Error',
            text: i18nSendFailed,
          });
        }
      } finally {
        if (sendBtn) sendBtn.disabled = false;
        composerInput.disabled = false;
        composerInput.focus();
      }
    });
  }

  const connectStream = (cId) => {
    if (globalMessagesState.sseSource) {
      globalMessagesState.sseSource.close();
      globalMessagesState.sseSource = null;
    }
    if (cId <= 0) return;

    try {
      globalMessagesState.sseSource = new EventSource(`${endpointStream}${cId}`);

      globalMessagesState.sseSource.addEventListener('new_dm', (event) => {
        try {
          const parsed = JSON.parse(event.data);
          const msg = parsed.data || parsed;
          const msgSenderId = parseInt(msg.sender_id || '0', 10);
          if (msgSenderId === currentUserId) return;

          const existingRow = document.querySelector(`.dm-msg-row[data-msg-id="${msg.message_id}"]`);
          if (existingRow) return;

          if (messagesContainer) {
            const isNearBottom = messagesContainer.scrollHeight - messagesContainer.scrollTop - messagesContainer.clientHeight < 120;
            const timeStr = msg.created_at ? msg.created_at.slice(11, 16) : new Date().toTimeString().slice(0, 5);
            const rowEl = document.createElement('div');
            rowEl.className = 'dm-msg-row is-other';
            rowEl.setAttribute('data-msg-id', String(msg.message_id));

            const wrapper = document.createElement('div');
            wrapper.className = 'dm-msg-wrapper';

            const bubbleGroup = document.createElement('div');
            bubbleGroup.className = 'dm-bubble-group';

            const bubble = document.createElement('div');
            bubble.className = 'dm-msg-bubble';
            bubble.textContent = msg.body || '';

            bubbleGroup.appendChild(bubble);

            const footer = document.createElement('div');
            footer.className = 'dm-msg-footer';
            const timeEl = document.createElement('time');
            timeEl.textContent = timeStr;
            footer.appendChild(timeEl);

            wrapper.appendChild(bubbleGroup);
            wrapper.appendChild(footer);
            rowEl.appendChild(wrapper);

            messagesContainer.appendChild(rowEl);

            if (isNearBottom) {
              scrollToBottom(true);
            } else if (scrollBottomBtn) {
              globalMessagesState.unreadCount++;
              if (scrollBadge) {
                scrollBadge.textContent = String(globalMessagesState.unreadCount);
                scrollBadge.classList.remove('hidden');
              }
              scrollBottomBtn.classList.remove('hidden');
            }
          }

          if (msg.message_id) {
            fetch(`${endpointSeen}/${cId}`, {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
              },
              body: JSON.stringify({ last_seen_message_id: msg.message_id }),
            }).catch(() => {});
          }

          const activeConvItem = convList?.querySelector(`.dm-conv-item[data-cid="${cId}"]`);
          if (activeConvItem) {
            const snippet = activeConvItem.querySelector('.dm-conv-snippet');
            if (snippet) snippet.textContent = msg.body || '';
            convList.prepend(activeConvItem);
          }
        } catch (_) {}
      });

      globalMessagesState.sseSource.addEventListener('dm_typing', (event) => {
        try {
          const parsed = JSON.parse(event.data);
          const data = parsed.data || parsed;
          const isTyping = !!data.is_typing;
          if (typingIndicator) {
            if (isTyping) {
              typingIndicator.classList.remove('hidden');
              if (statusText) statusText.classList.add('hidden');
            } else {
              typingIndicator.classList.add('hidden');
              if (statusText) statusText.classList.remove('hidden');
            }
          }
        } catch (_) {}
      });

      globalMessagesState.sseSource.addEventListener('dm_seen', (event) => {
        try {
          const parsed = JSON.parse(event.data);
          const data = parsed.data || parsed;
          const lastSeenId = parseInt(data.last_seen_message_id || '0', 10);
          if (lastSeenId > 0) {
            markMessagesReadInDom(lastSeenId);
          }
        } catch (_) {}
      });

      globalMessagesState.sseSource.addEventListener('dm_message_deleted', (event) => {
        try {
          const parsed = JSON.parse(event.data);
          const data = parsed.data || parsed;
          const deletedId = parseInt(data.message_id || '0', 10);
          if (deletedId > 0) {
            markMessageDeletedInDom(deletedId);
          }
        } catch (_) {}
      });
    } catch (_) {}
  };

  if (activeCid > 0) {
    connectStream(activeCid);
  }
}

if (typeof window !== 'undefined') {
  window.initMessagesPage = initMessagesPage;
  window.destroyMessagesPage = destroyMessagesPage;
}

if (typeof document !== 'undefined') {
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initMessagesPage);
  } else {
    initMessagesPage();
  }

  document.addEventListener('htmx:beforeCleanupElement', (e) => {
    const appEl = document.getElementById('dm-messenger-app');
    if (appEl && (e.detail?.target?.contains(appEl) || e.detail?.target === appEl)) {
      destroyMessagesPage();
    }
  });

  document.addEventListener('htmx:afterSwap', () => {
    if (document.getElementById('dm-messenger-app')) {
      initMessagesPage();
    }
  });

  document.addEventListener('htmx:historyRestore', () => {
    if (document.getElementById('dm-messenger-app')) {
      initMessagesPage();
    }
  });
}
