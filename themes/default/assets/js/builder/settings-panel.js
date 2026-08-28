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

    let html = `
      <div class="settings-header card p-3 mb-4 flex justify--between items--center">
        <h4 class="text-md m-0">${widget.component} ${this.labels.settingsSuffix || ''}</h4>
      </div>
      <form id="settings-form" class="flex flex--col gap--md">
    `;

    Object.keys(propsSchema).forEach(key => {
      const typeDef = propsSchema[key];
      const val = currentProps[key] !== undefined ? currentProps[key] : '';

      html += `<div class="form-group">
        <label class="form-label">${key}</label>`;

      if (typeDef === 'wysiwyg') {
        html += `<div id="editor-field-${key}"></div>`;
      } else if (typeDef.startsWith('select:')) {
        const options = typeDef.replace('select:', '').split(',');
        html += `<select name="${key}" class="select">`;
        options.forEach(opt => {
          const sel = (opt === val) ? 'selected' : '';
          html += `<option value="${opt}" ${sel}>${opt}</option>`;
        });
        html += `</select>`;
      } else if (typeDef === 'textarea') {
        html += `<textarea name="${key}" class="textarea">${val}</textarea>`;
      } else {
        html += `<input type="${typeDef === 'number' ? 'number' : 'text'}" name="${key}" value="${val}" class="input" />`;
      }

      html += `</div>`;
    });

    html += `</form>`;
    this.container.innerHTML = html;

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

    const form = this.container.querySelector('#settings-form');
    if (form) {
      form.addEventListener('input', (e) => {
        if (e.target.name) {
          this.selectedWidget.props[e.target.name] = e.target.value;
          if (this.onUpdate) this.onUpdate(this.selectedWidget);
        }
      });
    }
  }
}
