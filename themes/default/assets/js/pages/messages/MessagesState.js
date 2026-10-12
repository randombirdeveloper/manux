export class MessagesState {
  static state = {
    appEl: null,
    sseSource: null,
    typingTimer: null,
    isTypingSent: false,
    searchAbortController: null,
    searchTimer: null,
    unreadCount: 0,
    activeCid: 0,
    recipientId: 0,
    popstateHandler: null,
  };

  static reset() {
    if (this.state.popstateHandler) {
      window.removeEventListener('popstate', this.state.popstateHandler);
      this.state.popstateHandler = null;
    }
    if (this.state.sseSource) {
      this.state.sseSource.close();
      this.state.sseSource = null;
    }
    if (this.state.typingTimer) {
      clearTimeout(this.state.typingTimer);
      this.state.typingTimer = null;
    }
    if (this.state.searchTimer) {
      clearTimeout(this.state.searchTimer);
      this.state.searchTimer = null;
    }
    if (this.state.searchAbortController) {
      this.state.searchAbortController.abort();
      this.state.searchAbortController = null;
    }
    if (this.state.appEl) {
      this.state.appEl.__messagesInitialized = false;
      this.state.appEl = null;
    }
    this.state.unreadCount = 0;
    this.state.isTypingSent = false;
    this.state.activeCid = 0;
    this.state.recipientId = 0;
  }
}
