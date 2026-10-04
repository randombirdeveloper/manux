export class MessagesDomUtils {
  static scrollToBottom(messagesContainer, smooth = false) {
    if (!messagesContainer) return;
    if (smooth && typeof messagesContainer.scrollTo === 'function') {
      messagesContainer.scrollTo({ top: messagesContainer.scrollHeight, behavior: 'smooth' });
    } else {
      messagesContainer.scrollTop = messagesContainer.scrollHeight;
    }
  }

  static autoResizeComposer(composerInput) {
    if (!composerInput) return;
    composerInput.style.height = 'auto';
    composerInput.style.height = `${Math.min(composerInput.scrollHeight, 160)}px`;
  }

  static markMessageDeletedInDom(msgId, i18nDeleted) {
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
  }

  static markMessagesReadInDom(lastSeenId) {
    document.querySelectorAll('.dm-msg-row.is-mine').forEach((row) => {
      const mId = parseInt(row.getAttribute('data-msg-id') || '0', 10);
      if (mId <= lastSeenId) {
        const icon = row.querySelector('.dm-check-icon');
        if (icon) {
          icon.className = 'fa-solid fa-check-double dm-check-icon is-read';
        }
      }
    });
  }
}
