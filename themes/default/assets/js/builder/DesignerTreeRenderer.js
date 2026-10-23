export class DesignerTreeRenderer {
  constructor(sortableAdapter) {
    this.sortableAdapter = sortableAdapter;
  }

  getNodeDisplayInfo(node) {
    const isContainer = node.type === 'container';
    const name = node.name || '';
    const role = node.role || '';
    const id = node.id || '';
    const isHidden = node.props?.visible === false || node.props?.is_hidden === true || node.is_hidden === true;

    const friendlyMap = {
      topbar: window.ForumDesignerI18n?.node_topbar || '',
      'shell-topbar': window.ForumDesignerI18n?.node_topbar || '',
      body_wrapper: window.ForumDesignerI18n?.node_body_wrapper || '',
      'shell-body-wrapper': window.ForumDesignerI18n?.node_body_wrapper || '',
      'body-wrapper': window.ForumDesignerI18n?.node_body_wrapper || '',
      'header-nav': window.ForumDesignerI18n?.node_header_nav || '',
      'hdr-nav': window.ForumDesignerI18n?.node_header_nav || '',
      'sidebar-menu': window.ForumDesignerI18n?.node_sidebar_menu || '',
      sidebar_menu: window.ForumDesignerI18n?.node_sidebar_menu || '',
      'footer-columns': window.ForumDesignerI18n?.node_footer_columns || '',
      'shell-footer': window.ForumDesignerI18n?.node_shell_footer || '',
      'shell-header': window.ForumDesignerI18n?.node_shell_header || '',
      header: window.ForumDesignerI18n?.node_shell_header || '',
      footer: window.ForumDesignerI18n?.node_shell_footer || '',
      main_content: window.ForumDesignerI18n?.node_main_content || '',
      'main-content': window.ForumDesignerI18n?.node_main_content || '',
      'header-brand': window.ForumDesignerI18n?.node_header_brand || '',
      'hdr-brand': window.ForumDesignerI18n?.node_header_brand || '',
      'quick-search': window.ForumDesignerI18n?.node_quick_search || '',
      'hdr-search': window.ForumDesignerI18n?.node_quick_search || '',
      'header-user-menu': window.ForumDesignerI18n?.node_header_user_menu || '',
      'hdr-user-menu': window.ForumDesignerI18n?.node_header_user_menu || '',
      blog_slider: window.ForumDesignerI18n?.widget_blog_slider || '',
      'blog-slider': window.ForumDesignerI18n?.widget_blog_slider || '',
      'sec-blog-slider': window.ForumDesignerI18n?.widget_blog_slider || '',
      region_thread_main: window.ForumDesignerI18n?.node_main_content || '',
      region_category_main: window.ForumDesignerI18n?.node_main_content || '',
      region_Thread_Header: window.ForumDesignerI18n?.widget_thread_header || '',
      region_Posts_Stream: window.ForumDesignerI18n?.widget_post_stream || '',
      region_Quick_Reply: window.ForumDesignerI18n?.widget_quick_reply || '',
    };

    const iconMap = {
      hero: 'fa-star text-amber-400',
      blog_slider: 'fa-newspaper text-emerald-400',
      'blog-slider': 'fa-newspaper text-emerald-400',
      'forum-overview': 'fa-comments text-indigo-400',
      'category-list': 'fa-folder-tree text-blue-400',
      announcement: 'fa-scroll text-purple-400',
      'active-members': 'fa-users text-cyan-400',
      leaderboard: 'fa-trophy text-yellow-400',
      'forum-stats': 'fa-chart-pie text-rose-400',
      'header-brand': 'fa-font text-blue-400',
      'quick-search': 'fa-magnifying-glass text-indigo-400',
      'header-nav': 'fa-compass text-teal-400',
      'header-user-menu': 'fa-user-circle text-purple-400',
      'footer-columns': 'fa-table-columns text-slate-400',
      'custom-card': 'fa-id-card text-sky-400',
      'custom-accordion': 'fa-bars-staggered text-purple-400',
      'custom-text': 'fa-align-left text-emerald-400',
      'custom-image': 'fa-image text-amber-400',
      'custom-button': 'fa-hand-pointer text-indigo-400',
      'custom-link': 'fa-link text-blue-400',
      'custom-alert': 'fa-circle-exclamation text-rose-400',
      'custom-spacer': 'fa-arrows-up-down text-slate-400',
      'custom-divider': 'fa-minus text-slate-400',
      'custom-video': 'fa-video text-red-400',
      'custom-countdown': 'fa-stopwatch text-orange-400',
      countdown: 'fa-stopwatch text-orange-400',
      'custom-progress': 'fa-bars-progress text-emerald-400',
      progress: 'fa-bars-progress text-emerald-400',
      'custom-tabs': 'fa-folder-open text-blue-400',
      tabs: 'fa-folder-open text-blue-400',
      'custom-quote': 'fa-quote-left text-amber-400',
      quote: 'fa-quote-left text-amber-400',
      'custom-embed': 'fa-code text-cyan-400',
      embed: 'fa-code text-cyan-400',
      'custom-stats-grid': 'fa-chart-simple text-purple-400',
      'stats-grid': 'fa-chart-simple text-purple-400',
      'custom-cta': 'fa-bullhorn text-pink-400',
      cta: 'fa-bullhorn text-pink-400',
      'custom-testimonial': 'fa-comment-dots text-teal-400',
      testimonial: 'fa-comment-dots text-teal-400',
      'reply-editor': 'fa-pen-to-square text-indigo-400',
      'thread-list': 'fa-list-ul text-blue-400',
      'post-list': 'fa-message text-sky-400',
      'search-box': 'fa-magnifying-glass text-violet-400',
      'category-header': 'fa-heading text-emerald-400',
      section: 'fa-layer-group text-brand-400',
      column: 'fa-columns text-sky-400',
      row: 'fa-grip-lines text-slate-400',
      header: 'fa-window-maximize text-blue-400',
      footer: 'fa-window-minimize text-slate-400',
      main: 'fa-table-cells-large text-indigo-400',
    };

    const icon = iconMap[name] || iconMap[role] || (isContainer ? 'fa-folder text-brand-500' : 'fa-cube text-brand-500');
    const keyName = name ? name.replace(/-/g, '_') : '';
    const humanize = (raw) => String(raw || '').replace(/^region_/i, '').replace(/[-_]+/g, ' ').replace(/\b\w/g, (ch) => ch.toUpperCase());
    const label = friendlyMap[id]
      || friendlyMap[role]
      || friendlyMap[name]
      || window.ForumDesignerI18n?.[`widget_${keyName}`]
      || window.ForumDesignerI18n?.[id]
      || window.ForumDesignerI18n?.[role]
      || humanize(name || role || id);

    return { icon, label, isHidden };
  }

  buildTreeHtml(nodes, selectedNodeId = null, depth = 0) {
    let html = `<ul class="designer-tree-branch space-y-1"${depth > 0 ? ' style="padding-left: 14px;"' : ''}>`;
    for (const node of nodes) {
      const isContainer = node.type === 'container';
      const hasChildren = isContainer && Array.isArray(node.children) && node.children.length > 0;
      const { icon, label, isHidden } = this.getNodeDisplayInfo(node);
      const isSelected = node.id === selectedNodeId ? ' selected' : '';
      const hiddenClass = isHidden ? ' designer-tree-node--hidden opacity-60' : '';
      const childCount = hasChildren ? node.children.length : 0;

      html += `
        <li class="designer-tree-item" data-node-id="${node.id}" data-type="${node.type}">
          <div class="designer-tree-node${isSelected}${hiddenClass} flex items-center justify-between" data-node-id="${node.id}">
            <div class="flex items-center gap-1.5 min-w-0 flex-1">
              ${hasChildren ? `
                <button type="button" class="designer-tree-chevron p-0.5 text-muted hover:text-text-main" data-toggle-tree="${node.id}" title="${window.ForumDesignerI18n?.tree_expand || ''}">
                  <i class="fa-solid fa-chevron-down text-[10px]"></i>
                </button>
              ` : '<span class="w-3"></span>'}
              <span class="designer-drag-handle"><i class="fa-solid fa-grip-vertical text-xs"></i></span>
              <i class="fa-solid ${icon} text-xs flex-shrink-0"></i>
              <span class="font-medium text-xs truncate max-w-[160px]" title="${label}">${label}</span>
            </div>
            <div class="flex items-center gap-1 ml-auto flex-shrink-0">
              ${childCount > 0 ? `<span class="designer-tree-badge text-[10px] px-1.5 py-0.5 rounded-full bg-surface-2 text-muted">${childCount}</span>` : ''}
              <button type="button" class="designer-tree-vis-btn p-1 text-muted hover:text-primary ${isHidden ? 'opacity-100 text-amber-500' : 'opacity-40 hover:opacity-100'}" data-toggle-visibility="${node.id}" title="${isHidden ? (window.ForumDesignerI18n?.tree_show_item || '') : (window.ForumDesignerI18n?.tree_hide_item || '')}">
                <i class="fa-solid ${isHidden ? 'fa-eye-slash' : 'fa-eye'} text-[10px]"></i>
              </button>
            </div>
          </div>
          ${hasChildren ? `<div class="designer-tree-children" data-tree-children="${node.id}">${this.buildTreeHtml(node.children, selectedNodeId, depth + 1)}</div>` : ''}
        </li>
      `;
    }
    html += '</ul>';
    return html;
  }

  renderTree(container, nodes, selectedNodeId, callbacks = {}) {
    if (!container) return;
    if (!Array.isArray(nodes) || nodes.length === 0) {
      container.innerHTML = `<p class="text-xs text-muted p-2">${window.ForumDesignerI18n?.empty_nodes || ''}</p>`;
      return;
    }

    container.innerHTML = this.buildTreeHtml(nodes, selectedNodeId);

    const treeLists = container.querySelectorAll('.designer-tree-branch');
    treeLists.forEach((list) => {
      this.sortableAdapter?.makeSortable(list, 'designer-tree');
    });

    container.querySelectorAll('.designer-tree-node').forEach((nodeEl) => {
      nodeEl.addEventListener('click', (e) => {
        e.stopPropagation();
        const nodeId = nodeEl.dataset.nodeId;
        if (nodeId && callbacks.onSelect) {
          callbacks.onSelect(nodeId);
        }
      });
    });

    container.querySelectorAll('[data-toggle-tree]').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const nodeId = btn.dataset.toggleTree;
        const children = container.querySelector(`[data-tree-children="${nodeId}"]`);
        if (children) {
          const isCollapsed = children.classList.toggle('hidden');
          const icon = btn.querySelector('i');
          if (icon) {
            icon.classList.toggle('fa-chevron-right', isCollapsed);
            icon.classList.toggle('fa-chevron-down', !isCollapsed);
          }
        }
      });
    });

    container.querySelectorAll('[data-toggle-visibility]').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const nodeId = btn.dataset.toggleVisibility;
        if (nodeId && callbacks.onToggleVisibility) {
          callbacks.onToggleVisibility(nodeId);
        }
      });
    });

    if (selectedNodeId) {
      const selectedEl = container.querySelector(`.designer-tree-node[data-node-id="${selectedNodeId}"]`);
      if (selectedEl) {
        selectedEl.classList.add('selected');
      }
    }
  }

  filterTreeNodes(query, panel) {
    const items = panel?.querySelectorAll('.designer-tree-item') || [];
    if (!query) {
      items.forEach((item) => {
        item.style.display = '';
      });
      return;
    }

    items.forEach((item) => {
      const text = item.querySelector(':scope > .designer-tree-node')?.textContent.toLowerCase() || '';
      if (text.includes(query)) {
        item.style.display = '';
        let parentItem = item.parentElement?.closest('.designer-tree-item');
        while (parentItem) {
          parentItem.style.display = '';
          const childrenCont = parentItem.querySelector(':scope > .designer-tree-children');
          if (childrenCont) {
            childrenCont.classList.remove('hidden');
            const icon = parentItem.querySelector(':scope > .designer-tree-node .designer-tree-chevron i');
            if (icon) {
              icon.classList.remove('fa-chevron-right');
              icon.classList.add('fa-chevron-down');
            }
          }
          parentItem = parentItem.parentElement?.closest('.designer-tree-item');
        }
      } else {
        item.style.display = 'none';
      }
    });

    items.forEach((item) => {
      if (item.querySelector('.designer-tree-item:not([style*="display: none"])')) {
        item.style.display = '';
      }
    });
  }
}
