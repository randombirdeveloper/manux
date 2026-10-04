export class DiscoveryStatePersistence {
  constructor(controller) {
    this.controller = controller;
    this.storageKey = controller.storageKey;
  }

  saveScrollState() {
    const state = {
      scrollY: window.scrollY,
      html: this.controller.container.innerHTML,
      nextCursor: this.controller.nextCursor,
      hasMore: this.controller.hasMore,
      sessionId: this.controller.sessionId,
      source: this.controller.source,
      sort: this.controller.sort,
      tenantId: this.controller.tenantId,
      userId: this.controller.userId,
      locale: this.controller.locale,
      preferenceVersion: this.controller.preferenceVersion,
      savedAt: Date.now(),
    };
    try {
      sessionStorage.setItem(this.storageKey, JSON.stringify(state));
    } catch (_) {}
  }

  restoreScrollState() {
    let raw = null;
    try {
      raw = sessionStorage.getItem(this.storageKey);
    } catch (_) {}
    if (!raw) return;

    try {
      const state = JSON.parse(raw);
      sessionStorage.removeItem(this.storageKey);

      const matchesContext = state.tenantId === this.controller.tenantId
        && Number(state.userId) === this.controller.userId
        && state.locale === this.controller.locale
        && (state.source || 'all') === this.controller.source
        && (state.sort || 'for_you') === this.controller.sort
        && Number(state.preferenceVersion) === this.controller.preferenceVersion
        && Number(state.savedAt) > Date.now() - (30 * 60 * 1000);
      if (!matchesContext) return;

      if (state.html && state.scrollY > 0) {
        this.controller.container.innerHTML = state.html;
        this.controller.nextCursor = state.nextCursor;
        this.controller.hasMore = state.hasMore;
        this.controller.sessionId = state.sessionId;

        window.scrollTo({ top: state.scrollY, behavior: 'instant' });
      }
    } catch (e) {}
  }
}
