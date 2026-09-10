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

    const propsSchema = catalogItem ? catalogItem.editable_props : {};
    const currentProps = widget.props || {};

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
      const typeDef = propsSchema[key];
      const val = currentProps[key] !== undefined ? String(currentProps[key]) : '';

      const formGroup = document.createElement('div');
      formGroup.className = 'form-group';

      if (typeDef === 'boolean') {
        const boolWrapper = document.createElement('label');
        boolWrapper.className = 'flex items--center gap--sm cursor-pointer';
        const checkbox = document.createElement('input');
        checkbox.type = 'checkbox';
        checkbox.name = key;
        checkbox.className = 'checkbox';
        checkbox.checked = Boolean(currentProps[key] === true || currentProps[key] === 'true' || currentProps[key] === 1 || currentProps[key] === '1');
        boolWrapper.appendChild(checkbox);
        const boolText = document.createElement('span');
        boolText.className = 'text-sm text-dim';
        boolText.textContent = key;
        boolWrapper.appendChild(boolText);
        formGroup.appendChild(boolWrapper);
      } else {
        const label = document.createElement('label');
        label.className = 'form-label';
        label.textContent = key;
        formGroup.appendChild(label);

        if (typeDef === 'wysiwyg') {
          const editorDiv = document.createElement('div');
          editorDiv.id = `editor-field-${key}`;
          formGroup.appendChild(editorDiv);
        } else if (typeof typeDef === 'string' && typeDef.startsWith('select:')) {
          const options = typeDef.replace('select:', '').split(',');
          const select = document.createElement('select');
          select.name = key;
          select.className = 'select';
          options.forEach(opt => {
            const option = document.createElement('option');
            option.value = opt;
            option.textContent = opt;
            if (opt === val) {
              option.selected = true;
            }
            select.appendChild(option);
          });
          formGroup.appendChild(select);
        } else if (typeDef === 'textarea') {
          const textarea = document.createElement('textarea');
          textarea.name = key;
          textarea.className = 'textarea';
          textarea.value = val;
          formGroup.appendChild(textarea);
        } else {
          const input = document.createElement('input');
          input.type = typeDef === 'number' ? 'number' : 'text';
          input.name = key;
          input.value = val;
          input.className = 'input';
          formGroup.appendChild(input);
        }
      }

      form.appendChild(formGroup);
    });

    this.container.replaceChildren(headerDiv, form);

    Object.keys(propsSchema).forEach(key => {
      if (propsSchema[key] === 'wysiwyg') {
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
      const fieldName = e.target.name;
      if (!fieldName) return;

      const typeDef = propsSchema[fieldName];
      if (typeDef === 'boolean' || e.target.type === 'checkbox') {
        this.selectedWidget.props[fieldName] = Boolean(e.target.checked);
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
