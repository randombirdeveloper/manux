export class DesignerDockAndViewport {
  constructor(panel, options = {}) {
    this.panel = panel;
    this.dockPosition = this.getInitialDockPosition();
    this.currentViewport = 'desktop';
    this.activeTab = 'tree';
    this.onViewportChange = options.onViewportChange || (() => {});
  }

  getInitialDockPosition() {
    const isSidebarLayout = Boolean(document.querySelector('.layout-sidebar, [data-layout="sidebar"]'));
    let savedDock = null;
    try {
      savedDock = localStorage.getItem('live_designer_dock');
    } catch (_) {}
    return (savedDock === 'right' || savedDock === 'left') ? savedDock : (isSidebarLayout ? 'right' : 'left');
  }

  toggleDock(isOpen = false) {
    this.setDockPosition(this.dockPosition === 'left' ? 'right' : 'left', isOpen);
  }

  setDockPosition(pos, isOpen = false) {
    this.dockPosition = pos;
    try {
      localStorage.setItem('live_designer_dock', pos);
    } catch (_) {}
    this.applyDockPosition(isOpen);
  }

  applyDockPosition(isOpen = false) {
    if (!this.panel) return;
    const isRight = this.dockPosition === 'right';
    this.panel.classList.toggle('live-designer-panel--dock-right', isRight);
    if (isOpen) {
      document.body.classList.toggle('designer-dock-right', isRight);
    }
    const dockBtn = this.panel.querySelector('#btn-designer-dock, [data-live-designer-dock]');
    if (dockBtn) {
      const tooltip = isRight
        ? (window.ForumDesignerI18n?.dock_left_tooltip || '')
        : (window.ForumDesignerI18n?.dock_right_tooltip || '');
      dockBtn.title = tooltip;
      dockBtn.setAttribute('aria-label', tooltip);
    }
  }

  setViewport(viewport) {
    this.currentViewport = viewport;
    this.panel?.querySelectorAll('.viewport-btn').forEach((b) => {
      b.classList.toggle('active', b.dataset.viewport === viewport);
    });
    const canvas = document.querySelector('#page-canvas-wrapper')
      || document.querySelector('.layout-sidebar__content')
      || document.body;
    canvas.classList.remove('viewport-desktop', 'viewport-tablet', 'viewport-mobile');
    canvas.classList.add(`viewport-${viewport}`);
    this.onViewportChange(viewport);
  }

  switchTab(tabName) {
    this.activeTab = tabName;
    const resolvedName = (tabName === 'properties' || tabName === 'inspector')
      ? (this.panel?.querySelector('#tab-pane-properties') ? 'properties' : 'inspector')
      : tabName;
    this.panel?.querySelectorAll('.designer-tab-btn').forEach((b) => {
      const btnTab = b.dataset.tab;
      const isMatch = btnTab === tabName || btnTab === resolvedName
        || ((btnTab === 'properties' || btnTab === 'inspector') && (tabName === 'properties' || tabName === 'inspector'));
      b.classList.toggle('active', isMatch);
    });
    this.panel?.querySelectorAll('.designer-pane').forEach((p) => {
      const isMatch = p.id === `tab-pane-${tabName}` || p.id === `tab-pane-${resolvedName}`;
      p.classList.toggle('hidden', !isMatch);
      p.classList.toggle('active', isMatch);
    });
  }
}
