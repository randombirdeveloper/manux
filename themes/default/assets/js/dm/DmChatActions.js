import { DmMessageRenderer } from './DmMessageRenderer.js';

export class DmChatActions {
  constructor(realtimeClient) {
    this.realtime = realtimeClient;
  }

  async deleteMessage(messageId) {
    if (messageId <= 0) return;
    const doDelete = async () => {
      try {
        const deleteUrl = this.realtime.getEndpoint('delete', messageId) || window.__appConfig?.api?.dmDeleteTemplate?.replace(':id', String(messageId)) || '';
        if (!deleteUrl) return;
        const res = await fetch(deleteUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': this.realtime.getCsrfToken(),
          },
        });
        const data = await res.json();
        if (data && (data.success || data.data?.success)) {
          DmMessageRenderer.updateMessageDeletedDom(messageId);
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
  }

  async loadMessages(conversationId) {
    const container = document.getElementById('dm-popover-messages-container');
    if (!container || conversationId <= 0) return;

    try {
      const messagesUrl = this.realtime.getEndpoint('messages', conversationId) || window.__appConfig?.api?.dmMessagesTemplate?.replace(':id', String(conversationId)) || '';
      if (!messagesUrl) return;
      const res = await fetch(messagesUrl);
      const json = await res.json();
      const list = json.data?.messages || json.messages || [];

      container.innerHTML = list.map(DmMessageRenderer.renderMessageItem).join('');
      DmMessageRenderer.scrollToBottom();

      if (list.length > 0) {
        const maxId = Math.max(...list.map((m) => m.id || 0));
        if (maxId > 0) {
          this.realtime.markConversationSeen(conversationId, maxId);
        }
      }

      this.realtime.connectSse(conversationId);
    } catch (err) {}
  }

  async openDmChat(recipientId, username = '') {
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
        const convUrl = this.realtime.getEndpoint('conversations') || window.__appConfig?.api?.dmConversations || '';
        if (!convUrl) return;
        const res = await fetch(convUrl);
        const json = await res.json();
        const convs = json.data?.conversations || json.conversations || [];
        const found = convs.find((c) => parseInt(c.recipient?.id, 10) === id);
        if (found) {
          if (activeCidInput) activeCidInput.value = String(found.id);
          await this.loadMessages(found.id);
        } else {
          const container = document.getElementById('dm-popover-messages-container');
          if (container) container.innerHTML = '';
        }
      } catch (err) {}
      return;
    }

    const messagesUrl = window.ForumDmConfig?.messagesUrl || window.__appConfig?.messagesUrl || '';
    window.location.href = `${messagesUrl}?to=${id}`;
  }
}
