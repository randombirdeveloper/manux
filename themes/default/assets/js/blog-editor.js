import { createBlogAutosaver } from './blog-editor/BlogEditorAutosaver.js';
import { bindCoverImageUpload } from './blog-editor/BlogEditorMediaUploader.js';
import { createBlogEditorStatus } from './blog-editor/BlogEditorStatus.js';
import { createBlogTagPreview } from './blog-editor/BlogEditorTagPreview.js';
import { initBlogComments, unmountBlogComments } from './blog-comments.js';

export { initBlogComments, unmountBlogComments, createBlogTagPreview };

export function initBlogEditor(scope = document) {
  const editor = scope.querySelector('[data-blog-editor="true"]:not([data-bound="1"])');
  if (!editor) {
    return;
  }

  editor.setAttribute('data-bound', '1');

  const form = editor.querySelector('#blog-editor-form');
  const titleInput = editor.querySelector('#article-title');
  const contentTextarea = editor.querySelector('#article-content');
  const richEditor = editor.querySelector('[data-rich-editor="true"]');
  const excerptTextarea = editor.querySelector('#article-excerpt');
  const versionInput = editor.querySelector('#blog-editor-version');
  const autosaveBadge = editor.querySelector('#autosave-status');
  const btnPreview = editor.querySelector('#btn-toggle-preview');
  const coverFileInput = editor.querySelector('#cover-file-input');
  const coverPathInput = editor.querySelector('#cover-image-path');
  const coverPreviewBox = editor.querySelector('#cover-preview-box');

  const autosaveUrl = editor.getAttribute('data-autosave-url') || '';
  const uploadUrl = editor.getAttribute('data-upload-url') || '';
  const status = createBlogEditorStatus(editor);
  const errorTitle = editor.dataset.errorTitle || '';
  const validationTitle = editor.dataset.validationTitle || errorTitle;
  const saveError = editor.dataset.saveError || '';
  const uploadError = editor.dataset.uploadError || '';

  const autosaver = createBlogAutosaver({
    form,
    titleInput,
    contentTextarea,
    versionInput,
    autosaveBadge,
    autosaveUrl,
    editor,
    onStatus: (variant, message) => status.show(variant, errorTitle, message || saveError),
    fallbackError: saveError,
  });

  const markDirty = (cb) => autosaver.markDirty(cb);

  if (titleInput) {
    titleInput.addEventListener('input', () => {
      titleInput.removeAttribute('aria-invalid');
      status.hide();
      markDirty();
    });
  }
  if (richEditor) {
    richEditor.addEventListener('rich-editor:change', () => {
      richEditor.removeAttribute('aria-invalid');
      status.hide();
      markDirty();
    });
    richEditor.addEventListener('rich-editor:error', (event) => {
      status.show('danger', errorTitle, event.detail?.message || uploadError);
    });
  } else if (contentTextarea) {
    contentTextarea.addEventListener('input', () => {
      status.hide();
      markDirty();
    });
  }
  if (excerptTextarea) {
    excerptTextarea.addEventListener('input', () => markDirty());
  }

  const isAiCheckbox = editor.querySelector('#article-is-ai-generated');
  if (isAiCheckbox) {
    isAiCheckbox.addEventListener('change', () => markDirty());
  }

  const categoryCheckboxes = editor.querySelectorAll('input[name="category_ids[]"]');
  categoryCheckboxes.forEach((cb) => cb.addEventListener('change', () => markDirty()));

  const tagsInput = editor.querySelector('#article-tags');
  if (tagsInput) {
    tagsInput.addEventListener('input', () => markDirty());
    createBlogTagPreview({ editor, input: tagsInput, onDirty: markDirty });
  }

  bindCoverImageUpload(coverFileInput, coverPathInput, coverPreviewBox, uploadUrl, markDirty, (message) => {
    status.show('danger', errorTitle, message || uploadError);
  }, uploadError);

  if (btnPreview) {
    btnPreview.addEventListener('click', () => {
      const instance = richEditor?._richEditorInstance;
      if (instance && typeof instance.setMode === 'function') {
        instance.setMode('preview');
      } else {
        richEditor?.querySelector('[data-rich-editor-tab="preview"]')?.click();
      }
    });
  }

  window.addEventListener('beforeunload', (e) => {
    if (autosaver.isDirty()) {
      e.preventDefault();
      e.returnValue = '';
    }
  });

  if (form) {
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      const instance = richEditor?._richEditorInstance;
      if (instance && typeof instance.syncToTextarea === 'function') {
        instance.syncToTextarea();
      }

      const title = titleInput?.value.trim() || '';
      const content = instance && typeof instance.getMarkdown === 'function'
        ? instance.getMarkdown().trim()
        : contentTextarea?.value.trim() || '';

      if (!title) {
        titleInput?.setAttribute('aria-invalid', 'true');
        status.show('danger', validationTitle, editor.dataset.titleRequired || '');
        titleInput?.focus();
        return;
      }

      if (!content) {
        richEditor?.setAttribute('aria-invalid', 'true');
        status.show('danger', validationTitle, editor.dataset.contentRequired || '');
        instance?.focus();
        return;
      }

      autosaver.cancelPending();
      status.hide();
      const submitButton = form.querySelector('button[type="submit"]');
      if (submitButton) {
        submitButton.disabled = true;
      }

      try {
        const response = await fetch(form.action, {
          method: form.method || 'POST',
          headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
          },
          body: new FormData(form),
        });

        if (response.redirected) {
          autosaver.resetDirty();
          window.location.assign(response.url);
          return;
        }

        if (!response.ok) {
          const data = await response.json().catch(() => ({}));
          status.show('danger', errorTitle, data.error || data.message || saveError);
          return;
        }

        autosaver.resetDirty();
      } catch (error) {
        status.show('danger', errorTitle, error instanceof Error && error.message ? error.message : saveError);
      } finally {
        if (submitButton) {
          submitButton.disabled = false;
        }
      }
    });
  }
}

if (typeof document !== 'undefined') {
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
      initBlogEditor(document);
      initBlogComments(document);
    });
  } else {
    initBlogEditor(document);
    initBlogComments(document);
  }
  document.addEventListener('app:pageReady', (e) => {
    initBlogEditor(e.detail?.rootElement || document);
    initBlogComments(e.detail?.rootElement || document);
  });
  document.addEventListener('htmx:after:swap', (e) => {
    initBlogEditor((e.detail?.ctx?.target ?? e.target) || document);
    initBlogComments((e.detail?.ctx?.target ?? e.target) || document);
  });
}
