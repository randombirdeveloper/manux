'use strict';

(function () {
  const loadedScripts = new Set();
  const loadedStyles = new Set();

  function loadStyleSheet(url) {
    if (!url || loadedStyles.has(url)) {
      return Promise.resolve();
    }
    if (document.querySelector(`link[href="${url}"]`)) {
      loadedStyles.add(url);
      return Promise.resolve();
    }
    return new Promise((resolve, reject) => {
      const link = document.createElement('link');
      link.rel = 'stylesheet';
      link.href = url;
      link.onload = () => {
        loadedStyles.add(url);
        resolve();
      };
      link.onerror = reject;
      document.head.appendChild(link);
    });
  }

  function loadScript(url, scriptType = '') {
    if (!url || loadedScripts.has(url)) {
      return Promise.resolve();
    }
    if (document.querySelector(`script[src="${url}"]`)) {
      loadedScripts.add(url);
      return Promise.resolve();
    }
    return new Promise((resolve, reject) => {
      const script = document.createElement('script');
      script.src = url;
      if (scriptType !== '') {
        script.type = scriptType;
      } else {
        script.defer = true;
      }
      script.onload = () => {
        loadedScripts.add(url);
        resolve();
      };
      script.onerror = reject;
      document.body.appendChild(script);
    });
  }

  function activateLazyEditor(container, pendingActionTarget = null) {
    if (!container || container.dataset.richEditorLoaded === 'true' || container.dataset.richEditorLoading === 'true') {
      return Promise.resolve();
    }

    container.dataset.richEditorLoading = 'true';

    const scriptUrl = container.dataset.scriptUrl || '/assets/js/rich-editor.js';
    const scriptType = container.dataset.scriptType || '';
    const styleUrl = container.dataset.styleUrl || '';
    const loadingText = container.dataset.loadingText || '';
    const errorText = container.dataset.errorText || '';
    const retryText = container.dataset.retryText || '';
    const plainText = container.dataset.plainText || '';

    const skeletonEl = container.querySelector('[data-rich-editor-skeleton]');
    const statusEl = container.querySelector('[data-rich-editor-status]');
    let statusTimer = null;
    if (statusEl) {
      statusEl.textContent = '';
      statusEl.classList.add('hidden');
      statusTimer = window.setTimeout(() => {
        statusEl.textContent = loadingText;
        statusEl.classList.remove('hidden');
      }, 250);
    }

    return Promise.all([
      styleUrl ? loadStyleSheet(styleUrl) : Promise.resolve(),
      loadScript(scriptUrl, scriptType)
    ]).then(() => {
      if (statusTimer !== null) {
        window.clearTimeout(statusTimer);
      }
      container.dataset.richEditorLoading = 'false';
      container.dataset.richEditorLoaded = 'true';
      container.dataset.richEditor = 'true';

      if (skeletonEl) {
        skeletonEl.remove();
      }
      if (statusEl) {
        statusEl.remove();
      }

      if (typeof window.initRichEditors === 'function') {
        window.initRichEditors(container.parentElement || document);
      }

      const proseMirrorEl = container.querySelector('.ProseMirror') || container.querySelector('[data-rich-editor-visual]');
      if (proseMirrorEl && typeof proseMirrorEl.focus === 'function') {
        proseMirrorEl.focus();
      }

      if (pendingActionTarget && typeof pendingActionTarget.click === 'function' && container.contains(pendingActionTarget)) {
        window.setTimeout(() => {
          pendingActionTarget.click();
        }, 0);
      }

      container.dispatchEvent(new CustomEvent('rich-editor:ready', { bubbles: true }));
    }).catch(err => {
      if (statusTimer !== null) {
        window.clearTimeout(statusTimer);
      }
      container.dataset.richEditorLoading = 'false';
      if (statusEl) {
        statusEl.textContent = '';
        statusEl.classList.remove('hidden');
        const errMsg = document.createElement('span');
        errMsg.className = 'text-xs text-danger mr-2';
        errMsg.textContent = errorText;
        statusEl.appendChild(errMsg);

        const retryBtn = document.createElement('button');
        retryBtn.type = 'button';
        retryBtn.className = 'btn btn--xs btn--outline mr-2';
        retryBtn.textContent = retryText;
        retryBtn.addEventListener('click', () => activateLazyEditor(container));
        statusEl.appendChild(retryBtn);

        const plainBtn = document.createElement('button');
        plainBtn.type = 'button';
        plainBtn.className = 'btn btn--xs btn--ghost';
        plainBtn.textContent = plainText;
        plainBtn.addEventListener('click', () => {
          container.dataset.richEditorMode = 'plain';
          if (skeletonEl) {
            skeletonEl.remove();
          }
          statusEl.remove();
          const sourceTextarea = container.querySelector('[data-rich-editor-source]');
          if (sourceTextarea) {
            sourceTextarea.classList.remove('hidden');
            sourceTextarea.focus();
          }
        });
        statusEl.appendChild(plainBtn);
      }
    });
  }

  function initLazyTriggers() {
    document.querySelectorAll('[data-rich-editor-lazy="true"]').forEach(container => {
      if (container.dataset.richEditorLoaded === 'true' && !container._richEditorInstance) {
        container.dataset.richEditorLoaded = 'false';
        container.dataset.richEditorLoading = 'false';
        container.dataset.richEditorInit = 'false';
        activateLazyEditor(container);
      }

      if (container.__lazyInitialized) {
        return;
      }
      container.__lazyInitialized = true;

      container.addEventListener('click', (e) => {
        if ((container.dataset.richEditorLoaded === 'true' && container._richEditorInstance) || container.dataset.richEditorLoading === 'true') {
          return;
        }
        const toolbarBtn = e.target && typeof e.target.closest === 'function'
          ? e.target.closest('.rich-editor-toolbar button')
          : null;
        activateLazyEditor(container, toolbarBtn);
      });

      container.addEventListener('focusin', () => {
        if ((container.dataset.richEditorLoaded === 'true' && container._richEditorInstance) || container.dataset.richEditorLoading === 'true') {
          return;
        }
        activateLazyEditor(container);
      });

      const textarea = container.querySelector('textarea');
      if (textarea) {
        textarea.addEventListener('focus', () => activateLazyEditor(container), { once: true });
      }
    });

    document.querySelectorAll('[data-action="reply"], a[href*="#reply-editor"], [data-reply-trigger]').forEach(btn => {
      if (btn.__replyLazyBound) {
        return;
      }
      btn.__replyLazyBound = true;
      btn.addEventListener('click', () => {
        const targetEditor = document.querySelector('[data-rich-editor-lazy="true"]');
        if (targetEditor) {
          activateLazyEditor(targetEditor);
        }
      });
    });

    if (window.location.hash === '#reply-editor' || window.location.hash === '#thread-reply-editor') {
      const hashEditor = document.querySelector('[data-rich-editor-lazy="true"]');
      if (hashEditor) {
        activateLazyEditor(hashEditor);
      }
    }
  }

  window.activateLazyRichEditor = activateLazyEditor;

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initLazyTriggers);
  } else {
    initLazyTriggers();
  }

  window.addEventListener('htmx:after:swap', initLazyTriggers);
  window.addEventListener('app:historyRestored', initLazyTriggers);
  document.addEventListener('app:pageReady', initLazyTriggers);
  window.addEventListener('rich-editor:load', e => {
    const target = (e && e.detail && e.detail.target) || document.querySelector('[data-rich-editor-lazy="true"]');
    if (target) {
      activateLazyEditor(target);
    }
  });
})();
