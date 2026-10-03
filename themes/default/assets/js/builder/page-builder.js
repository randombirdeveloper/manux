import { ApiClient } from '../core/api-client.js';
import { DragDropEngine } from './drag-drop.js';
import { ComponentCatalog } from './component-catalog.js';
import { SettingsPanel } from './settings-panel.js';

export class PageBuilderApp {
  constructor(options = {}) {
    this.container = document.querySelector('#page-builder-root');
    if (!this.container) return;

    this.slug = options.slug || this.container.dataset.slug || '';
    this.componentsUrl = options.componentsUrl || this.container.dataset.componentsUrl || '';
    this.layoutsUrl = options.layoutsUrl || this.container.dataset.layoutsUrl || '';
    this.previewUrl = options.previewUrl || this.container.dataset.previewUrl || '';
    this.saveLayoutUrl = options.saveLayoutUrl || this.container.dataset.saveLayoutUrl || '';
    this.labels = {
      loading: this.container.dataset.labelLoading || '',
      components: this.container.dataset.labelComponents || '',
      canvas: this.container.dataset.labelCanvas || '',
      saveLayout: this.container.dataset.labelSaveLayout || '',
      selectComponent: this.container.dataset.labelSelectComponent || '',
      emptyLayout: this.container.dataset.labelEmptyLayout || '',
      settingsSuffix: this.container.dataset.labelSettingsSuffix || '',
      bold: this.container.dataset.labelBold || '',
      italic: this.container.dataset.labelItalic || '',
      underline: this.container.dataset.labelUnderline || '',
      strike: this.container.dataset.labelStrike || '',
      headingTwo: this.container.dataset.labelHeadingTwo || '',
      headingThree: this.container.dataset.labelHeadingThree || '',
      paragraph: this.container.dataset.labelParagraph || '',
      unorderedList: this.container.dataset.labelUnorderedList || '',
      orderedList: this.container.dataset.labelOrderedList || '',
      quote: this.container.dataset.labelQuote || '',
      code: this.container.dataset.labelCode || '',
      link: this.container.dataset.labelLink || '',
      clear: this.container.dataset.labelClear || '',
      enterUrl: this.container.dataset.swalInputUrl || ''
    };

    this.layoutData = { sections: [] };
    this.catalog = [];
    this.init();
  }

  async init() {
    this.renderSkeleton();

    try {
      const [componentResponse, layoutResponse] = await Promise.all([
        ApiClient.get(this.componentsUrl),
        ApiClient.get(`${this.layoutsUrl}/${this.slug}`).catch(() => null),
      ]);

      this.catalog = componentResponse.data || [];
      if (layoutResponse && layoutResponse.data) {
        this.layoutData = layoutResponse.data.layout_data || { sections: [] };
      }

      this.renderApp();
      this.dragDrop = new DragDropEngine(this);
    } catch (error) {
      this.showError(error);
    }
  }

  renderSkeleton() {
    this.container.innerHTML = `
      <div class="card p-8 text-center animate--fade">
        <h3 class="text-xl">${this.labels.loading}</h3>
      </div>
    `;
  }

  renderApp() {
    this.container.innerHTML = `
      <div class="builder-layout builder-layout--viewport grid grid--cols-12 gap--md">
        <div class="col-3 card p-4 overflow-y-auto" id="builder-sidebar-left">
          <h3 class="text-lg mb-4">${this.labels.components}</h3>
          <div id="catalog-container"></div>
        </div>
        <div class="col-6 card p-6 overflow-y-auto" id="builder-canvas">
          <div class="toolbar flex justify--between items--center mb-4 pb-2 border-bottom">
            <span class="badge badge--primary">${this.labels.canvas} (${this.slug})</span>
            <div class="flex gap--sm">
              <button class="btn btn--primary btn--sm" id="btn-save">${this.labels.saveLayout}</button>
            </div>
          </div>
          <div id="canvas-sections" class="flex flex--col gap--md"></div>
        </div>
        <div class="col-3 card p-4 overflow-y-auto" id="builder-sidebar-right">
          <div id="settings-container">
            <p class="text-muted text-center">${this.labels.selectComponent}</p>
          </div>
        </div>
      </div>
    `;

    const catalogElement = this.container.querySelector('#catalog-container');
    this.catalogComponent = new ComponentCatalog(catalogElement, this.catalog);

    const settingsElement = this.container.querySelector('#settings-container');
    this.settingsPanel = new SettingsPanel(settingsElement, () => this.refreshCanvas(), this.labels);

    const saveBtn = this.container.querySelector('#btn-save');
    if (saveBtn) {
      saveBtn.onclick = () => this.saveLayout();
    }
    this.refreshCanvas();
  }

  async refreshCanvas() {
    const canvasElement = this.container.querySelector('#canvas-sections');
    if (!canvasElement) return;

    try {
      const response = await ApiClient.post(this.previewUrl, { layout_data: this.layoutData });
      const rawHtml = response?.data?.html;
      if (rawHtml) {
        const parsed = new DOMParser().parseFromString(rawHtml, 'text/html');
        parsed.querySelectorAll('script, iframe, object, embed, style, link, meta, base').forEach(el => el.remove());
        parsed.querySelectorAll('*').forEach(el => {
          Array.from(el.attributes).forEach(attr => {
            if (attr.name.startsWith('on') || attr.value.trim().toLowerCase().startsWith('javascript:')) {
              el.removeAttribute(attr.name);
            }
          });
        });
        canvasElement.replaceChildren(...Array.from(parsed.body.childNodes).map(node => document.importNode(node, true)));
      } else {
        const emptyParagraph = document.createElement('p');
        emptyParagraph.className = 'text-muted text-center';
        emptyParagraph.textContent = this.labels.emptyLayout || '';
        canvasElement.replaceChildren(emptyParagraph);
      }

      canvasElement.querySelectorAll('.builder-column, .builder-row, .builder-section').forEach(element => {
        element.addEventListener('click', event => {
          event.stopPropagation();
        });
      });
    } catch (error) {
      this.showError(error);
    }
  }

  async saveLayout() {
    try {
      await ApiClient.post(this.saveLayoutUrl, {
        name: this.slug,
        slug: this.slug,
        layout_data: this.layoutData,
      });
      if (typeof Swal !== 'undefined') {
        const swal = window.getSwalDark ? window.getSwalDark() : Swal;
        swal.fire({
          icon: 'success',
          title: this.container.dataset.swalSuccessTitle || '',
          text: this.container.dataset.swalSuccessText || ''
        });
      }
    } catch (error) {
      this.showError(error);
    }
  }

  showError(error) {
    if (typeof Swal === 'undefined') return;
    const swal = window.getSwalDark ? window.getSwalDark() : Swal;
    swal.fire({
      icon: 'error',
      title: this.container.dataset.swalErrorTitle || '',
      text: error.message
    });
  }

  addWidgetToColumn(columnId, componentName) {
    let targetCol = null;
    if (columnId && Array.isArray(this.layoutData.sections)) {
      for (const section of this.layoutData.sections) {
        for (const row of (section.rows || [])) {
          for (const col of (row.columns || [])) {
            if (col.id === columnId) {
              targetCol = col;
              break;
            }
          }
          if (targetCol) break;
        }
        if (targetCol) break;
      }
    }

    if (!targetCol) {
      if (!Array.isArray(this.layoutData.sections)) {
        this.layoutData.sections = [];
      }
      let targetSection = this.layoutData.sections[0];
      if (!targetSection) {
        targetSection = { id: 's-' + Date.now(), settings: {}, rows: [{ id: 'r-' + Date.now(), columns: [{ id: 'c-' + Date.now(), widgets: [] }] }] };
        this.layoutData.sections.push(targetSection);
      }
      if (!Array.isArray(targetSection.rows) || targetSection.rows.length === 0) {
        targetSection.rows = [{ id: 'r-' + Date.now(), columns: [{ id: 'c-' + Date.now(), widgets: [] }] }];
      }
      if (!Array.isArray(targetSection.rows[0].columns) || targetSection.rows[0].columns.length === 0) {
        targetSection.rows[0].columns = [{ id: 'c-' + Date.now(), widgets: [] }];
      }
      targetCol = targetSection.rows[0].columns[0];
    }

    if (!Array.isArray(targetCol.widgets)) {
      targetCol.widgets = [];
    }

    targetCol.widgets.push({
      id: 'w-' + Date.now(),
      component: componentName,
      props: {},
    });

    this.refreshCanvas();
  }
}
