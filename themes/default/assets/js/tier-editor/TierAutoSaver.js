export class TierAutoSaver {
  constructor(editor) {
    this.editor = editor;
    this.saveTimeout = null;
    this.isSaving = false;
  }

  serializeTiers() {
    const rows = [];
    const rowEls = this.editor.querySelectorAll('.tier-row');
    rowEls.forEach((row, idx) => {
      const labelInput = row.querySelector('.tier-row__label');
      const colorInput = row.querySelector('[data-row-color]');
      const header = row.querySelector('.tier-row__header');
      const itemEls = row.querySelectorAll('.tier-item');

      const itemIds = [];
      itemEls.forEach((item) => {
        if (item.dataset.itemId) {
          itemIds.push(parseInt(item.dataset.itemId, 10));
        }
      });

      rows.push({
        id: row.dataset.rowId || 'row_' + idx,
        label: labelInput ? labelInput.value : 'Row ' + idx,
        color: colorInput ? colorInput.value : (header ? header.style.backgroundColor : '#ff7f7f'),
        items: itemIds,
      });
    });

    const poolIds = [];
    const poolItemEls = this.editor.querySelectorAll('[data-tier-pool] .tier-item');
    poolItemEls.forEach((item) => {
      if (item.dataset.itemId) {
        poolIds.push(parseInt(item.dataset.itemId, 10));
      }
    });

    return {
      rows: rows,
      pool: poolIds,
    };
  }

  schedule() {
    clearTimeout(this.saveTimeout);
    const saveStatusEl = document.querySelector('[data-save-status]');
    if (saveStatusEl) {
      saveStatusEl.className = 'tier-save-status tier-save-status--saving';
      saveStatusEl.textContent = this.editor.dataset.savingText || 'Saving...';
    }

    this.saveTimeout = setTimeout(() => this.save(), 600);
  }

  save() {
    if (!this.editor || this.isSaving) return;

    const tierListId = this.editor.dataset.tierListId;
    const titleInput = this.editor.querySelector('[data-tier-title]');
    const descInput = this.editor.querySelector('[data-tier-description]');
    const visibilitySelect = this.editor.querySelector('[data-tier-visibility]');
    const coverEntrySelect = this.editor.querySelector('[data-tier-cover-entry]');
    const saveStatusEl = this.editor.querySelector('[data-save-status]');

    const payload = {
      title: titleInput ? titleInput.value : 'Untitled Tier List',
      description: descInput ? descInput.value : '',
      visibility: visibilitySelect ? visibilitySelect.value : 'public',
      cover_entry_id: coverEntrySelect && coverEntrySelect.value ? parseInt(coverEntrySelect.value, 10) : null,
      tiers: this.serializeTiers(),
    };

    const baseUrl = this.editor.dataset.saveUrl || '';
    if (!baseUrl) return;

    this.isSaving = true;

    const url = tierListId ? `${baseUrl}/${tierListId}` : baseUrl;
    const method = tierListId ? 'PUT' : 'POST';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    fetch(url, {
      method: method,
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrfToken,
      },
      body: JSON.stringify(payload),
    })
      .then((res) => res.json())
      .then((data) => {
        this.isSaving = false;
        if (data.success) {
          if (!tierListId && data.tier_list && data.tier_list.id) {
            this.editor.dataset.tierListId = data.tier_list.id;
            if (this.editor.dataset.editUrlPattern) {
              const editUrl = this.editor.dataset.editUrlPattern.replace('999999', String(data.tier_list.id));
              window.history.replaceState({}, '', editUrl);
            }
          }
          if (saveStatusEl) {
            saveStatusEl.className = 'tier-save-status tier-save-status--saved';
            saveStatusEl.textContent = this.editor.dataset.savedText || '';
          }
        } else {
          if (saveStatusEl) {
            saveStatusEl.className = 'tier-save-status tier-save-status--error';
            saveStatusEl.textContent = data.error ? ((this.editor.dataset.saveErrorText || '') + ': ' + data.error) : (this.editor.dataset.saveErrorText || '');
          }
        }
      })
      .catch(() => {
        this.isSaving = false;
        if (saveStatusEl) {
          saveStatusEl.className = 'tier-save-status tier-save-status--error';
          saveStatusEl.textContent = this.editor.dataset.saveErrorText || '';
        }
      });
  }
}
