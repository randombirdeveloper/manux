import { MessagesState } from './MessagesState.js';
import { MessagesDomUtils } from './MessagesDomUtils.js';

export class MessagesActionManager {
  static initMessageDelete(config) {
    const { messagesContainer, endpointDelete, csrfToken, i18nDeleteConfirm, i18nDeleted, i18nConfirmYes, i18nCancel } = config;
    if (!messagesContainer) return;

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
            MessagesDomUtils.markMessageDeletedInDom(msgId, i18nDeleted);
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

  static async sendTypingStatus(isTyping, endpointTyping, csrfToken) {
    if (MessagesState.state.activeCid <= 0) return;
    try {
      await fetch(`${endpointTyping}/${MessagesState.state.activeCid}`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrfToken,
          'Accept': 'application/json',
        },
        body: JSON.stringify({ is_typing: isTyping }),
      });
      MessagesState.state.isTypingSent = isTyping;
    } catch (_) {}
  }

  static initComposer(config) {
    const {
      composerForm,
      composerInput,
      endpointSend,
      endpointTyping,
      csrfToken,
      messagesContainer,
      convList,
      i18nSending,
      i18nSendFailed,
      i18nErrorTitle,
      i18nDeleteConfirm,
      onNewConversationStarted,
    } = config;

    if (!composerInput) return;

    MessagesDomUtils.autoResizeComposer(composerInput);
    composerInput.addEventListener('input', () => {
      MessagesDomUtils.autoResizeComposer(composerInput);
      if (MessagesState.state.activeCid <= 0) return;
      if (!MessagesState.state.isTypingSent) {
        MessagesActionManager.sendTypingStatus(true, endpointTyping, csrfToken);
      }
      clearTimeout(MessagesState.state.typingTimer);
      MessagesState.state.typingTimer = setTimeout(() => {
        MessagesActionManager.sendTypingStatus(false, endpointTyping, csrfToken);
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

    if (!composerForm) return;

    composerForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const content = composerInput.value.trim();
      if (!content) return;

      clearTimeout(MessagesState.state.typingTimer);
      if (MessagesState.state.activeCid > 0 && MessagesState.state.isTypingSent) {
        MessagesActionManager.sendTypingStatus(false, endpointTyping, csrfToken);
      }

      const sendBtn = document.getElementById('dm-composer-send-btn');
      if (sendBtn) sendBtn.disabled = true;
      composerInput.disabled = true;

      const tempId = `temp_${Date.now()}_${Math.random().toString(36).slice(2, 7)}`;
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
        MessagesDomUtils.scrollToBottom(messagesContainer, true);
      }

      composerInput.value = '';
      MessagesDomUtils.autoResizeComposer(composerInput);

      try {
        const res = await fetch(endpointSend, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json',
          },
          body: JSON.stringify({
            conversation_id: MessagesState.state.activeCid,
            recipient_id: MessagesState.state.recipientId,
            content: content,
          }),
        });

        const data = await res.json();
        if (res.ok && (data.data || data.message_id)) {
          const payload = data.data || data;
          const newMsgId = payload.message_id || payload.id || Date.now();
          const newCid = payload.conversation_id || MessagesState.state.activeCid;

          if (MessagesState.state.activeCid <= 0 && newCid > 0) {
            MessagesState.state.activeCid = newCid;
            const cidInput = document.getElementById('dm-composer-cid');
            if (cidInput) cidInput.value = String(newCid);
            const url = new URL(window.location.href);
            url.searchParams.set('c', String(newCid));
            url.searchParams.delete('user');
            window.history.pushState({}, '', url.toString());
            onNewConversationStarted(newCid);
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

          const activeConvItem = convList?.querySelector(`.dm-conv-item[data-cid="${MessagesState.state.activeCid}"]`);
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
          MessagesDomUtils.autoResizeComposer(composerInput);

          const errorMsg = data.message || data.error || i18nSendFailed;
          if (typeof window.Swal !== 'undefined') {
            window.Swal.fire({
              icon: 'error',
              title: i18nErrorTitle || '',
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
        MessagesDomUtils.autoResizeComposer(composerInput);
        if (typeof window.Swal !== 'undefined') {
          window.Swal.fire({
            icon: 'error',
            title: i18nErrorTitle || '',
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
}
