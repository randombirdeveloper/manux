import { CustomWysiwygEditor } from '../editor/custom-wysiwyg.js';

export class SettingsPanel {
  constructor(panelContainer, onUpdateCallback, labels = {}) {
    this.container = panelContainer;
    this.onUpdate = onUpdateCallback;
    this.selectedWidget = null;
    this.labels = labels;
  }

  inspect(widget, catalogItem) {
    this.selectedWidget = widget;
    if (!this.container) return;

    widget.props = widget.props || {};
    const currentProps = widget.props;
    const rawSchema = (catalogItem && catalogItem.editable_props && typeof catalogItem.editable_props === 'object' && !Array.isArray(catalogItem.editable_props))
      ? { ...catalogItem.editable_props }
      : {};
    if (Object.keys(rawSchema).length === 0) {
      rawSchema.title = 'text';
      rawSchema.subtitle = 'textarea';
    }
    Object.keys(currentProps).forEach(k => {
      if (k !== 'widget_id' && k !== 'visible' && !(k in rawSchema)) {
        rawSchema[k] = typeof currentProps[k] === 'boolean' ? 'boolean' : (typeof currentProps[k] === 'number' ? 'number' : 'text');
      }
    });
    const propsSchema = { visible: 'boolean', ...rawSchema };
    if (currentProps.visible === undefined) {
      currentProps.visible = widget.visible !== false;
    }

    const headerDiv = document.createElement('div');
    headerDiv.className = 'settings-header card p-3 mb-4 flex justify--between items--center';
    const title = document.createElement('h4');
    title.className = 'text-md m-0';
    title.textContent = (widget.component || '') + ' ' + (this.labels.settingsSuffix || '');
    headerDiv.appendChild(title);

    const form = document.createElement('form');
    form.id = 'settings-form';
    form.className = 'flex flex--col gap--md';

    Object.keys(propsSchema).forEach(key => {
      const rawDef = propsSchema[key];
      const typeDef = typeof rawDef === 'object' && rawDef !== null ? (rawDef.type || 'text') : String(rawDef || 'text');
      const val = currentProps[key] !== undefined ? currentProps[key] : '';

      const formGroup = document.createElement('div');
      formGroup.className = 'form-group';

      if (typeDef === 'boolean') {
        const boolWrapper = document.createElement('label');
        boolWrapper.className = 'flex items--center gap--sm cursor-pointer';
        const checkbox = document.createElement('input');
        checkbox.type = 'checkbox';
        checkbox.name = key;
        checkbox.className = 'checkbox';
        checkbox.checked = Boolean(val === true || val === 'true' || val === 1 || val === '1');
        boolWrapper.appendChild(checkbox);
        const boolText = document.createElement('span');
        boolText.className = 'text-sm text-dim';
        boolText.textContent = key;
        boolWrapper.appendChild(boolText);
        formGroup.appendChild(boolWrapper);
      } else if (typeDef === 'sortable-list') {
        const label = document.createElement('label');
        label.className = 'form-label';
        label.textContent = key;
        formGroup.appendChild(label);

        const listContainer = document.createElement('div');
        listContainer.className = 'sortable-list-group flex flex--col gap--xs';
        listContainer.dataset.listKey = key;

        const items = Array.isArray(val) ? val : [];
        items.forEach((item, idx) => {
          const row = document.createElement('div');
          row.className = 'flex items--center gap--xs';
          const itemInput = document.createElement('input');
          itemInput.type = 'text';
          itemInput.className = 'input input--sm flex-1';
          itemInput.value = typeof item === 'object' && item !== null ? (item.title || item.name || item.id || JSON.stringify(item)) : String(item);
          itemInput.dataset.listIndex = String(idx);
          itemInput.dataset.listProp = key;

          const btnUp = document.createElement('button');
          btnUp.type = 'button';
          btnUp.className = 'btn btn--xs btn--ghost list-btn-up';
          btnUp.innerHTML = '<i class="fa-solid fa-arrow-up"></i>';
          btnUp.onclick = (e) => {
            e.preventDefault();
            if (idx > 0) {
              const tmp = items[idx];
              items[idx] = items[idx - 1];
              items[idx - 1] = tmp;
              this.selectedWidget.props[key] = [...items];
              this.inspect(this.selectedWidget, catalogItem);
              if (this.onUpdate) this.onUpdate(this.selectedWidget);
            }
          };

          const btnDown = document.createElement('button');
          btnDown.type = 'button';
          btnDown.className = 'btn btn--xs btn--ghost list-btn-down';
          btnDown.innerHTML = '<i class="fa-solid fa-arrow-down"></i>';
          btnDown.onclick = (e) => {
            e.preventDefault();
            if (idx < items.length - 1) {
              const tmp = items[idx];
              items[idx] = items[idx + 1];
              items[idx + 1] = tmp;
              this.selectedWidget.props[key] = [...items];
              this.inspect(this.selectedWidget, catalogItem);
              if (this.onUpdate) this.onUpdate(this.selectedWidget);
            }
          };

          const btnDel = document.createElement('button');
          btnDel.type = 'button';
          btnDel.className = 'btn btn--xs btn--ghost text-danger list-btn-del';
          btnDel.innerHTML = '<i class="fa-solid fa-times"></i>';
          btnDel.onclick = (e) => {
            e.preventDefault();
            items.splice(idx, 1);
            this.selectedWidget.props[key] = [...items];
            this.inspect(this.selectedWidget, catalogItem);
            if (this.onUpdate) this.onUpdate(this.selectedWidget);
          };

          row.appendChild(btnUp);
          row.appendChild(btnDown);
          row.appendChild(itemInput);
          row.appendChild(btnDel);
          listContainer.appendChild(row);
        });

        const btnAdd = document.createElement('button');
        btnAdd.type = 'button';
        btnAdd.className = 'btn btn--xs btn--outline mt-2 w-full';
        btnAdd.innerHTML = `<i class="fa-solid fa-plus mr-1"></i><span>${this.labels.add || 'Ekle'}</span>`;
        btnAdd.onclick = (e) => {
          e.preventDefault();
          items.push('');
          this.selectedWidget.props[key] = [...items];
          this.inspect(this.selectedWidget, catalogItem);
          if (this.onUpdate) this.onUpdate(this.selectedWidget);
        };
        listContainer.appendChild(btnAdd);
        formGroup.appendChild(listContainer);
      } else {
        const label = document.createElement('label');
        label.className = 'form-label';
        label.textContent = key;
        formGroup.appendChild(label);

        if (typeDef === 'wysiwyg' || typeDef === 'richtext') {
          const editorDiv = document.createElement('div');
          editorDiv.id = `editor-field-${key}`;
          formGroup.appendChild(editorDiv);
        } else if (typeDef.startsWith('select:') || typeDef === 'select') {
          const options = typeDef.startsWith('select:')
            ? typeDef.replace('select:', '').split(',')
            : (Array.isArray(rawDef?.options) ? rawDef.options : []);
          const select = document.createElement('select');
          select.name = key;
          select.className = 'select';
          options.forEach(opt => {
            const optVal = typeof opt === 'object' && opt !== null ? opt.value : opt;
            const optLabel = typeof opt === 'object' && opt !== null ? opt.label : opt;
            const option = document.createElement('option');
            option.value = optVal;
            option.textContent = optLabel;
            if (String(optVal) === String(val)) {
              option.selected = true;
            }
            select.appendChild(option);
          });
          formGroup.appendChild(select);
        } else if (typeDef === 'textarea') {
          const textarea = document.createElement('textarea');
          textarea.name = key;
          textarea.className = 'textarea';
          textarea.value = String(val);
          formGroup.appendChild(textarea);
        } else if (typeDef === 'url') {
          const input = document.createElement('input');
          input.type = 'url';
          input.name = key;
          input.value = String(val);
          input.placeholder = 'https://';
          input.className = 'input';
          formGroup.appendChild(input);
        } else {
          const input = document.createElement('input');
          input.type = typeDef === 'number' ? 'number' : 'text';
          input.name = key;
          input.value = String(val);
          input.className = 'input';
          if (typeDef === 'number' && typeof rawDef === 'object') {
            if (rawDef.min !== undefined) input.min = String(rawDef.min);
            if (rawDef.max !== undefined) input.max = String(rawDef.max);
          }
          formGroup.appendChild(input);
        }
      }

      form.appendChild(formGroup);
    });

    this.container.replaceChildren(headerDiv, form);

    Object.keys(propsSchema).forEach(key => {
      const rawDef = propsSchema[key];
      const typeDef = typeof rawDef === 'object' && rawDef !== null ? (rawDef.type || 'text') : String(rawDef || 'text');
      if (typeDef === 'wysiwyg' || typeDef === 'richtext') {
        const fieldEl = this.container.querySelector(`#editor-field-${key}`);
        if (fieldEl) {
          new CustomWysiwygEditor(fieldEl, {
            initialValue: currentProps[key] || '',
            labels: this.labels,
            onChange: (htmlVal) => {
              this.selectedWidget.props[key] = htmlVal;
              if (this.onUpdate) this.onUpdate(this.selectedWidget);
            }
          });
        }
      }
    });

    const handleUpdate = (e) => {
      if (e.target.dataset.listProp) {
        const prop = e.target.dataset.listProp;
        const idx = parseInt(e.target.dataset.listIndex, 10);
        if (Array.isArray(this.selectedWidget.props[prop])) {
          this.selectedWidget.props[prop][idx] = e.target.value;
          if (this.onUpdate) this.onUpdate(this.selectedWidget);
        }
        return;
      }

      const fieldName = e.target.name;
      if (!fieldName) return;

      const rawDef = propsSchema[fieldName];
      const typeDef = typeof rawDef === 'object' && rawDef !== null ? (rawDef.type || 'text') : String(rawDef || 'text');

      if (typeDef === 'boolean' || e.target.type === 'checkbox') {
        const checked = Boolean(e.target.checked);
        this.selectedWidget.props[fieldName] = checked;
        if (fieldName === 'visible') {
          this.selectedWidget.visible = checked;
        }
      } else if (typeDef === 'number' || e.target.type === 'number') {
        this.selectedWidget.props[fieldName] = e.target.value === '' ? '' : Number(e.target.value);
      } else {
        this.selectedWidget.props[fieldName] = e.target.value;
      }

      if (this.onUpdate) this.onUpdate(this.selectedWidget);
    };

    form.addEventListener('input', handleUpdate);
    form.addEventListener('change', handleUpdate);
  }
}
