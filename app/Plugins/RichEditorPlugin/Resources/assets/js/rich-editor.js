import { RichEditorInstance } from './editor/RichEditorInstance.js';
import {
  lowlight,
  ForumParagraph,
  ForumHeading,
  ForumTextAlign,
  ForumCodeBlock,
  ForumUnderline,
  ForumSpoiler,
  ForumEmbed,
  ForumMention,
} from './editor/ForumExtensions.js';

export {
  RichEditorInstance,
  lowlight,
  ForumParagraph,
  ForumHeading,
  ForumTextAlign,
  ForumCodeBlock,
  ForumUnderline,
  ForumSpoiler,
  ForumEmbed,
  ForumMention,
};

export function initRichEditors(root = document) {
  const containers = root.querySelectorAll('[data-rich-editor="true"]');
  containers.forEach(el => {
    if (!el._richEditorInstance) {
      new RichEditorInstance(el);
    }
  });
}

if (typeof window !== 'undefined') {
  window.RichEditorInstance = RichEditorInstance;
  window.initRichEditors = initRichEditors;

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initRichEditors());
  } else {
    initRichEditors();
  }

  window.addEventListener('htmx:afterSwap', e => {
    const target = (e && e.detail && e.detail.target) || document;
    initRichEditors(target);
  });

  window.addEventListener('htmx:historyRestore', () => {
    initRichEditors(document);
  });

  window.addEventListener('htmx:beforeCleanupElement', e => {
    const el = e && e.detail && e.detail.elt;
    if (el && el.querySelectorAll) {
      el.querySelectorAll('[data-rich-editor="true"]').forEach(c => {
        if (c._richEditorInstance && typeof c._richEditorInstance.destroy === 'function') {
          c._richEditorInstance.destroy();
        }
      });
    }
  });
}
