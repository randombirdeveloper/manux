export class DmMessageRenderer {
  static escapeHtml(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  static formatTime(dateStr) {
    if (!dateStr) return '';
    const d = new Date(dateStr.replace(/-/g, '/'));
    if (isNaN(d.getTime())) return '';
    return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
  }

  static getLabel(key) {
    const i18n = window.ForumDmI18n || {};
    if (i18n[key]) return i18n[key];
    const lang = (document.documentElement.lang || 'tr').toLowerCase().slice(0, 2);
    const dict = {
      tr: { read: 'Okundu', delivered: 'İletildi', sent: 'Gönderildi', deleted: 'Bu mesaj silindi.' },
      de: { read: 'Gelesen', delivered: 'Zugestellt', sent: 'Gesendet', deleted: 'Diese Nachricht wurde gelöscht.' },
      en: { read: 'Read', delivered: 'Delivered', sent: 'Sent', deleted: 'This message was deleted.' },
    };
    return (dict[lang] || dict.tr)[key] || '';
  }

  static buildStatusIcon(status) {
    if (status === 'read') {
      return `<span class="dm-status text-blue-500" title="${DmMessageRenderer.escapeHtml(DmMessageRenderer.getLabel('read'))}"><i class="fa-solid fa-check-double text-[10px]"></i></span>`;
    }
    if (status === 'delivered') {
      return `<span class="dm-status text-slate-400" title="${DmMessageRenderer.escapeHtml(DmMessageRenderer.getLabel('delivered'))}"><i class="fa-solid fa-check-double text-[10px]"></i></span>`;
    }
    return `<span class="dm-status text-slate-400" title="${DmMessageRenderer.escapeHtml(DmMessageRenderer.getLabel('sent'))}"><i class="fa-solid fa-check text-[10px]"></i></span>`;
  }

  static renderMessageItem(msg) {
    const isMine = !!msg.is_mine;
    const isDeleted = !!msg.is_deleted;
    const msgId = msg.id || 0;
    const bodyText = DmMessageRenderer.escapeHtml(msg.body || '');
    const timeText = DmMessageRenderer.formatTime(msg.created_at);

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
            ${DmMessageRenderer.buildStatusIcon(msg.status || (msg.is_read ? 'read' : 'delivered'))}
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
  }

  static updateMessageDeletedDom(messageId) {
    const row = document.querySelector(`.dm-msg-row[data-msg-id="${messageId}"]`);
    if (!row) return;
    const delBtn = row.querySelector('.dm-delete-btn');
    if (delBtn) delBtn.remove();
    const bubble = row.querySelector('.rounded-2xl');
    if (bubble) {
      bubble.className = 'rounded-2xl px-3 py-1.5 max-w-[82%] break-words bg-slate-100 dark:bg-slate-800 text-slate-400 italic';
      bubble.textContent = DmMessageRenderer.getLabel('deleted');
    }
  }

  static updateSeenDom(lastSeenId) {
    const rows = document.querySelectorAll('.dm-msg-row');
    rows.forEach((row) => {
      const rowId = parseInt(row.getAttribute('data-msg-id') || '0', 10);
      if (rowId <= lastSeenId) {
        const statusSpan = row.querySelector('.dm-status');
        if (statusSpan) {
          statusSpan.className = 'dm-status text-blue-500';
          statusSpan.title = DmMessageRenderer.getLabel('read');
          statusSpan.innerHTML = '<i class="fa-solid fa-check-double text-[10px]"></i>';
        }
      }
    });
  }

  static showTypingIndicator(isTyping) {
    const indicator = document.getElementById('dm-popover-typing-indicator');
    if (!indicator) return;
    if (isTyping) {
      indicator.classList.remove('hidden');
    } else {
      indicator.classList.add('hidden');
    }
  }

  static scrollToBottom() {
    const container = document.getElementById('dm-popover-messages-container');
    if (container) {
      container.scrollTop = container.scrollHeight;
    }
  }
}
