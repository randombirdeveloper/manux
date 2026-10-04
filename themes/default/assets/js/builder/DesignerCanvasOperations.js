import { ReorderItemsCommand } from './command-manager.js';

export class DesignerCanvasOperations {
  static handleSidebarSectionMove(sidebarNav, draft) {
    if (!sidebarNav || !draft) return;
    const sections = Array.from(sidebarNav.querySelectorAll('.sidebar-nav__section'));
    const order = sections.map((sec) => sec.querySelector('.sidebar-nav__section-title')?.textContent?.trim() || '');
    if (!draft.settings) draft.settings = {};
    draft.settings.sidebar_sections_order = order;
  }

  static handleCanvasFooterLinkMove(list, draft) {
    if (!list || !draft) return;
    const links = Array.from(list.querySelectorAll('li')).map((li) => {
      const a = li.querySelector('a');
      return a ? (a.getAttribute('href') || a.textContent.trim()) : li.textContent.trim();
    });
    if (!draft.settings) draft.settings = {};
    if (!draft.settings.footer_links) draft.settings.footer_links = {};
    const colId = list.closest('.site-footer__col')?.dataset?.shellCol || 'default';
    draft.settings.footer_links[colId] = links;
  }

  static handleSidebarNavMove(list, draft) {
    if (!list || !draft) return;
    const items = Array.from(list.querySelectorAll('.sidebar-nav__item'));
    const order = items.map((item) => {
      const link = item.querySelector('[data-nav-key]');
      return link ? (link.dataset.navKey || link.getAttribute('href')) : item.textContent.trim();
    });
    if (!draft.settings) draft.settings = {};
    if (!draft.settings.sidebar_nav) draft.settings.sidebar_nav = {};
    const sectionEl = list.closest('.sidebar-nav__section');
    const sectionTitle = sectionEl?.querySelector('.sidebar-nav__section-title')?.textContent?.trim() || 'default';
    draft.settings.sidebar_nav[sectionTitle] = order;
  }

  static handleCanvasInnerSectionMove(mainEl, draft) {
    if (!mainEl || !draft?.documents?.shell?.nodes) return;
    const sectionEls = Array.from(mainEl.querySelectorAll('[data-builder-section]'));
    const sectionIds = sectionEls.map((el) => el.dataset.builderSection || el.dataset.shellSection || el.id);
    const findMainNode = (list) => {
      for (const item of list) {
        if (item.id === 'shell-main-container' || item.role === 'main') return item;
        if (Array.isArray(item.children)) {
          const found = findMainNode(item.children);
          if (found) return found;
        }
      }
      return null;
    };
    const mainNode = findMainNode(draft.documents.shell.nodes);
    if (mainNode && Array.isArray(mainNode.children)) {
      const sorted = [];
      for (const id of sectionIds) {
        const idx = mainNode.children.findIndex((n) => n.id === id);
        if (idx !== -1) sorted.push(mainNode.children.splice(idx, 1)[0]);
      }
      mainNode.children = [...sorted, ...mainNode.children];
    }
  }

  static handleStatsItemMove(grid, draft) {
    if (!grid || !draft) return;
    const cards = Array.from(grid.querySelectorAll('.stat-metric-card'));
    const order = cards.map((c) => c.dataset.statCard || c.querySelector('.stat-metric-label')?.textContent?.trim() || '');
    if (!draft.settings) draft.settings = {};
    draft.settings.stats_cards_order = order;
  }

  static handleCanvasWidgetMove(evt, draft) {
    const itemEl = evt?.item;
    if (!itemEl || !draft?.documents?.shell?.nodes) return false;
    const widgetId = itemEl.dataset.shellWidget || itemEl.dataset.widgetId || itemEl.id;
    if (!widgetId) return false;
    const toCol = evt.to;
    const isTargetValid = toCol && (toCol.dataset.shellContainer || toCol.dataset.builderCol || toCol.classList.contains('builder-column'))
      && !toCol.matches('.site-footer__grid, .site-header__inner, #sidebar-nav, .site-footer__col, .site-footer, .site-header');
    if (!isTargetValid) {
      if (evt.from && evt.from !== evt.to && evt.item) {
        evt.from.insertBefore(evt.item, evt.from.children[evt.oldIndex] || null);
      }
      return false;
    }
    const targetColId = toCol.dataset.shellContainer || toCol.dataset.builderCol || toCol.id;
    const newIndex = typeof evt.newIndex === 'number' ? evt.newIndex : 0;
    const nodes = draft.documents.shell.nodes;
    const findAndRemove = (list, id) => {
      for (let i = 0; i < list.length; i++) {
        if (list[i].id === id) return list.splice(i, 1)[0];
        if (Array.isArray(list[i].children)) {
          const found = findAndRemove(list[i].children, id);
          if (found) return found;
        }
      }
      return null;
    };
    const movedNode = findAndRemove(nodes, widgetId);
    if (!movedNode) return false;
    const insertIntoCol = (list, colId) => {
      for (const item of list) {
        if (item.id === colId) {
          item.children = item.children || [];
          item.children.splice(newIndex, 0, movedNode);
          return true;
        }
        if (Array.isArray(item.children) && insertIntoCol(item.children, colId)) return true;
      }
      return false;
    };
    if (!targetColId || !insertIntoCol(nodes, targetColId)) {
      if (evt.from && evt.from !== evt.to && evt.item) {
        evt.from.insertBefore(evt.item, evt.from.children[evt.oldIndex] || null);
      }
      return false;
    }
    return true;
  }

  static handleCanvasHeaderItemMove(inner, draft) {
    if (!inner || !draft?.documents?.shell?.nodes) return;
    const items = Array.from(inner.children).filter((el) => !el.classList.contains('builder-drag-handle'));
    const orderKeys = items.map((el) => {
      if (el.classList.contains('site-header__brand')) return 'hdr-brand';
      if (el.classList.contains('site-header__search')) return 'hdr-search';
      if (el.classList.contains('site-header__nav') || el.classList.contains('navbar')) return 'hdr-nav';
      if (el.classList.contains('site-header__utilities')) return 'hdr-user-menu';
      return el.dataset.nodeId || el.id;
    }).filter(Boolean);
    const findHeaderNode = (list) => {
      for (const item of list) {
        if (item.id === 'shell-header-container' || item.id === 'shell-header' || item.role === 'header' || item.name === 'header') return item;
        if (Array.isArray(item.children)) {
          const found = findHeaderNode(item.children);
          if (found) return found;
        }
      }
      return null;
    };
    const headerNode = findHeaderNode(draft.documents.shell.nodes);
    if (headerNode && Array.isArray(headerNode.children)) {
      const sorted = [];
      for (const key of orderKeys) {
        const idx = headerNode.children.findIndex((n) => n.id === key || n.name === key || n.role === key || (key.startsWith('hdr-') && n.id.includes(key.replace('hdr-', ''))));
        if (idx !== -1) sorted.push(headerNode.children.splice(idx, 1)[0]);
      }
      headerNode.children = [...sorted, ...headerNode.children];
    }
  }

  static handleCanvasHeaderNavMove(nav, draft, commandManager) {
    if (!nav || !draft) return;
    const items = Array.from(nav.querySelectorAll(':scope > [data-nav-item-id], :scope > .dropdown, :scope > .site-header__nav-link')).map((el) => {
      return el.dataset.navItemId || el.dataset.navRoute || el.dataset.navPath || el.textContent.trim();
    }).filter(Boolean);
    draft.settings = draft.settings || {};
    const oldOrder = draft.settings.nav_order ? [...draft.settings.nav_order] : [];
    const cmd = new ReorderItemsCommand(draft.settings, 'nav_order', items, oldOrder);
    commandManager.execute(cmd);
    if (draft.documents?.shell) {
      draft.documents.shell.settings = draft.documents.shell.settings || {};
      draft.documents.shell.settings.nav_order = items;
    }
  }

  static handleCanvasListItemMove(listEl, draft, commandManager, findNode) {
    if (!listEl || !draft) return;
    const items = Array.from(listEl.querySelectorAll(':scope > [data-item-id]')).map((el) => {
      const raw = el.dataset.itemId;
      const num = parseInt(raw, 10);
      return isNaN(num) ? raw : num;
    }).filter(Boolean);
    const widgetWrapper = listEl.closest('.builder-widget-wrapper, [data-shell-widget], [data-widget-id]');
    const widgetId = widgetWrapper?.dataset?.shellWidget || widgetWrapper?.dataset?.widgetId;
    if (!widgetId) return;
    const { node, scope } = findNode(widgetId);
    if (!node) return;
    const targetDoc = draft?.documents?.[scope || 'shell'];
    if (targetDoc && Array.isArray(targetDoc.nodes)) {
      const oldOrder = Array.isArray(node.props?.manual_order) ? [...node.props.manual_order] : [];
      const cmd = new ReorderItemsCommand(targetDoc.nodes, widgetId, items, oldOrder, 'manual_order');
      commandManager.execute(cmd);
    } else {
      node.props = node.props || {};
      node.props.manual_order = items;
    }
  }

  static handleCanvasFooterColMove(grid, draft) {
    if (!grid || !draft) return;
    const cols = Array.from(grid.querySelectorAll('.site-footer__col'));
    const order = cols.map((c) => c.dataset.shellCol || c.id || '');
    if (!draft.settings) draft.settings = {};
    draft.settings.footer_cols_order = order;
    const footerNode = draft.documents?.shell?.nodes?.find((n) => n.id === 'shell-footer' || n.name === 'footer' || n.role === 'footer');
    if (footerNode) {
      footerNode.props = footerNode.props || {};
      footerNode.props.columns_order = order;
    }
  }
}
