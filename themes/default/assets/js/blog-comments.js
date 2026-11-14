import { clearFieldError, clearFormError } from './blog-comments/BlogCommentErrors.js';
import { bindReplyControls, bindAnonymousToggle, bindCopyUrlButtons } from './blog-comments/BlogCommentReplyManager.js';
import { handleCommentSubmit } from './blog-comments/BlogCommentSubmitter.js';

export function unmountBlogComments() {}

export function initBlogComments(scope = document) {
  const root = (scope && typeof scope.querySelectorAll === 'function') ? scope : document;
  const commentForms = root.querySelectorAll('[data-blog-comment-form="true"]:not([data-bound="1"])');

  commentForms.forEach((cform) => {
    cform.setAttribute('data-bound', '1');

    const submitBtn = cform.querySelector('button[type="submit"]');

    bindReplyControls(root, cform);
    bindAnonymousToggle(cform);

    cform.querySelectorAll('input, textarea').forEach((inputEl) => {
      inputEl.addEventListener('input', () => {
        const fieldName = inputEl.getAttribute('name');
        if (fieldName) {
          clearFieldError(cform, fieldName);
        }
        clearFormError(cform);
      });
    });

    cform.addEventListener('submit', (e) => {
      handleCommentSubmit(e, cform, submitBtn);
    });
  });

  bindCopyUrlButtons(root);
}

if (typeof window !== 'undefined') {
  window.initBlogComments = initBlogComments;

  if (window.PageModuleRegistry && typeof window.PageModuleRegistry.register === 'function') {
    window.PageModuleRegistry.register('blog-comments', {
      mount: (ctx) => initBlogComments(ctx?.root || document),
      unmount: () => unmountBlogComments(),
    });
  }

  document.addEventListener('app:pageReady', (e) => {
    initBlogComments(e.detail?.rootElement || document);
  });

  document.addEventListener('app:beforePageChange', () => {
    unmountBlogComments();
  });

  document.addEventListener('htmx:after:swap', (e) => {
    initBlogComments((e.detail?.ctx?.target ?? e.target) || document);
  });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initBlogComments(document), { once: true });
  } else {
    initBlogComments(document);
  }
}
