import { applyMarkdownFormat } from './blog-editor/BlogEditorMarkdownToolbar.js';
import { createBlogAutosaver } from './blog-editor/BlogEditorAutosaver.js';
import { bindInlineImageUpload, bindCoverImageUpload } from './blog-editor/BlogEditorMediaUploader.js';
import { updateLivePreview } from './blog-editor/BlogEditorPreview.js';
import { initBlogComments, unmountBlogComments } from './blog-comments.js';

export { initBlogComments, unmountBlogComments };

export function initBlogEditor(scope = document) {
  const editor = scope.querySelector('[data-blog-editor="true"]:not([data-bound="1"])');
  if (!editor) {
    return;
  }

  editor.setAttribute('data-bound', '1');

  const form = editor.querySelector('#blog-editor-form');
  const titleInput = editor.querySelector('#article-title');
  const contentTextarea = editor.querySelector('#article-content');
  const excerptTextarea = editor.querySelector('#article-excerpt');
  const versionInput = editor.querySelector('#blog-editor-version');
  const autosaveBadge = editor.querySelector('#autosave-status');
  const btnPreview = editor.querySelector('#btn-toggle-preview');
  const bodyContainer = editor.querySelector('#editor-body-container');
  const previewPane = editor.querySelector('#editor-live-preview');
  const coverFileInput = editor.querySelector('#cover-file-input');
  const coverPathInput = editor.querySelector('#cover-image-path');
  const coverPreviewBox = editor.querySelector('#cover-preview-box');
  const inlineImageInput = editor.querySelector('#inline-image-file-input');

  const autosaveUrl = editor.getAttribute('data-autosave-url') || '';
  const previewUrl = editor.getAttribute('data-preview-url') || '';
  const uploadUrl = editor.getAttribute('data-upload-url') || '';

  let isPreviewVisible = false;

  const autosaver = createBlogAutosaver({
    form,
    titleInput,
    contentTextarea,
    versionInput,
    autosaveBadge,
    autosaveUrl,
  });

  const markDirty = (cb) => autosaver.markDirty(cb);

  if (titleInput) {
    titleInput.addEventListener('input', () => markDirty());
  }
  if (contentTextarea) {
    contentTextarea.addEventListener('input', () => {
      markDirty(() => {
        if (isPreviewVisible) {
          updateLivePreview(contentTextarea, previewPane, previewUrl);
        }
      });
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
  }

  const formatButtons = editor.querySelectorAll('.blog-tb-btn[data-format]');
  formatButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      const format = btn.getAttribute('data-format');
      if (format === 'image') {
        if (inlineImageInput) {
          inlineImageInput.click();
        }
      } else {
        applyMarkdownFormat(contentTextarea, format, () => markDirty());
      }
    });
  });

  bindInlineImageUpload(inlineImageInput, contentTextarea, uploadUrl, markDirty);
  bindCoverImageUpload(coverFileInput, coverPathInput, coverPreviewBox, uploadUrl, markDirty);

  if (btnPreview) {
    btnPreview.addEventListener('click', () => {
      isPreviewVisible = !isPreviewVisible;
      if (bodyContainer) {
        bodyContainer.classList.toggle('is-split', isPreviewVisible);
      }
      if (previewPane) {
        previewPane.style.display = isPreviewVisible ? 'block' : 'none';
        if (isPreviewVisible) {
          updateLivePreview(contentTextarea, previewPane, previewUrl);
        }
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
    form.addEventListener('submit', () => {
      autosaver.resetDirty();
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
  document.addEventListener('htmx:afterSwap', (e) => {
    initBlogEditor(e.detail.target || document);
    initBlogComments(e.detail.target || document);
  });
}
