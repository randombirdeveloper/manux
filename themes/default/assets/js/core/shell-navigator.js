import { HtmxEvent, HttpHeaderName } from './navigation-constants.js';
import { responseHeader, swapTargetOf } from './htmx-request-info.js';


export class ShellNavigator {
  constructor() {
    this.currentLayoutVersion = parseInt(document.body?.dataset?.layoutVersion || '1', 10);
    this.init();
  }

  init() {
    if (typeof window === 'undefined') return;

    document.body.addEventListener(HtmxEvent.afterRequest, (event) => {
      const ctx = event.detail?.ctx;
      if (!ctx) return;

      const serverVersion = responseHeader(ctx, HttpHeaderName.layoutVersion);
      if (serverVersion) {
        const parsedVersion = parseInt(serverVersion, 10);
        if (!isNaN(parsedVersion) && parsedVersion > this.currentLayoutVersion) {
          if (window.liveDesignerApp && window.liveDesignerApp.hasUnsavedChanges()) {
            console.warn('[ForumShell] Layout version changed on server but designer has unsaved changes.');
            return;
          }
          console.info(`[ForumShell] New layout version detected (${parsedVersion} > ${this.currentLayoutVersion}). Reloading clean shell...`);
          window.location.reload();
        }
      }
    });

    document.body.addEventListener(HtmxEvent.beforeSwap, (event) => {
      this.cleanupBeforeSwap(swapTargetOf(event));
    });

    document.body.addEventListener(HtmxEvent.afterSwap, (event) => {
      this.initAfterSwap(swapTargetOf(event));
    });

    window.ShellNavigator = this;
  }

  cleanupBeforeSwap(target) {
    if (!target) return;

    if (window.activeSortableInstances && Array.isArray(window.activeSortableInstances)) {
      window.activeSortableInstances.forEach((inst) => {
        try {
          if (typeof inst.destroy === 'function') {
            inst.destroy();
          }
        } catch (error) {
          console.error(error);
        }
      });
      window.activeSortableInstances = [];
    }

    const popovers = target.querySelectorAll('[data-popover-open="true"]');
    popovers.forEach((p) => p.setAttribute('data-popover-open', 'false'));
  }

  initAfterSwap(target) {
    if (!target) return;

    const mainContent = document.querySelector('#main-content');
    if (mainContent && !mainContent.getAttribute('role')) {
      mainContent.setAttribute('role', 'main');
    }

    if (typeof window.initPageInteractions === 'function') {
      window.initPageInteractions(target);
    }
  }

  setLayoutVersion(version) {
    this.currentLayoutVersion = version;
    if (document.body) {
      document.body.dataset.layoutVersion = String(version);
    }
  }
}

if (typeof window !== 'undefined') {
  window.shellNavigator = new ShellNavigator();
}
