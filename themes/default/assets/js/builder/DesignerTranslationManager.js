import { DesignerWidgetRenderer } from './DesignerWidgetRenderer.js';

export class DesignerTranslationManager {
  constructor(apiClient, theme = 'default') {
    this.apiClient = apiClient;
    this.theme = theme;
  }

  initI18nOverlays() {
    this.removeI18nOverlays();
    const translatableEls = document.querySelectorAll('[data-i18n-key]');
    const editLabel = window.ForumDesignerI18n?.edit_translation || '';
    translatableEls.forEach((el) => {
      const badge = document.createElement('button');
      badge.type = 'button';
      badge.className = 'i18n-edit-badge';
      badge.title = `${editLabel}: ${el.dataset.i18nKey}`;
      badge.innerHTML = '<i class="fa-solid fa-pen"></i>';
      badge.addEventListener('click', (e) => {
        e.stopPropagation();
        e.preventDefault();
        this.openTranslationEditor(el);
      });
      el.appendChild(badge);
      el.addEventListener('dblclick', (e) => {
        e.stopPropagation();
        this.openTranslationEditor(el);
      });
    });
  }

  removeI18nOverlays() {
    document.querySelectorAll('.i18n-edit-badge').forEach((b) => b.remove());
  }

  async openTranslationEditor(el) {
    const key = el.dataset.i18nKey;
    if (!key || !window.Swal) return;
    let currentVal = '';
    const childNodes = Array.from(el.childNodes);
    for (const node of childNodes) {
      if (node.nodeType === 3) currentVal += node.textContent;
    }
    currentVal = currentVal.trim() || el.textContent.trim();
    const { value: formValues, isConfirmed, isDenied } = await window.Swal.fire({
      title: window.ForumDesignerI18n?.edit_translation_title || '',
      html: `
        <div class="text-left mb-2">
          <label class="text-xs text-text-muted font-mono block mb-1">${key}</label>
          <input id="swal-trans-input" class="swal2-input !m-0 !w-full text-sm" value="${DesignerWidgetRenderer.escapeAttr(currentVal)}" placeholder="${DesignerWidgetRenderer.escapeAttr(window.ForumDesignerI18n?.edit_translation_placeholder || '')}">
        </div>
      `,
      focusConfirm: false,
      showCancelButton: true,
      confirmButtonText: window.ForumDesignerI18n?.apply_props || '',
      cancelButtonText: window.ForumDesignerI18n?.cancel_btn || '',
      showDenyButton: true,
      denyButtonText: window.ForumDesignerI18n?.reset_translation || '',
      preConfirm: () => document.getElementById('swal-trans-input')?.value,
    });
    if (isDenied) await this.deleteTranslationOverride(key, el);
    else if (isConfirmed && typeof formValues === 'string') await this.saveTranslationOverride(key, formValues.trim(), el);
  }

  async saveTranslationOverride(key, value, el) {
    try {
      const locale = document.documentElement.lang || 'tr';
      const res = await this.apiClient.saveTranslationOverride(locale, key, value, this.theme);
      if (res?.error) throw new Error(res.error);
      if (el) {
        let replaced = false;
        for (const child of el.childNodes) {
          if (child.nodeType === 3 && child.textContent.trim() !== '') {
            child.textContent = ` ${value} `;
            replaced = true;
            break;
          }
        }
        if (!replaced) {
          const badge = el.querySelector('.i18n-edit-badge');
          el.textContent = value;
          if (badge) el.appendChild(badge);
        }
      }
      if (window.Swal) {
        window.Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: window.ForumDesignerI18n?.edit_translation_success || '', showConfirmButton: false, timer: 2000 });
      }
    } catch (err) {
      if (window.Swal) {
        window.Swal.fire({ icon: 'error', title: window.ForumDesignerI18n?.status_save_error || '', text: err.message || '' });
      }
    }
  }

  async deleteTranslationOverride(key, el) {
    try {
      const locale = document.documentElement.lang || 'tr';
      await this.apiClient.deleteTranslationOverride(locale, key, this.theme);
      if (window.Swal) {
        window.Swal.fire({ toast: true, position: 'top-end', icon: 'info', title: window.ForumDesignerI18n?.reset_translation || '', showConfirmButton: false, timer: 1500 });
      }
      setTimeout(() => window.location.reload(), 1200);
    } catch (_) {}
  }
}
