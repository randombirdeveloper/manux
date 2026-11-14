import './user-hover-card.js';
import './postbit-layout.js';
import './dm-chat-bridge.js';
import { initTopicActions } from './topic-actions.js';
import './postbit-actions.js';
import { PostbitEditorToolbar } from './postbit/PostbitEditorToolbar.js';
import { PostbitReplyPreview } from './postbit/PostbitReplyPreview.js';
import { PostbitReplyEditor } from './postbit/PostbitReplyEditor.js';
import { PostbitActionsHandler } from './postbit/PostbitActionsHandler.js';

(() => {
  if (typeof initTopicActions !== 'undefined') {
    initTopicActions();
  }
  if (window.__postbitScriptLoaded) {
    if (window.initPostbit) {
      window.initPostbit();
    }
    return;
  }
  window.__postbitScriptLoaded = true;

  PostbitEditorToolbar.init();
  PostbitReplyPreview.initToggleListener();

  window.initPostbit = () => {
    PostbitReplyPreview.setupCodeCopyButtons();
    PostbitReplyEditor.setupReplyEditor();
    PostbitActionsHandler.init();
    if (window.initUserHoverCard) {
      window.initUserHoverCard();
    }
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
      window.initPostbit();
    });
  } else {
    window.initPostbit();
  }

  document.addEventListener('submit', (e) => {
    const target = e.target;
    if (target && target instanceof HTMLFormElement && typeof target.action === 'string' && (/\/(logout|cikis|abmelden)\b/.test(target.action) || target.dataset.actionType === 'logout')) {
      const keysToRemove = [];
      for (let i = 0; i < localStorage.length; i++) {
        const key = localStorage.key(i);
        if (key && key.startsWith('forum_reply_draft_')) {
          keysToRemove.push(key);
        }
      }
      keysToRemove.forEach((k) => localStorage.removeItem(k));
    }
  });

  document.addEventListener('app:pageReady', () => {
    window.initPostbit();
  });

  document.addEventListener('htmx:after:swap', () => {
    window.initPostbit();
  });
})();
