export class TierRowManager {
  constructor(editor, onUpdateCallback) {
    this.editor = editor;
    this.onUpdate = onUpdateCallback;
  }

  setup() {
    const rowsContainer = this.editor.querySelector('[data-tier-rows]');
    const poolContainer = this.editor.querySelector('[data-tier-pool]');

    if (typeof Sortable !== 'undefined') {
      if (rowsContainer) {
        new Sortable(rowsContainer, {
          animation: 150,
          handle: '.tier-row__header',
          ghostClass: 'tier-sortable-ghost',
          onEnd: this.onUpdate,
        });
      }

      const itemContainers = this.editor.querySelectorAll('[data-tier-items]');
      itemContainers.forEach((container) => {
        new Sortable(container, {
          group: 'tier-items',
          animation: 150,
          ghostClass: 'tier-sortable-ghost',
          chosenClass: 'tier-sortable-chosen',
          onEnd: this.onUpdate,
        });
      });

      if (poolContainer) {
        new Sortable(poolContainer, {
          group: 'tier-items',
          animation: 150,
          ghostClass: 'tier-sortable-ghost',
          chosenClass: 'tier-sortable-chosen',
          onEnd: this.onUpdate,
        });
      }
    }

    this.bindRowActions();
    this.bindMetaInputs();
  }

  bindRowActions() {
    this.editor.addEventListener('click', (e) => {
      const addRowBtn = e.target.closest('[data-action="add-row"]');
      if (addRowBtn) {
        e.preventDefault();
        this.addNewRow();
        return;
      }

      const deleteRowBtn = e.target.closest('[data-action="delete-row"]');
      if (deleteRowBtn) {
        e.preventDefault();
        this.deleteRow(deleteRowBtn.closest('.tier-row'));
        return;
      }

      const moveUpBtn = e.target.closest('[data-action="move-up"]');
      if (moveUpBtn) {
        e.preventDefault();
        const row = moveUpBtn.closest('.tier-row');
        if (row.previousElementSibling) {
          row.parentNode.insertBefore(row, row.previousElementSibling);
          this.onUpdate();
        }
        return;
      }

      const moveDownBtn = e.target.closest('[data-action="move-down"]');
      if (moveDownBtn) {
        e.preventDefault();
        const row = moveDownBtn.closest('.tier-row');
        if (row.nextElementSibling) {
          row.parentNode.insertBefore(row.nextElementSibling, row);
          this.onUpdate();
        }
        return;
      }

      const removeItemBtn = e.target.closest('[data-action="remove-item"]');
      if (removeItemBtn) {
        e.preventDefault();
        const item = removeItemBtn.closest('.tier-item');
        const pool = this.editor.querySelector('[data-tier-pool]');
        if (pool && item.parentNode !== pool) {
          pool.appendChild(item);
        } else {
          item.remove();
        }
        this.onUpdate();
      }
    });

    this.editor.addEventListener('input', (e) => {
      if (e.target.matches('.tier-row__label') || e.target.matches('[data-row-color]')) {
        const row = e.target.closest('.tier-row');
        if (e.target.matches('[data-row-color]')) {
          const header = row.querySelector('.tier-row__header');
          if (header) {
            header.style.backgroundColor = e.target.value;
          }
        }
        this.onUpdate();
      }
    });
  }

  bindMetaInputs() {
    const inputs = this.editor.querySelectorAll('[data-meta-input]');
    inputs.forEach((input) => {
      input.addEventListener('input', this.onUpdate);
      input.addEventListener('change', this.onUpdate);
    });
  }

  addNewRow() {
    const rowsContainer = this.editor.querySelector('[data-tier-rows]');
    if (!rowsContainer) return;

    const rowCount = rowsContainer.children.length;
    const colors = ['#ff7f7f', '#ffbf7f', '#ffff7f', '#7fff7f', '#7fbfff', '#bf7fff'];
    const color = colors[rowCount % colors.length];

    const row = document.createElement('div');
    row.className = 'tier-row';
    row.dataset.rowId = 'row_' + Date.now();
    row.innerHTML = `
      <div class="tier-row__header" style="background-color: ${color}">
        <input type="text" class="tier-row__label" value="NEW" />
      </div>
      <div class="tier-row__items" data-tier-items></div>
      <div class="tier-row__actions">
        <input type="color" data-row-color value="${color}" class="tier-row__color-input" />
        <button type="button" class="tier-row-btn" data-action="move-up"><i class="fa-solid fa-arrow-up"></i></button>
        <button type="button" class="tier-row-btn" data-action="move-down"><i class="fa-solid fa-arrow-down"></i></button>
        <button type="button" class="tier-row-btn" data-action="delete-row"><i class="fa-solid fa-trash"></i></button>
      </div>
    `;

    rowsContainer.appendChild(row);

    const itemsEl = row.querySelector('[data-tier-items]');
    if (typeof Sortable !== 'undefined' && itemsEl) {
      new Sortable(itemsEl, {
        group: 'tier-items',
        animation: 150,
        ghostClass: 'tier-sortable-ghost',
        chosenClass: 'tier-sortable-chosen',
        onEnd: this.onUpdate,
      });
    }

    this.onUpdate();
  }

  deleteRow(row) {
    if (!row) return;

    const pool = this.editor.querySelector('[data-tier-pool]');
    const items = row.querySelectorAll('.tier-item');
    if (pool) {
      items.forEach((item) => pool.appendChild(item));
    }

    row.remove();
    this.onUpdate();
  }

  addItemToPool(item) {
    const pool = this.editor.querySelector('[data-tier-pool]');
    if (!pool) return;

    const escapeHtml = (str) => String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
    const el = document.createElement('div');
    el.className = 'tier-item';
    el.dataset.itemId = item.id;
    const itemTitle = escapeHtml(item.title || '');
    const itemCover = escapeHtml(item.cover_image || '/themes/default/assets/images/placeholder-cover.jpg');
    el.innerHTML = `
      <img src="${itemCover}" alt="${itemTitle}" class="tier-item__cover" loading="lazy" />
      <div class="tier-item__title">${itemTitle}</div>
      <button type="button" class="tier-item__remove" data-action="remove-item" aria-label="Remove">&times;</button>
    `;

    pool.appendChild(el);
    this.onUpdate();
  }
}
