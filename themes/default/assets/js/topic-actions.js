import { ThreadBookmarkActions } from './topic-actions/ThreadBookmarkActions.js';
import { ThreadSubscriptionActions } from './topic-actions/ThreadSubscriptionActions.js';
import { ThreadShareActions } from './topic-actions/ThreadShareActions.js';

export function initTopicActions() {
  if (window.__topicActionsInitialized) {
    return;
  }
  window.__topicActionsInitialized = true;

  document.addEventListener('click', async (e) => {
    const bookmarkBtn = e.target.closest('[data-remove-bookmark]');
    if (bookmarkBtn) {
      await ThreadBookmarkActions.handleRemoveBookmark(bookmarkBtn);
      return;
    }

    const subBtn = e.target.closest('[data-unfollow-thread]');
    if (subBtn) {
      await ThreadSubscriptionActions.handleUnfollowThread(subBtn);
      return;
    }

    const toggleBookmarkBtn = e.target.closest('[data-toggle-bookmark]');
    if (toggleBookmarkBtn) {
      await ThreadBookmarkActions.handleToggleBookmark(toggleBookmarkBtn);
      return;
    }

    const followBtn = e.target.closest('[data-action="follow-thread"], [data-toggle-subscribe]');
    if (followBtn) {
      e.preventDefault();
      await ThreadSubscriptionActions.handleFollowToggle(followBtn);
      return;
    }

    const shareToggleBtn = e.target.closest('[data-action="toggle-share-menu"]');
    if (shareToggleBtn) {
      e.preventDefault();
      e.stopPropagation();
      ThreadShareActions.handleToggleShare(shareToggleBtn);
      return;
    }

    const copyShareBtn = e.target.closest('[data-action="copy-share-url"]');
    if (copyShareBtn) {
      e.preventDefault();
      await ThreadShareActions.handleCopyShareUrl(copyShareBtn);
      return;
    }
  });

  document.addEventListener('click', (e) => {
    if (!e.target.closest('.thread-share-wrap')) {
      ThreadShareActions.closeAllShareDropdowns();
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      ThreadShareActions.closeAllShareDropdowns();
    }
  });
}
