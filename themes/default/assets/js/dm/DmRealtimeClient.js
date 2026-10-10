import { DmMessageRenderer } from './DmMessageRenderer.js';

export class DmRealtimeClient {
  constructor() {
    this.sseSource = null;
    this.isTypingSent = false;

    if (typeof window !== 'undefined') {
      window.addEventListener('beforeunload', () => this.disconnectSse());
      window.addEventListener('pagehide', () => this.disconnectSse());
      document.addEventListener('app:cleanup', () => this.disconnectSse());
    }
  }

  getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
  }

  getEndpoint(name, param = null) {
    const appEl = document.getElementById('dm-messenger-app') || document.getElementById('dm-chat-window');
    const key = 'endpoint' + name.charAt(0).toUpperCase() + name.slice(1);
    let url = appEl?.dataset?.[key] || window.__appConfig?.api?.[`dm${name.charAt(0).toUpperCase() + name.slice(1)}`] || '';
    if (url && param !== null) {
      if (url.includes('{id}') || url.includes(':id')) {
        url = url.replace(/\{id\}|:id/, String(param));
      } else if (url.endsWith('/') || url.endsWith('_')) {
        url = url + String(param);
      } else {
        url = url + '/' + String(param);
      }
    }
    return url;
  }

  disconnectSse() {
    if (this.sseSource) {
      this.sseSource.close();
      this.sseSource = null;
    }
  }

  connectSse(conversationId) {
    this.disconnectSse();
    if (conversationId <= 0) return;

    try {
      const streamUrl = this.getEndpoint('stream', conversationId) || window.__appConfig?.api?.dmStreamTemplate?.replace(':id', String(conversationId)) || '';
      if (!streamUrl) return;
      this.sseSource = new EventSource(streamUrl);
      this.sseSource.addEventListener('new_dm', (e) => {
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
              container.insertAdjacentHTML('beforeend', DmMessageRenderer.renderMessageItem({
                id: item.message_id,
                sender_id: item.sender_id,
                body: item.body,
                created_at: item.created_at,
                is_mine: false,
                is_deleted: false,
                status: 'delivered',
              }));
              DmMessageRenderer.scrollToBottom();
              this.markConversationSeen(activeCid, item.message_id);
            }
          }
        } catch (err) {}
      });

      this.sseSource.addEventListener('dm_typing', (e) => {
        try {
          const payload = JSON.parse(e.data);
          const item = payload.data || payload;
          DmMessageRenderer.showTypingIndicator(!!item.is_typing);
        } catch (err) {}
      });

      this.sseSource.addEventListener('dm_seen', (e) => {
        try {
          const payload = JSON.parse(e.data);
          const item = payload.data || payload;
          DmMessageRenderer.updateSeenDom(parseInt(item.last_seen_message_id, 10));
        } catch (err) {}
      });

      this.sseSource.addEventListener('dm_message_deleted', (e) => {
        try {
          const payload = JSON.parse(e.data);
          const item = payload.data || payload;
          DmMessageRenderer.updateMessageDeletedDom(parseInt(item.message_id, 10));
        } catch (err) {}
      });
    } catch (err) {}
  }

  async markConversationSeen(conversationId, lastSeenId) {
    if (conversationId <= 0 || lastSeenId <= 0) return;
    try {
      const seenUrl = this.getEndpoint('seen', conversationId) || window.__appConfig?.api?.dmSeenTemplate?.replace(':id', String(conversationId)) || '';
      if (!seenUrl) return;
      await fetch(seenUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': this.getCsrfToken(),
        },
        body: JSON.stringify({ last_seen_message_id: lastSeenId }),
      });
    } catch (err) {}
  }

  async sendTypingStatus(conversationId, isTyping) {
    if (conversationId <= 0) return;
    try {
      const typingUrl = this.getEndpoint('typing', conversationId) || window.__appConfig?.api?.dmTypingTemplate?.replace(':id', String(conversationId)) || '';
      if (!typingUrl) return;
      await fetch(typingUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': this.getCsrfToken(),
        },
        body: JSON.stringify({ is_typing: isTyping }),
      });
      this.isTypingSent = isTyping;
    } catch (err) {}
  }
}
