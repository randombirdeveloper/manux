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

  static renderMessageRow(msg, options = {}) {
    const mId = msg.id;
    const isMine = Boolean(msg.is_mine);
    const isDeleted = Boolean(msg.is_deleted);
    const mBody = msg.body || '';
    const mStatus = msg.status || (msg.is_read ? 'read' : 'delivered');
    const mTime = msg.created_at ? msg.created_at.slice(11, 16) : '';

    const row = document.createElement('div');
    row.className = `dm-msg-row ${isMine ? 'is-mine' : 'is-other'}`;
    row.setAttribute('data-msg-id', String(mId));

    if (!isMine) {
      const avatarWrap = document.createElement('div');
      avatarWrap.className = 'dm-avatar-wrap dm-avatar-wrap--sm user-avatar-wrap relative overflow-hidden inline-flex items-center justify-center';
      avatarWrap.setAttribute('data-user-avatar', '');

      const initials = document.createElement('div');
      initials.className = 'dm-avatar-initials avatar-fallback text-xs';
      initials.setAttribute('data-avatar-fallback', '');
      initials.setAttribute('aria-hidden', 'true');
      initials.textContent = options.recipientInitials || 'U';
      avatarWrap.appendChild(initials);

      if (options.recipientAvatar && options.recipientAvatar !== '/assets/avatars/default.png') {
        const img = document.createElement('img');
        img.src = options.recipientAvatar;
        img.alt = options.recipientName || '';
        img.className = 'dm-avatar-img user-avatar-img opacity-0';
        img.setAttribute('data-avatar-img', '');
        img.width = 28;
        img.height = 28;
        avatarWrap.appendChild(img);
      }
      row.appendChild(avatarWrap);
    }

    const wrapper = document.createElement('div');
    wrapper.className = 'dm-msg-wrapper';

    const bubbleGroup = document.createElement('div');
    bubbleGroup.className = 'dm-bubble-group';

    if (isMine && !isDeleted) {
      const delBtn = document.createElement('button');
      delBtn.type = 'button';
      delBtn.className = 'dm-delete-btn';
      delBtn.setAttribute('data-id', String(mId));
      delBtn.setAttribute('aria-label', options.i18nDeleteConfirm || '');
      delBtn.innerHTML = '<i class="fa-solid fa-trash-can" aria-hidden="true"></i>';
      bubbleGroup.appendChild(delBtn);
    }

    const bubble = document.createElement('div');
    bubble.className = `dm-msg-bubble ${isDeleted ? 'is-deleted' : ''}`;
    bubble.textContent = isDeleted ? (options.i18nDeleted || '') : mBody;
    bubbleGroup.appendChild(bubble);

    const footer = document.createElement('div');
    footer.className = 'dm-msg-footer';

    const timeEl = document.createElement('time');
    timeEl.textContent = mTime;
    footer.appendChild(timeEl);

    if (isMine && !isDeleted) {
      const statusSpan = document.createElement('span');
      statusSpan.className = 'dm-status-indicator';
      statusSpan.setAttribute('data-status', mStatus);
      if (mStatus === 'read') {
        statusSpan.innerHTML = '<i class="fa-solid fa-check-double dm-check-icon is-read" aria-hidden="true"></i>';
      } else if (mStatus === 'delivered') {
        statusSpan.innerHTML = '<i class="fa-solid fa-check-double dm-check-icon" aria-hidden="true"></i>';
      } else {
        statusSpan.innerHTML = '<i class="fa-solid fa-check dm-check-icon" aria-hidden="true"></i>';
      }
      footer.appendChild(statusSpan);
    }

    wrapper.appendChild(bubbleGroup);
    wrapper.appendChild(footer);
    row.appendChild(wrapper);

    return row;
  }
}
