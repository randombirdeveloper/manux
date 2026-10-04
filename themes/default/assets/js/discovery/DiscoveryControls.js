export class DiscoveryControls {
  constructor(controller) {
    this.controller = controller;
    this.tabButtons = [];
    this.sortButtons = [];
    this.tabClickHandler = null;
    this.sortClickHandler = null;
    this.popstateHandler = null;
  }

  setup() {
    this.tabButtons = Array.from(document.querySelectorAll('.discovery-tab'));
    this.sortButtons = Array.from(document.querySelectorAll('.discovery-sort-btn'));

    this.tabClickHandler = (e) => {
      const btn = e.target.closest('.discovery-tab');
      if (!btn) return;
      const newSource = btn.getAttribute('data-source') || 'all';
      if (newSource === this.controller.source) return;
      this.setSource(newSource);
    };

    this.sortClickHandler = (e) => {
      const btn = e.target.closest('.discovery-sort-btn');
      if (!btn) return;
      const newSort = btn.getAttribute('data-sort') || 'for_you';
      if (newSort === this.controller.sort) return;
      this.setSort(newSort);
    };

    this.tabButtons.forEach((btn) => btn.addEventListener('click', this.tabClickHandler));
    this.sortButtons.forEach((btn) => btn.addEventListener('click', this.sortClickHandler));

    this.popstateHandler = () => this.handlePopState();
    window.addEventListener('popstate', this.popstateHandler);
  }

  handlePopState() {
    try {
      const url = new URL(window.location.href);
      const newSource = url.searchParams.get('source') || 'all';
      const newSort = url.searchParams.get('sort') || 'for_you';
      if (newSource !== this.controller.source || newSort !== this.controller.sort) {
        this.controller.source = newSource;
        this.controller.sort = newSort;
        this.controller.container.setAttribute('data-source', newSource);
        this.controller.container.setAttribute('data-sort', newSort);
        this.tabButtons.forEach((b) => {
          const active = b.getAttribute('data-source') === newSource;
          b.classList.toggle('is-active', active);
          b.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        this.sortButtons.forEach((b) => {
          const active = b.getAttribute('data-sort') === newSort;
          b.classList.toggle('is-active', active);
        });
        this.controller.resetAndReload();
      }
    } catch (_) {}
  }

  setSource(newSource) {
    this.controller.source = newSource;
    this.controller.container.setAttribute('data-source', newSource);
    this.tabButtons.forEach((b) => {
      const active = b.getAttribute('data-source') === newSource;
      b.classList.toggle('is-active', active);
      b.setAttribute('aria-selected', active ? 'true' : 'false');
    });
    this.updateUrlParams({ source: newSource });
    this.controller.resetAndReload();
  }

  setSort(newSort) {
    this.controller.sort = newSort;
    this.controller.container.setAttribute('data-sort', newSort);
    this.sortButtons.forEach((b) => {
      const active = b.getAttribute('data-sort') === newSort;
      b.classList.toggle('is-active', active);
    });
    this.updateUrlParams({ sort: newSort });
    this.controller.resetAndReload();
  }

  updateUrlParams(params) {
    if (typeof window === 'undefined' || !window.history?.pushState) return;
    try {
      const url = new URL(window.location.href);
      Object.entries(params).forEach(([k, v]) => {
        if (v) url.searchParams.set(k, v);
        else url.searchParams.delete(k);
      });
      url.searchParams.delete('cursor');
      url.searchParams.delete('session_id');
      window.history.pushState({}, '', url.toString());
    } catch (_) {}
  }

  destroy() {
    if (this.tabClickHandler && this.tabButtons) {
      this.tabButtons.forEach((b) => b.removeEventListener('click', this.tabClickHandler));
    }
    if (this.sortClickHandler && this.sortButtons) {
      this.sortButtons.forEach((b) => b.removeEventListener('click', this.sortClickHandler));
    }
    if (this.popstateHandler) {
      window.removeEventListener('popstate', this.popstateHandler);
    }
  }
}
