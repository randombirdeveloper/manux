export class MailInspectorRenderer {
    constructor(dom, state, onUpdate) {
        this.dom = dom;
        this.state = state;
        this.onUpdate = onUpdate;
    }

    render() {
        const doc = this.state.getCurrentDoc();
        if (this.state.selectedBlockIndex === null || !doc[this.state.selectedBlockIndex]) {
            this.dom.inspectorEmpty.style.display = 'block';
            this.dom.inspectorForm.style.display = 'none';
            this.dom.inspectorForm.innerHTML = '';
            return;
        }

        const block = doc[this.state.selectedBlockIndex];
        const catalog = this.state.config.blocksCatalog[block.type];
        if (!catalog) return;

        this.dom.inspectorEmpty.style.display = 'none';
        this.dom.inspectorForm.style.display = 'block';
        this.dom.inspectorForm.innerHTML = '';

        const titleHeader = document.createElement('div');
        titleHeader.style.cssText = 'display: flex; align-items: center; gap: 8px; margin-bottom: 16px; padding-bottom: 8px; border-bottom: 1px solid var(--color-border);';
        titleHeader.innerHTML = `<i class="fa-solid ${catalog.icon}" style="color: var(--color-primary);"></i> <strong style="font-size: 14px;">${catalog.label}</strong>`;
        this.dom.inspectorForm.appendChild(titleHeader);

        const schema = catalog.schema || {};
        Object.keys(schema).forEach(fieldKey => {
            const fieldDef = schema[fieldKey];
            const formGroup = document.createElement('div');
            formGroup.style.marginBottom = '14px';

            const label = document.createElement('label');
            label.className = 'admin-form-label';
            label.style.cssText = 'font-size: 12px; font-weight: 600; margin-bottom: 4px; display: block;';
            label.textContent = fieldDef.label || fieldKey;
            formGroup.appendChild(label);

            const currentValue = block.props[fieldKey] !== undefined ? block.props[fieldKey] : fieldDef.default;

            if (fieldDef.type === 'select' && fieldDef.options) {
                const select = document.createElement('select');
                select.className = 'admin-form-input';
                select.style.width = '100%';
                Object.keys(fieldDef.options).forEach(optKey => {
                    const opt = document.createElement('option');
                    opt.value = optKey;
                    opt.textContent = fieldDef.options[optKey];
                    if (optKey === currentValue) opt.selected = true;
                    select.appendChild(opt);
                });
                select.addEventListener('change', () => {
                    block.props[fieldKey] = select.value;
                    this.onUpdate();
                });
                formGroup.appendChild(select);
            } else if (fieldDef.type === 'rich_text') {
                const textarea = document.createElement('textarea');
                textarea.className = 'admin-form-input';
                textarea.rows = 6;
                textarea.style.width = '100%';
                textarea.value = currentValue || '';
                textarea.addEventListener('input', () => {
                    block.props[fieldKey] = textarea.value;
                    this.onUpdate();
                });
                formGroup.appendChild(textarea);
            } else if (fieldDef.type === 'repeater') {
                const repeaterContainer = document.createElement('div');
                repeaterContainer.style.cssText = 'display: flex; flex-direction: column; gap: 8px;';

                const items = Array.isArray(currentValue) ? currentValue : [];
                items.forEach((item, itemIdx) => {
                    const itemBox = document.createElement('div');
                    itemBox.style.cssText = 'background: var(--color-surface-elevated); border: 1px solid var(--color-border); border-radius: 6px; padding: 10px; position: relative;';

                    const itemDelBtn = document.createElement('button');
                    itemDelBtn.type = 'button';
                    itemDelBtn.style.cssText = 'position: absolute; top: 6px; right: 6px; background: transparent; border: 0; color: var(--color-danger, #EF4444); cursor: pointer;';
                    itemDelBtn.innerHTML = '<i class="fa-solid fa-times"></i>';
                    itemDelBtn.addEventListener('click', () => {
                        items.splice(itemIdx, 1);
                        block.props[fieldKey] = items;
                        this.render();
                        this.onUpdate();
                    });
                    itemBox.appendChild(itemDelBtn);

                    const titleInput = document.createElement('input');
                    titleInput.className = 'admin-form-input';
                    titleInput.placeholder = 'Başlık';
                    titleInput.style.cssText = 'width: 100%; margin-bottom: 6px; font-size: 12px;';
                    titleInput.value = item.title || '';
                    titleInput.addEventListener('input', () => {
                        item.title = titleInput.value;
                        this.onUpdate();
                    });
                    itemBox.appendChild(titleInput);

                    const descInput = document.createElement('input');
                    descInput.className = 'admin-form-input';
                    descInput.placeholder = 'Açıklama';
                    descInput.style.cssText = 'width: 100%; margin-bottom: 6px; font-size: 12px;';
                    descInput.value = item.description || '';
                    descInput.addEventListener('input', () => {
                        item.description = descInput.value;
                        this.onUpdate();
                    });
                    itemBox.appendChild(descInput);

                    const urlInput = document.createElement('input');
                    urlInput.className = 'admin-form-input';
                    urlInput.placeholder = 'Bağlantı URL';
                    urlInput.style.cssText = 'width: 100%; margin-bottom: 6px; font-size: 12px;';
                    urlInput.value = item.url || '';
                    urlInput.addEventListener('input', () => {
                        item.url = urlInput.value;
                        this.onUpdate();
                    });
                    itemBox.appendChild(urlInput);

                    const badgeInput = document.createElement('input');
                    badgeInput.className = 'admin-form-input';
                    badgeInput.placeholder = 'Etiket / Badge';
                    badgeInput.style.cssText = 'width: 100%; font-size: 12px;';
                    badgeInput.value = item.badge || '';
                    badgeInput.addEventListener('input', () => {
                        item.badge = badgeInput.value;
                        this.onUpdate();
                    });
                    itemBox.appendChild(badgeInput);

                    repeaterContainer.appendChild(itemBox);
                });

                const addBtn = document.createElement('button');
                addBtn.type = 'button';
                addBtn.className = 'admin-btn admin-btn--secondary admin-btn--sm';
                addBtn.style.marginTop = '6px';
                addBtn.innerHTML = '<i class="fa-solid fa-plus" style="margin-right: 4px;"></i> ' + (this.state.config.translations.addItem || '');
                addBtn.addEventListener('click', () => {
                    items.push({ title: this.state.config.translations.newItem || '', description: '', url: '#', badge: '' });
                    block.props[fieldKey] = items;
                    this.render();
                    this.onUpdate();
                });
                repeaterContainer.appendChild(addBtn);

                formGroup.appendChild(repeaterContainer);
            } else {
                const input = document.createElement('input');
                input.type = fieldDef.type === 'number' ? 'number' : 'text';
                input.className = 'admin-form-input';
                input.style.width = '100%';
                input.value = currentValue !== undefined ? currentValue : '';
                input.addEventListener('input', () => {
                    block.props[fieldKey] = fieldDef.type === 'number' ? parseInt(input.value, 10) || 0 : input.value;
                    this.onUpdate();
                });
                formGroup.appendChild(input);
            }

            this.dom.inspectorForm.appendChild(formGroup);
        });
    }
}
