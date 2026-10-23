export class DesignerCategoryTreeRenderer {
  constructor(sortableAdapter) {
    this.sortableAdapter = sortableAdapter;
  }

  renderCategoryTree(container, categories, callbacks = {}) {
    if (!container) return;
    if (!Array.isArray(categories) || categories.length === 0) {
      container.innerHTML = `<p class="text-xs text-muted">${window.ForumDesignerI18n?.categories_load_error || ''}</p>`;
      return;
    }

    const resolveLocalized = (val) => {
      if (typeof val !== 'string') return '';
      const trimmed = val.trim();
      if (trimmed.startsWith('{') && trimmed.endsWith('}')) {
        try {
          const parsed = JSON.parse(trimmed);
          if (parsed && typeof parsed === 'object') {
            const lang = (typeof document !== 'undefined' && document.documentElement?.lang) || 'tr';
            return String(parsed[lang] || parsed.tr || parsed.en || Object.values(parsed)[0] || val);
          }
        } catch {}
      }
      return val;
    };

    const uniqueMap = new Map();
    for (const rawCat of categories) {
      if (rawCat && rawCat.id && !uniqueMap.has(Number(rawCat.id))) {
        uniqueMap.set(Number(rawCat.id), { ...rawCat, name: resolveLocalized(rawCat.name || '') });
      }
    }
    const uniqueById = Array.from(uniqueMap.values());
    const seenNames = new Set();
    const cleanList = [];
    for (const c of uniqueById) {
      const key = `${c.parent_id || 0}_${(c.name || '').trim().toLowerCase()}`;
      if (!seenNames.has(key)) {
        seenNames.add(key);
        cleanList.push(c);
      }
    }

    const dragLabel = window.ForumDesignerI18n?.drag_category || '';
    const renderedCategoryIds = new Set();

    const renderTreeBranch = (parentId = null) => {
      const branch = cleanList.filter((c) => {
        if (renderedCategoryIds.has(Number(c.id))) return false;
        if (parentId === null) {
          const hasValidParent = c.parent_id && Number(c.parent_id) > 0 && cleanList.some((p) => Number(p.id) === Number(c.parent_id));
          return !hasValidParent;
        }
        return Number(c.parent_id) === Number(parentId);
      }).sort((a, b) => (Number(a.order_position || 0) - Number(b.order_position || 0)));

      if (branch.length === 0 && parentId !== null) {
        return `<ul class="designer-cat-tree designer-cat-sublist" data-parent-id="${parentId}"></ul>`;
      }

      return `
        <ul class="designer-cat-tree ${parentId === null ? 'designer-category-root' : 'designer-cat-sublist'}" data-parent-id="${parentId || ''}">
          ${branch.map((cat) => {
            renderedCategoryIds.add(Number(cat.id));
            const hasSubs = cleanList.some((sub) => Number(sub.parent_id) === Number(cat.id));
            return `
              <li class="designer-cat-item" data-category-id="${cat.id}">
                <div class="designer-cat-node">
                  <div class="flex items-center gap-2 min-w-0 flex-1">
                    <span class="category-drag-handle category-drag-left" title="${dragLabel}"><i class="fa-solid fa-grip-vertical"></i></span>
                    <i class="fa-solid ${hasSubs ? 'fa-folder-tree' : 'fa-folder'} text-amber-500 text-xs flex-shrink-0"></i>
                    <span class="category-name-label font-medium truncate" data-category-id="${cat.id}" title="${cat.name}">${cat.name}</span>
                  </div>
                  <span class="category-drag-handle category-drag-right" title="${dragLabel}"><i class="fa-solid fa-grip-vertical"></i></span>
                </div>
                ${renderTreeBranch(cat.id)}
              </li>
            `;
          }).join('')}
        </ul>
      `;
    };

    container.innerHTML = renderTreeBranch(null);

    container.querySelectorAll('.category-name-label').forEach((labelEl) => {
      labelEl.addEventListener('click', (e) => {
        e.stopPropagation();
        if (callbacks.onEditCategory) {
          callbacks.onEditCategory(labelEl);
        }
      });
    });

    const lists = container.querySelectorAll('.designer-cat-tree');
    for (const ul of lists) {
      this.sortableAdapter?.makeSortable(ul, 'designer-categories', {
        group: {
          name: 'designer-categories',
          pull: true,
          put: true,
        },
        draggable: '.designer-cat-item',
        handle: '.category-drag-handle',
        ghostClass: 'designer-canvas-ghost',
        chosenClass: 'designer-canvas-chosen',
        filter: 'input',
        preventOnFilter: false,
        onEnd: (evt) => {
          if (callbacks.onMoveCategory) {
            callbacks.onMoveCategory(evt);
          }
        },
      });
    }
  }
}
