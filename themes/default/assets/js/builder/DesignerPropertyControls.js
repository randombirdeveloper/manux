import { DesignerWidgetRenderer } from './DesignerWidgetRenderer.js';

export class DesignerPropertyControls {
  static renderFieldHtml(propKey, rawPropType, currentVal) {
    const esc = DesignerWidgetRenderer.escapeHtml;
    const escAttr = DesignerWidgetRenderer.escapeAttr;
    const propType = typeof rawPropType === 'object' && rawPropType !== null ? (rawPropType.type || 'text') : String(rawPropType || 'text');
    const propLabel = window.ForumDesignerI18n?.[`prop_${propKey}`] || (rawPropType?.label || propKey);

    let inputHtml = '';
    if (propType === 'text') {
      inputHtml = `<input type="text" class="designer-prop-input" data-prop-key="${propKey}" value="${escAttr(String(currentVal))}" />`;
    } else if (propType === 'url') {
      inputHtml = `<input type="url" class="designer-prop-input" data-prop-key="${propKey}" placeholder="https://" value="${escAttr(String(currentVal))}" />`;
    } else if (propType === 'number') {
      const min = typeof rawPropType === 'object' && rawPropType?.min !== undefined ? ` min="${rawPropType.min}"` : '';
      const max = typeof rawPropType === 'object' && rawPropType?.max !== undefined ? ` max="${rawPropType.max}"` : '';
      inputHtml = `<input type="number" class="designer-prop-input" data-prop-key="${propKey}" value="${currentVal !== '' ? Number(currentVal) : ''}"${min}${max} />`;
    } else if (propType === 'textarea') {
      inputHtml = `<textarea class="designer-prop-input" rows="3" data-prop-key="${propKey}">${esc(String(currentVal))}</textarea>`;
    } else if (propType === 'wysiwyg' || propType === 'richtext') {
      inputHtml = `
        <div class="designer-mini-toolbar">
          <button type="button" class="btn btn--ghost btn--xs" data-wysiwyg-cmd="bold"><i class="fa-solid fa-bold"></i></button>
          <button type="button" class="btn btn--ghost btn--xs" data-wysiwyg-cmd="italic"><i class="fa-solid fa-italic"></i></button>
          <button type="button" class="btn btn--ghost btn--xs" data-wysiwyg-cmd="underline"><i class="fa-solid fa-underline"></i></button>
        </div>
        <div contenteditable="true" class="designer-prop-wysiwyg designer-input" data-prop-key="${propKey}">${String(currentVal)}</div>
      `;
    } else if (propType === 'toggle' || propType === 'boolean') {
      const isChecked = Boolean(currentVal === true || currentVal === 'true' || currentVal === 1 || currentVal === '1');
      inputHtml = `
        <label class="designer-switch">
          <input type="checkbox" class="designer-prop-toggle" data-prop-key="${propKey}" ${isChecked ? 'checked' : ''} />
          <span class="designer-slider"></span>
        </label>
      `;
    } else if (propType.startsWith('select:') || propType === 'select') {
      const options = propType.startsWith('select:')
        ? propType.replace('select:', '').split(',')
        : (Array.isArray(rawPropType?.options) ? rawPropType.options : []);
      inputHtml = `<select class="designer-prop-input designer-prop-select" data-prop-key="${propKey}">`;
      for (const opt of options) {
        const optVal = typeof opt === 'object' && opt !== null ? opt.value : opt;
        const optText = typeof opt === 'object' && opt !== null ? opt.label : opt;
        const isSelected = String(currentVal) === String(optVal) ? ' selected' : '';
        const optLabel = window.ForumDesignerI18n?.[`variant_${optText}`]
          || window.ForumDesignerI18n?.[`target_${optText}`]
          || window.ForumDesignerI18n?.[`height_${optText}`]
          || window.ForumDesignerI18n?.[`align_${optText}`]
          || window.ForumDesignerI18n?.[`style_${optText}`]
          || optText;
        inputHtml += `<option value="${optVal}"${isSelected}>${optLabel}</option>`;
      }
      inputHtml += `</select>`;
    } else if (propType === 'color') {
      inputHtml = `<input type="color" class="designer-prop-color" data-prop-key="${propKey}" value="${currentVal || '#6366f1'}" />`;
    } else if (propType === 'sortable-list') {
      const items = Array.isArray(currentVal) ? currentVal : [];
      inputHtml = `<div class="designer-sortable-list flex flex-col gap-1.5" data-prop-key="${propKey}">`;
      items.forEach((item, idx) => {
        const itemVal = typeof item === 'object' && item !== null ? (item.title || item.name || item.id || JSON.stringify(item)) : String(item);
        inputHtml += `
          <div class="designer-sortable-item flex items-center gap-1">
            <button type="button" class="btn btn--ghost btn--xs btn-move-item-up" data-prop="${propKey}" data-index="${idx}"><i class="fa-solid fa-arrow-up"></i></button>
            <button type="button" class="btn btn--ghost btn--xs btn-move-item-down" data-prop="${propKey}" data-index="${idx}"><i class="fa-solid fa-arrow-down"></i></button>
            <input type="text" class="designer-prop-input designer-list-item-input flex-1 text-xs" data-prop="${propKey}" data-index="${idx}" value="${escAttr(itemVal)}" />
            <button type="button" class="btn btn--ghost btn--xs text-danger btn-remove-item" data-prop="${propKey}" data-index="${idx}"><i class="fa-solid fa-times"></i></button>
          </div>
        `;
      });
      inputHtml += `
        <button type="button" class="btn btn--outline btn--xs mt-1 w-full btn-add-item" data-prop="${propKey}">
          <i class="fa-solid fa-plus mr-1"></i><span>${window.ForumDesignerI18n?.add_item || ''}</span>
        </button>
      </div>`;
    }

    return `<div class="designer-prop-field"><label class="designer-prop-label">${propLabel}</label>${inputHtml}</div>`;
  }
}
