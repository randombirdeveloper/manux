export class DiscoveryFeedbackManager {
  constructor(controller) {
    this.controller = controller;
    this.container = controller.container;
  }

  setup() {
    this.cardClickHandler = (e) => {
      const toggle = e.target.closest('[data-menu-toggle]');
      if (toggle) {
        e.preventDefault();
        e.stopPropagation();
        const popover = toggle.nextElementSibling;
        if (popover) {
          const isHidden = popover.hasAttribute('hidden');
          document.querySelectorAll('.feed-card__menu-popover').forEach((p) => {
            p.setAttribute('hidden', '');
            p.previousElementSibling?.setAttribute('aria-expanded', 'false');
          });
          if (isHidden) {
            popover.removeAttribute('hidden');
            toggle.setAttribute('aria-expanded', 'true');
          }
        }
        return;
      }

      if (!e.target.closest('.feed-card__menu-dropdown')) {
        document.querySelectorAll('.feed-card__menu-popover').forEach((p) => {
          p.setAttribute('hidden', '');
          p.previousElementSibling?.setAttribute('aria-expanded', 'false');
        });
      }

      const actionBtn = e.target.closest('.feed-card__menu-item');
      if (actionBtn) {
        e.preventDefault();
        const action = actionBtn.getAttribute('data-action');
        const targetType = actionBtn.getAttribute('data-target-type') || actionBtn.getAttribute('data-content-type') || 'thread';
        const targetId = parseInt(actionBtn.getAttribute('data-target-id') || actionBtn.getAttribute('data-content-id') || actionBtn.getAttribute('data-thread-id') || '0', 10);
        const card = actionBtn.closest('.feed-card');

        this.sendFeedback(action, targetType, targetId, card);
      }

      const link = e.target.closest('.feed-card__title-link, .feed-card__read-btn');
      if (link) {
        this.controller.saveScrollState();
      }
    };
    document.addEventListener('click', this.cardClickHandler, { signal: this.controller.lifecycleAbortController.signal });
  }

  async sendFeedback(action, targetType, targetId, cardEl) {
    try {
      const feedbackEndpoint = this.controller.container?.getAttribute('data-feedback-endpoint')
        || window.__appConfig?.api?.feedFeedback
        || '/api/v1/feed/feedback';
      if (!feedbackEndpoint) return;
      await this.controller.request(feedbackEndpoint, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({ action, target_type: targetType, target_id: targetId }),
      });
      this.controller.preferenceVersion++;
      const selector = targetType === 'category'
        ? `[data-category-id="${targetId}"]`
        : targetType === 'author'
          ? `[data-author-id="${targetId}"]`
          : targetType === 'blog'
            ? `[data-content-type="blog"][data-content-id="${targetId}"]`
            : `[data-thread-id="${targetId}"]`;
      this.container.querySelectorAll(selector).forEach((card) => {
        card.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
        card.style.opacity = '0';
        card.style.transform = 'scale(0.95)';
        const timer = window.setTimeout(() => {
          card.remove();
          this.controller.removalTimers.delete(timer);
          if (this.container.querySelectorAll('.feed-card').length === 0) {
            this.controller.setFeedState('empty');
          }
        }, 300);
        this.controller.removalTimers.add(timer);
      });
    } catch (err) {
      if (err?.name !== 'AbortError') {
        this.controller.showError(window.ForumFeedI18n?.feedback_error || err?.message);
      }
    }
  }

  destroy() {
    if (this.cardClickHandler) {
      document.removeEventListener('click', this.cardClickHandler);
    }
  }
}
