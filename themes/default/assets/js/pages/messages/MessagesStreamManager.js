import { MessagesState } from './MessagesState.js';
import { MessagesDomUtils } from './MessagesDomUtils.js';

export class MessagesStreamManager {
  static connectStream(cId, config) {
    if (MessagesState.state.sseSource) {
      MessagesState.state.sseSource.close();
      MessagesState.state.sseSource = null;
    }
    if (cId <= 0) return;

    const {
      endpointStream,
      endpointSeen,
      csrfToken,
      currentUserId,
      messagesContainer,
      scrollBottomBtn,
      scrollBadge,
      convList,
      typingIndicator,
      statusText,
      i18nDeleted,
    } = config;

    try {
      MessagesState.state.sseSource = new EventSource(`${endpointStream}${cId}`);

      MessagesState.state.sseSource.addEventListener('new_dm', (event) => {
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
              MessagesDomUtils.scrollToBottom(messagesContainer, true);
            } else if (scrollBottomBtn) {
              MessagesState.state.unreadCount++;
              if (scrollBadge) {
                scrollBadge.textContent = String(MessagesState.state.unreadCount);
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

      MessagesState.state.sseSource.addEventListener('dm_typing', (event) => {
        try {
          const parsed = JSON.parse(event.data);
          const data = parsed.data || parsed;
          const isTyping = Boolean(data.is_typing);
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

      MessagesState.state.sseSource.addEventListener('dm_seen', (event) => {
        try {
          const parsed = JSON.parse(event.data);
          const data = parsed.data || parsed;
          const lastSeenId = parseInt(data.last_seen_message_id || '0', 10);
          if (lastSeenId > 0) {
            MessagesDomUtils.markMessagesReadInDom(lastSeenId);
          }
        } catch (_) {}
      });

      MessagesState.state.sseSource.addEventListener('dm_message_deleted', (event) => {
        try {
          const parsed = JSON.parse(event.data);
          const data = parsed.data || parsed;
          const deletedId = parseInt(data.message_id || '0', 10);
          if (deletedId > 0) {
            MessagesDomUtils.markMessageDeletedInDom(deletedId, i18nDeleted);
          }
        } catch (_) {}
      });
    } catch (_) {}
  }
}
