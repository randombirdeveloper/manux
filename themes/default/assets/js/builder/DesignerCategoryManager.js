export class DesignerCategoryManager {
  constructor(apiClient, categoryTreeRenderer, panel) {
    this.apiClient = apiClient;
    this.categoryTreeRenderer = categoryTreeRenderer;
    this.panel = panel;
  }

  async renderCategories() {
    const rawCategories = await this.apiClient.fetchCategories();
    this.categoryTreeRenderer.renderCategoryTree(
      this.panel?.querySelector('#designer-category-tree'),
      rawCategories,
      {
        onEditCategory: (labelEl) => this.enableCategoryInlineEdit(labelEl),
        onMoveCategory: (evt) => this.handleCategoryMove(evt),
      }
    );
  }

  enableCategoryInlineEdit(labelEl) {
    const catId = labelEl.dataset.categoryId;
    const currentName = labelEl.textContent.trim();
    const input = document.createElement('input');
    input.type = 'text';
    input.className = 'category-rename-input';
    input.value = currentName;
    labelEl.replaceWith(input);
    input.focus();
    input.select();
    let finished = false;
    const finish = async (save) => {
      if (finished) return;
      finished = true;
      const newName = input.value.trim();
      if (save && newName && newName !== currentName && catId) {
        try {
          await this.apiClient.updateCategory(catId, { name: newName });
          labelEl.textContent = newName;
          labelEl.title = newName;
          if (window.Swal) {
            window.Swal.fire({
              toast: true,
              position: 'top-end',
              icon: 'success',
              title: window.ForumDesignerI18n?.category_rename_success || '',
              showConfirmButton: false,
              timer: 1500,
            });
          }
        } catch (_) {}
      }
      input.replaceWith(labelEl);
    };
    input.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') finish(true);
      if (e.key === 'Escape') finish(false);
    });
    input.addEventListener('blur', () => finish(true));
  }

  async handleCategoryMove(evt) {
    const itemEl = evt?.item;
    const toList = evt?.to;
    if (!itemEl || !toList) return;
    const catId = parseInt(itemEl.dataset.categoryId, 10);
    const parentIdRaw = toList.dataset.parentId;
    const newParentId = parentIdRaw ? parseInt(parentIdRaw, 10) : null;
    const newIndex = typeof evt.newIndex === 'number' ? evt.newIndex : 0;
    if (catId === newParentId) {
      if (window.Swal) {
        window.Swal.fire({
          icon: 'warning',
          title: window.ForumDesignerI18n?.category_self_parent_error || '',
        });
      }
      this.renderCategories();
      return;
    }
    try {
      await this.apiClient.updateCategory(catId, {
        parent_id: newParentId,
        order_position: newIndex,
      });
      if (window.Swal) {
        window.Swal.fire({
          toast: true,
          position: 'top-end',
          icon: 'success',
          title: window.ForumDesignerI18n?.category_move_success || '',
          showConfirmButton: false,
          timer: 1500,
        });
      }
      await this.renderCategories();
    } catch (_) {
      this.renderCategories();
    }
  }

  async handleCanvasCategoryMove(evt) {
    const grid = evt?.to;
    if (!grid) return;
    const cards = Array.from(grid.querySelectorAll('.category-card'));
    const updates = [];
    cards.forEach((card, index) => {
      let id = card.dataset.categoryId;
      if (!id && card.dataset.href) {
        const match = card.dataset.href.match(/\/(\d+)(?:[/?#]|$)/);
        if (match) id = match[1];
      }
      if (id) updates.push({ id: parseInt(id, 10), order_position: index });
    });
    if (updates.length === 0) return;
    try {
      await Promise.all(
        updates.map((u) => this.apiClient.updateCategory(u.id, { order_position: u.order_position }))
      );
      if (window.Swal) {
        window.Swal.fire({
          toast: true,
          position: 'top-end',
          icon: 'success',
          title: window.ForumDesignerI18n?.category_reordered || '',
          showConfirmButton: false,
          timer: 1500,
        });
      }
      await this.renderCategories();
    } catch (_) {
      await this.renderCategories();
    }
  }
}
