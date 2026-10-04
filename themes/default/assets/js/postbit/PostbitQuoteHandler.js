export class PostbitQuoteHandler {
  static init() {
    document.addEventListener('click', (e) => {
      const quoteBtn = e.target.closest('[data-action="quote"]');
      if (!quoteBtn) return;
      e.preventDefault();

      const author = quoteBtn.dataset.author || '';
      const text = quoteBtn.dataset.content || '';
      const replyArea = document.querySelector('#thread-reply-textarea') || document.querySelector('textarea[name="content"]');
      if (replyArea) {
        const quoteText = `> **${author}:**\n> ${text.split('\n').join('\n> ')}\n\n`;
        const current = replyArea.value;
        replyArea.value = current ? `${current.trimEnd()}\n\n${quoteText}` : quoteText;
        const editorCard = document.querySelector('#reply-editor') || replyArea;
        const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        editorCard.scrollIntoView({ behavior: prefersReducedMotion ? 'auto' : 'smooth' });
        replyArea.focus({ preventScroll: true });
        replyArea.dispatchEvent(new Event('input', { bubbles: true }));
      } else if (quoteBtn.dataset.loginUrl) {
        window.location.href = quoteBtn.dataset.loginUrl;
      }
    });
  }
}
