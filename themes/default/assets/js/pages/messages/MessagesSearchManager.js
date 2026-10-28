import { MessagesState } from './MessagesState.js';
import { MessagesDomUtils } from './MessagesDomUtils.js';

export class MessagesSearchManager {
  static initConversationFilter(searchInput, convList) {
    if (!searchInput || !convList) return;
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

  static initRecipientSearch(config) {
    const {
      recipientSearchInput,
      recipientResults,
      endpointRecipients,
      csrfToken,
      i18nSearchNoResults,
      convList,
      selectedRecipientCard,
      newChatView,
      activeChatWrapper,
      noChatSelected,
      messagesContainer,
      composerInput,
    } = config;

    if (!recipientSearchInput || !recipientResults) return;

    recipientSearchInput.addEventListener('input', (e) => {
      const q = (e.target.value || '').trim();
      clearTimeout(MessagesState.state.searchTimer);
      if (MessagesState.state.searchAbortController) {
        MessagesState.state.searchAbortController.abort();
      }

      if (q.length < 2) {
        recipientResults.innerHTML = '';
        recipientResults.classList.add('hidden');
        return;
      }

      MessagesState.state.searchTimer = setTimeout(async () => {
        MessagesState.state.searchAbortController = new AbortController();
        try {
          const res = await fetch(`${endpointRecipients}?q=${encodeURIComponent(q)}`, {
            signal: MessagesState.state.searchAbortController.signal,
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

              const escapeAttr = (str) => String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
              const safeName = escapeAttr(uName);
              const safeInitials = escapeAttr(uInitials);
              const safeAvatar = escapeAttr(uAvatar);

              const btn = document.createElement('button');
              btn.type = 'button';
              btn.className = 'dm-recipient-item';
              btn.setAttribute('data-user-id', String(uId));
              btn.setAttribute('data-username', uName);

              btn.innerHTML = `
                <div class="dm-avatar-wrap dm-avatar-wrap--sm user-avatar-wrap relative overflow-hidden inline-flex items-center justify-center" data-user-avatar>
                  <div class="dm-avatar-initials avatar-fallback text-xs" data-avatar-fallback>${safeInitials}</div>
                  ${safeAvatar ? `<img src="${safeAvatar}" alt="${safeName}" class="dm-avatar-img user-avatar-img opacity-0" data-avatar-img width="28" height="28" />` : ''}
                </div>
                <span class="font-medium text-sm">${safeName}</span>
              `;

              btn.addEventListener('click', () => {
                const escapedSelector = typeof CSS !== 'undefined' && typeof CSS.escape === 'function' ? CSS.escape(uName) : safeName;
                const existingConv = convList?.querySelector(`.dm-conv-item[data-username="${escapedSelector}"]`);
                if (existingConv) {
                  existingConv.click();
                  return;
                }
                MessagesState.state.recipientId = uId;
                const rInput = document.getElementById('dm-composer-recipient-id');
                if (rInput) rInput.value = String(uId);
                const cidInput = document.getElementById('dm-composer-cid');
                if (cidInput) cidInput.value = '0';
                MessagesState.state.activeCid = 0;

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
                  MessagesDomUtils.autoResizeComposer(composerInput);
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
}
