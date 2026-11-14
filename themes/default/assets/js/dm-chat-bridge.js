import { DmMessageRenderer } from './dm/DmMessageRenderer.js';
import { DmRealtimeClient } from './dm/DmRealtimeClient.js';
import { DmChatActions } from './dm/DmChatActions.js';

(() => {
  if (window.__dmChatBridgeLoaded) {
    return;
  }
  window.__dmChatBridgeLoaded = true;

  const realtime = new DmRealtimeClient();
  const actions = new DmChatActions(realtime);
  let typingTimer = null;

  window.openDmChat = (recipientId, username = '') => {
    actions.openDmChat(recipientId, username);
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
          if (cid > 0) actions.loadMessages(cid);
        } else {
          realtime.disconnectSse();
        }
      });
    }

    if (chatClose && chatWindow && !chatClose.__dmBound) {
      chatClose.__dmBound = true;
      chatClose.addEventListener('click', () => {
        chatWindow.classList.add('hidden');
        realtime.disconnectSse();
      });
    }

    if (containerEl && !containerEl.__dmBound) {
      containerEl.__dmBound = true;
      containerEl.addEventListener('click', (e) => {
        const btn = e.target.closest('.dm-delete-btn');
        if (btn) {
          const id = parseInt(btn.getAttribute('data-id') || '0', 10);
          if (id > 0) actions.deleteMessage(id);
        }
      });
    }

    if (inputText && activeCidInput && !inputText.__dmBound) {
      inputText.__dmBound = true;
      inputText.addEventListener('input', () => {
        const cid = parseInt(activeCidInput.value || '0', 10);
        if (cid <= 0) return;

        if (!realtime.isTypingSent) {
          realtime.sendTypingStatus(cid, true);
        }
        clearTimeout(typingTimer);
        typingTimer = setTimeout(() => {
          realtime.sendTypingStatus(cid, false);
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
        if (cid > 0 && realtime.isTypingSent) {
          realtime.sendTypingStatus(cid, false);
        }

        try {
          const sendUrl = realtime.getEndpoint('send') || window.__appConfig?.api?.dmSend || '';
          if (!sendUrl) return;
          const res = await fetch(sendUrl, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': realtime.getCsrfToken(),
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
              realtime.connectSse(data.conversation_id);
            }

            if (containerEl) {
              containerEl.insertAdjacentHTML('beforeend', DmMessageRenderer.renderMessageItem({
                id: data.message_id,
                sender_id: 0,
                body: data.body || content,
                created_at: data.created_at || new Date().toISOString(),
                is_mine: true,
                is_deleted: false,
                status: 'sent',
              }));
              DmMessageRenderer.scrollToBottom();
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

  document.addEventListener('app:pageReady', (e) => {
    initDmChatBridge(e.detail?.rootElement instanceof Element ? e.detail.rootElement : document);
  });

  document.addEventListener('app:beforePageChange', () => {
    realtime.disconnectSse();
  });

  document.addEventListener('htmx:after:swap', (e) => {
    initDmChatBridge(e.target instanceof Element ? e.target : document);
  });
})();
