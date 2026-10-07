import { MessagesState } from './messages/MessagesState.js';
import { MessagesDomUtils } from './messages/MessagesDomUtils.js';
import { MessagesSearchManager } from './messages/MessagesSearchManager.js';
import { MessagesActionManager } from './messages/MessagesActionManager.js';
import { MessagesStreamManager } from './messages/MessagesStreamManager.js';

export function destroyMessagesPage() {
  MessagesState.reset();
}

export function initMessagesPage() {
  const appEl = document.getElementById('dm-messenger-app');
  if (!appEl || appEl.__messagesInitialized) {
    return;
  }
  destroyMessagesPage();
  appEl.__messagesInitialized = true;
  MessagesState.state.appEl = appEl;

  const currentUserId = parseInt(appEl.dataset.currentUserId || '0', 10);
  MessagesState.state.activeCid = parseInt(appEl.dataset.activeCid || '0', 10);
  MessagesState.state.recipientId = parseInt(appEl.dataset.recipientId || '0', 10);
  const csrfToken = appEl.dataset.csrf || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

  const endpointSend = appEl.dataset.endpointSend || window.__appConfig?.api?.dmSend || '';
  const endpointDelete = appEl.dataset.endpointDelete || window.__appConfig?.api?.dmDelete || '';
  const endpointTyping = appEl.dataset.endpointTyping || window.__appConfig?.api?.dmTyping || '';
  const endpointSeen = appEl.dataset.endpointSeen || window.__appConfig?.api?.dmSeen || '';
  const endpointStream = appEl.dataset.endpointStream || window.__appConfig?.api?.dmStream || '';
  const endpointRecipients = appEl.dataset.endpointRecipients || window.__appConfig?.api?.dmRecipients || '';

  const i18nDeleteConfirm = appEl.dataset.i18nDeleteConfirm || '';
  const i18nDeleted = appEl.dataset.i18nDeleted || '';
  const i18nConfirmYes = appEl.dataset.i18nConfirmYes || '';
  const i18nCancel = appEl.dataset.i18nCancel || '';
  const i18nSending = appEl.dataset.i18nSending || '';
  const i18nSendFailed = appEl.dataset.i18nSendFailed || '';
  const i18nSearchNoResults = appEl.dataset.i18nSearchNoResults || '';
  const i18nErrorTitle = appEl.dataset.i18nErrorTitle || '';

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

  MessagesDomUtils.scrollToBottom(messagesContainer, false);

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
    if (MessagesState.state.activeCid > 0 || MessagesState.state.recipientId > 0) {
      if (activeChatWrapper) activeChatWrapper.classList.remove('hidden');
    } else {
      if (noChatSelected) noChatSelected.classList.remove('hidden');
      appEl.classList.remove('dm-show-chat');
    }
  };

  if (newChatBtn) newChatBtn.addEventListener('click', showNewChatMode);
  document.querySelectorAll('[data-action="new-chat"]').forEach((btn) => {
    if (btn !== newChatBtn) btn.addEventListener('click', showNewChatMode);
  });
  if (newChatBackBtn) newChatBackBtn.addEventListener('click', hideNewChatMode);

  if (removeRecipientBtn) {
    removeRecipientBtn.addEventListener('click', () => {
      if (selectedRecipientCard) selectedRecipientCard.classList.add('hidden');
      MessagesState.state.recipientId = 0;
      const rInput = document.getElementById('dm-composer-recipient-id');
      if (rInput) rInput.value = '0';
      if (recipientSearchInput) {
        recipientSearchInput.value = '';
        recipientSearchInput.focus();
      }
    });
  }

  if (messagesContainer) {
    messagesContainer.addEventListener('scroll', () => {
      const isNearBottom = messagesContainer.scrollHeight - messagesContainer.scrollTop - messagesContainer.clientHeight < 40;
      if (isNearBottom && scrollBottomBtn) {
        scrollBottomBtn.classList.add('hidden');
        MessagesState.state.unreadCount = 0;
        if (scrollBadge) {
          scrollBadge.classList.add('hidden');
          scrollBadge.textContent = '0';
        }
      }
    });
  }

  if (scrollBottomBtn) {
    scrollBottomBtn.addEventListener('click', () => {
      MessagesDomUtils.scrollToBottom(messagesContainer, true);
      scrollBottomBtn.classList.add('hidden');
      MessagesState.state.unreadCount = 0;
      if (scrollBadge) {
        scrollBadge.classList.add('hidden');
        scrollBadge.textContent = '0';
      }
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
      if (MessagesState.state.sseSource) {
        MessagesState.state.sseSource.close();
        MessagesState.state.sseSource = null;
      }
    });
  }

  MessagesSearchManager.initConversationFilter(searchInput, convList);

  MessagesSearchManager.initRecipientSearch({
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
  });

  MessagesActionManager.initMessageDelete({
    messagesContainer,
    endpointDelete,
    csrfToken,
    i18nDeleteConfirm,
    i18nDeleted,
    i18nConfirmYes,
    i18nCancel,
  });

  const streamConfig = {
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
  };

  MessagesActionManager.initComposer({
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
    onNewConversationStarted: (newCid) => MessagesStreamManager.connectStream(newCid, streamConfig),
  });

  if (MessagesState.state.activeCid > 0) {
    MessagesStreamManager.connectStream(MessagesState.state.activeCid, streamConfig);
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
