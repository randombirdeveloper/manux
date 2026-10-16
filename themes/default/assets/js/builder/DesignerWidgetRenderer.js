export class DesignerWidgetRenderer {
  static escapeHtml(str) {
    return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
  }

  static escapeAttr(str) {
    return String(str || '').replace(/"/g, '&quot;');
  }

  static sanitizeHtml(html) {
    if (!html) return '';
    const allowedTags = ['p', 'b', 'i', 'strong', 'em', 'u', 's', 'strike', 'del', 'a', 'span', 'div', 'ul', 'ol', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'code', 'pre', 'br', 'hr'];
    const allowedAttrs = ['class', 'style', 'href', 'title', 'target', 'rel'];

    if (typeof window !== 'undefined' && typeof window.DOMParser !== 'undefined') {
      const parser = new DOMParser();
      const doc = parser.parseFromString(String(html), 'text/html');
      const cleanNode = (node) => {
        const children = Array.from(node.childNodes);
        for (const child of children) {
          if (child.nodeType === 1) {
            const tagName = child.tagName.toLowerCase();
            if (!allowedTags.includes(tagName)) {
              child.replaceWith(...Array.from(child.childNodes));
              continue;
            }
            const attrs = Array.from(child.attributes);
            for (const attr of attrs) {
              const attrName = attr.name.toLowerCase();
              if (!allowedAttrs.includes(attrName) || attrName.startsWith('on')) {
                child.removeAttribute(attr.name);
              } else if (attrName === 'href' || attrName === 'src') {
                const val = attr.value.trim().toLowerCase();
                if (val.startsWith('javascript:') || val.startsWith('data:') || val.startsWith('vbscript:')) {
                  child.removeAttribute(attr.name);
                }
              }
            }
            cleanNode(child);
          }
        }
      };
      cleanNode(doc.body);
      return doc.body.innerHTML;
    }

    return this.escapeHtml(html);
  }

  static renderWidgetPreviewHtml(node, displayInfo = {}) {
    const name = node?.name || '';
    const p = node?.props || {};
    const esc = this.escapeHtml;

    if (name === 'custom-card') {
      const title = esc(p.title || '');
      const content = esc(p.content || '');
      const badge = p.badge ? `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-primary/10 text-primary border border-primary/20 mb-2">${esc(p.badge)}</span>` : '';
      const img = p.image_url ? `<div class="w-full h-36 overflow-hidden rounded-t-xl mb-3"><img src="${esc(p.image_url)}" alt="${esc(p.title || '')}" class="w-full h-full object-cover" /></div>` : '';
      const variantClass = p.variant === 'glass' ? 'bg-surface/60 backdrop-blur-md' : (p.variant === 'hoverable' ? 'bg-surface hover:bg-surface-alt' : 'bg-surface');
      return `<div class="rounded-xl border border-border p-4 mb-3 ${variantClass} shadow-sm">${img}${badge}<h4 class="font-bold text-base mb-1.5">${title}</h4><p class="text-xs text-text-muted mb-0 leading-relaxed">${content}</p></div>`;
    }

    if (name === 'custom-accordion') {
      const title = esc(p.title || '');
      const content = esc(p.content || '');
      const openAttr = p.expanded && p.expanded !== 'false' ? ' open' : '';
      return `<details class="border border-border rounded-xl bg-surface p-3.5 mb-2.5 shadow-sm group"${openAttr}><summary class="flex items-center justify-between cursor-pointer list-none font-semibold text-xs select-none"><span>${title}</span><i class="fa-solid fa-chevron-down text-[10px] text-text-muted transition-transform group-open:rotate-180"></i></summary><div class="mt-2 text-xs text-text-muted leading-relaxed pt-2 border-t border-border/50">${content}</div></details>`;
    }

    if (name === 'custom-text') {
      const rawContent = String(p.content || '<p>Text block</p>');
      const content = this.sanitizeHtml(rawContent);
      const align = p.align === 'center' ? 'text-center' : (p.align === 'right' ? 'text-right' : 'text-left');
      return `<div class="custom-text-block text-xs text-text-main leading-relaxed mb-3 ${align}">${content}</div>`;
    }

    if (name === 'custom-image') {
      const src = p.src || '';
      const alt = esc(p.alt || '');
      const caption = p.caption ? `<figcaption class="text-[11px] text-text-muted text-center mt-1.5">${esc(p.caption)}</figcaption>` : '';
      if (!src) {
        return `<div class="border-2 border-dashed border-border rounded-xl p-6 text-center text-text-muted mb-3 bg-surface/50"><i class="fa-regular fa-image text-2xl mb-1 block text-primary/60"></i><span class="text-xs">${alt}</span></div>`;
      }
      return `<figure class="mb-3"><img src="${esc(src)}" alt="${alt}" class="rounded-xl w-full h-auto object-cover shadow-sm" />${caption}</figure>`;
    }

    if (name === 'custom-button') {
      const label = esc(p.label || '');
      const icon = p.icon ? `<i class="fa-solid ${esc(p.icon)} mr-1.5 text-xs"></i>` : '';
      const variantClass = p.variant === 'secondary' ? 'btn btn--secondary' : (p.variant === 'outline' ? 'btn btn--outline' : (p.variant === 'ghost' ? 'btn btn--ghost' : 'btn btn--primary'));
      return `<div class="my-2"><button type="button" class="${variantClass} btn--sm">${icon}<span>${label}</span></button></div>`;
    }

    if (name === 'custom-link') {
      const label = esc(p.label || '');
      const icon = esc(p.icon || '');
      const desc = p.description ? `<span class="text-[11px] text-text-muted block mt-0.5">${esc(p.description)}</span>` : '';
      return `<div class="flex items-center justify-between p-3 mb-2 rounded-xl bg-surface border border-border text-xs"><div class="flex items-center gap-2.5 min-w-0"><div class="w-7 h-7 rounded-lg bg-primary/10 text-primary flex items-center justify-center flex-shrink-0"><i class="fa-solid ${icon} text-xs"></i></div><div class="min-w-0"><span class="font-semibold block truncate">${label}</span>${desc}</div></div><i class="fa-solid fa-chevron-right text-[10px] text-text-muted ml-2"></i></div>`;
    }

    if (name === 'custom-alert') {
      const title = esc(p.title || '');
      const msg = esc(p.message || '');
      const variant = p.variant || 'info';
      const colorMap = {
        success: 'bg-emerald-500/10 border-emerald-500/30 text-emerald-300',
        warning: 'bg-amber-500/10 border-amber-500/30 text-amber-300',
        danger: 'bg-rose-500/10 border-rose-500/30 text-rose-300',
        info: 'bg-blue-500/10 border-blue-500/30 text-blue-300',
      };
      const cls = colorMap[variant] || colorMap.info;
      return `<div class="p-3 mb-2.5 rounded-xl border ${cls} text-xs leading-relaxed"><strong class="block mb-0.5 font-bold">${title}</strong><span>${msg}</span></div>`;
    }

    if (name === 'custom-spacer') {
      const hMap = { sm: '16px', lg: '48px', xl: '64px', md: '32px' };
      const h = hMap[p.height] || '32px';
      return `<div style="height: ${h};" class="w-full flex items-center justify-center border border-dashed border-border/40 text-[10px] text-text-muted" aria-hidden="true">↕ ${h}</div>`;
    }

    if (name === 'custom-divider') {
      const style = p.style || 'solid';
      return `<hr class="my-4 border-t border-border" style="border-top-style: ${style};" />`;
    }

    if (name === 'custom-video') {
      const src = esc(p.src || '');
      const caption = p.caption ? `<p class="text-[11px] text-text-muted text-center mt-1">${esc(p.caption)}</p>` : '';
      if (!src) {
        return `<div class="border-2 border-dashed border-border rounded-xl p-6 text-center text-text-muted mb-3 bg-surface/50"><i class="fa-solid fa-play text-2xl mb-1 block text-primary/60"></i><span class="text-xs">Video</span></div>`;
      }
      return `<div class="mb-3"><div class="aspect-video w-full rounded-xl overflow-hidden shadow-sm bg-black flex items-center justify-center text-white text-xs"><i class="fa-solid fa-video mr-1.5"></i><span>${src}</span></div>${caption}</div>`;
    }

    if (name === 'custom-countdown' || name === 'countdown') {
      const title = esc(p.title || '');
      const desc = p.description ? `<p class="text-[11px] text-text-muted mt-1 mb-0">${esc(p.description)}</p>` : '';
      return `<div class="p-4 mb-3 rounded-xl border border-border bg-surface text-center shadow-sm"><div class="text-xs font-bold mb-2 uppercase tracking-wide text-primary">${title}</div><div class="flex items-center justify-center gap-2"><div class="p-2 rounded-lg bg-base-200 min-w-10"><span class="text-base font-extrabold text-text-main">00</span><span class="block text-[9px] text-text-muted">d</span></div><div class="p-2 rounded-lg bg-base-200 min-w-10"><span class="text-base font-extrabold text-text-main">00</span><span class="block text-[9px] text-text-muted">h</span></div><div class="p-2 rounded-lg bg-base-200 min-w-10"><span class="text-base font-extrabold text-text-main">00</span><span class="block text-[9px] text-text-muted">m</span></div><div class="p-2 rounded-lg bg-base-200 min-w-10"><span class="text-base font-extrabold text-text-main">00</span><span class="block text-[9px] text-text-muted">s</span></div></div>${desc}</div>`;
    }

    if (name === 'custom-progress' || name === 'progress') {
      const label = esc(p.label || '');
      const percent = Math.min(100, Math.max(0, parseInt(p.percent, 10) || 50));
      return `<div class="p-3 mb-3 rounded-xl border border-border bg-surface shadow-sm"><div class="flex justify-between items-center text-xs mb-1.5 font-semibold"><span>${label}</span><span class="text-primary font-bold">${percent}%</span></div><div class="w-full bg-base-200 rounded-full h-2.5 overflow-hidden"><div class="bg-primary h-2.5 rounded-full transition-all" style="width: ${percent}%"></div></div></div>`;
    }

    if (name === 'custom-tabs' || name === 'tabs') {
      const tab1 = esc(p.tab1_title || '');
      const tab2 = esc(p.tab2_title || '');
      const c1 = esc(p.tab1_content || '');
      return `<div class="mb-3 border border-border rounded-xl bg-surface p-3 shadow-sm"><div class="flex border-b border-border/60 pb-2 mb-2 gap-2"><span class="px-2.5 py-1 rounded-lg bg-primary/10 text-primary text-xs font-semibold">${tab1}</span><span class="px-2.5 py-1 rounded-lg text-text-muted text-xs">${tab2}</span></div><div class="text-xs text-text-muted leading-relaxed">${c1}</div></div>`;
    }

    if (name === 'custom-quote' || name === 'quote') {
      const quote = esc(p.quote || '');
      const author = esc(p.author || '');
      const role = p.role ? `<span class="text-[11px] text-text-muted block">${esc(p.role)}</span>` : '';
      return `<blockquote class="p-4 mb-3 rounded-xl border-l-4 border-primary bg-surface/70 border border-border shadow-sm"><p class="text-xs italic text-text-main mb-2">"${quote}"</p><footer class="text-xs font-bold text-primary">— ${author}${role}</footer></blockquote>`;
    }

    if (name === 'custom-embed' || name === 'embed') {
      const title = esc(p.title || '');
      const url = esc(p.url || '');
      return `<div class="p-4 mb-3 rounded-xl border-2 border-dashed border-border bg-surface/50 text-center"><i class="fa-solid fa-code text-xl text-primary/70 mb-1.5 block"></i><span class="text-xs font-bold block">${title}</span><span class="text-[10px] text-text-muted truncate block">${url}</span></div>`;
    }

    if (name === 'custom-stats-grid' || name === 'stats-grid') {
      const s1 = esc(p.stat1_label || '');
      const v1 = esc(p.stat1_value || '');
      const s2 = esc(p.stat2_label || '');
      const v2 = esc(p.stat2_value || '');
      const s3 = esc(p.stat3_label || '');
      const v3 = esc(p.stat3_value || '');
      return `<div class="grid grid-cols-3 gap-2 mb-3 p-3 rounded-xl border border-border bg-surface shadow-sm text-center"><div class="p-2 rounded-lg bg-base-200/50"><span class="text-base font-extrabold text-primary block">${v1}</span><span class="text-[10px] text-text-muted">${s1}</span></div><div class="p-2 rounded-lg bg-base-200/50"><span class="text-base font-extrabold text-primary block">${v2}</span><span class="text-[10px] text-text-muted">${s2}</span></div><div class="p-2 rounded-lg bg-base-200/50"><span class="text-base font-extrabold text-primary block">${v3}</span><span class="text-[10px] text-text-muted">${s3}</span></div></div>`;
    }

    if (name === 'custom-cta' || name === 'cta') {
      const title = esc(p.title || '');
      const sub = esc(p.subtitle || '');
      const btn = esc(p.button_text || '');
      return `<div class="p-5 mb-3 rounded-xl border border-primary/30 bg-primary/5 text-center shadow-sm space-y-2"><h4 class="font-bold text-base text-text-main mb-1">${title}</h4><p class="text-xs text-text-muted max-w-md mx-auto mb-3">${sub}</p><button type="button" class="btn btn--primary btn--sm"><span>${btn}</span></button></div>`;
    }

    if (name === 'custom-testimonial' || name === 'testimonial') {
      const comment = esc(p.comment || '');
      const author = esc(p.author || '');
      const role = p.role ? `<span class="text-[10px] text-text-muted block">${esc(p.role)}</span>` : '';
      return `<div class="p-4 mb-3 rounded-xl border border-border bg-surface shadow-sm space-y-2.5"><p class="text-xs italic text-text-muted leading-relaxed">"${comment}"</p><div class="flex items-center gap-2 pt-2 border-t border-border/50"><div class="w-6 h-6 rounded-full bg-primary/20 text-primary text-[10px] font-bold flex items-center justify-center">${author.charAt(0)}</div><div><span class="font-bold text-xs block text-text-main">${author}</span>${role}</div></div></div>`;
    }

    if (name === 'blog_slider' || name === 'blog-slider') {
      const enabled = p.enabled !== false && p.enabled !== 'false' && p.enabled !== 0 && p.enabled !== '0';
      const isVisible = p.visible !== false && p.visible !== 'false';
      const isActive = enabled && isVisible;
      const period = esc(p.period || '30d');
      const limit = esc(p.limit || 5);
      const autoplayBadge = (p.autoplay && p.autoplay !== 'false') ? '<span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] bg-primary/10 text-primary border border-primary/20"><i class="fa-solid fa-play mr-1 text-[8px]"></i>Auto</span>' : '';
      const statusBadge = isActive
        ? '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20"><i class="fa-solid fa-circle text-[6px] mr-1"></i>Active</span>'
        : '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-500/10 text-slate-400 border border-slate-500/20"><i class="fa-solid fa-circle text-[6px] mr-1"></i>Disabled</span>';

      return `
        <div class="p-3.5 mb-3 rounded-xl border border-border bg-surface shadow-sm">
          <div class="flex items-center justify-between mb-2">
            <div class="flex items-center gap-2">
              <i class="fa-solid fa-newspaper text-emerald-400 text-sm"></i>
              <span class="font-bold text-xs">Blog Hero Slider</span>
            </div>
            ${statusBadge}
          </div>
          <div class="flex items-center gap-2 text-[11px] text-text-muted">
            <span class="bg-base-200 px-2 py-0.5 rounded text-[10px]"><i class="fa-regular fa-clock mr-1"></i>${period}</span>
            <span class="bg-base-200 px-2 py-0.5 rounded text-[10px]"><i class="fa-solid fa-list mr-1"></i>max ${limit}</span>
            ${autoplayBadge}
          </div>
        </div>
      `;
    }

    const icon = displayInfo.icon || 'fa-cube text-brand-500';
    const label = esc(p.title || displayInfo.label || node?.name || node?.id || '');
    const sub = esc(p.subtitle || p.description || p.message || node?.id || '');
    const btnBadge = (p.button_text || p.cta_primary_text) ? `<span class="px-2 py-0.5 rounded bg-primary/10 text-primary text-[10px] font-semibold ml-auto">${esc(p.button_text || p.cta_primary_text)}</span>` : '';
    return `<div class="p-4 rounded-xl border border-border bg-surface mb-3 flex items-center gap-3" data-widget-preview-placeholder="true"><i class="fa-solid ${icon} text-lg text-primary"></i><div class="min-w-0 flex-1"><h4 class="font-bold text-xs truncate">${label}</h4><p class="text-[10px] text-text-muted mb-0 truncate">${sub}</p></div>${btnBadge}</div>`;
  }
}
