export class PostbitMarkdownParser {
  static sanitizeHtml(html) {
    if (!html) return '';
    const parsed = new DOMParser().parseFromString(html, 'text/html');
    parsed.querySelectorAll('script, iframe, object, embed, style, link, meta, base').forEach((el) => el.remove());
    parsed.querySelectorAll('*').forEach((el) => {
      Array.from(el.attributes).forEach((attr) => {
        if (attr.name.startsWith('on') || attr.value.trim().toLowerCase().startsWith('javascript:')) {
          el.removeAttribute(attr.name);
        }
      });
    });
    return parsed.body.innerHTML;
  }

  static renderSimpleMarkdownFallback(text) {
    let out = text
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;');

    out = out.replace(/```([\s\S]*?)```/g, '<pre><code>$1</code></pre>');
    out = out.replace(/`([^`]+)`/g, '<code>$1</code>');
    const dStarRegex = new RegExp('\\*\\*([^*]+)\\*\\*', 'g');
    out = out.replace(dStarRegex, '<strong>$1</strong>');
    const sStarRegex = new RegExp('\\*([^*]+)\\*', 'g');
    out = out.replace(sStarRegex, '<em>$1</em>');
    out = out.replace(/^> (.*)$/gm, '<blockquote>$1</blockquote>');
    out = out.replace(/\[([^\]]+)\]\(([^)]+)\)/g, '<a href="$2" target="_blank" rel="noopener">$1</a>');
    out = out.replace(/\n{2,}/g, '</p><p>');
    out = out.replace(/\n/g, '<br>');
    return `<p>${out}</p>`;
  }
}
