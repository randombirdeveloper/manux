import { ApiClient } from '../core/api-client.js';
import { DragDropEngine } from './drag-drop.js';
import { ComponentCatalog } from './component-catalog.js';
import { SettingsPanel } from './settings-panel.js';

export class PageBuilderApp {
  constructor(options = {}) {
    this.container = document.querySelector('#page-builder-root');
    if (!this.container) return;

    this.slug = options.slug || this.container.dataset.slug || 'home';
    this.componentsUrl = options.componentsUrl || this.container.dataset.componentsUrl || '/api/v1/builder/components';
    this.layoutsUrl = options.layoutsUrl || this.container.dataset.layoutsUrl || '/api/v1/builder/layouts';
    this.previewUrl = options.previewUrl || this.container.dataset.previewUrl || '/api/v1/builder/preview';
    this.saveLayoutUrl = options.saveLayoutUrl || this.container.dataset.saveLayoutUrl || '/api/v1/builder/layouts';

    this.saveSuccessTitle = options.saveSuccessTitle || this.container.dataset.saveSuccessTitle || 'Başarılı';
    this.saveSuccessText = options.saveSuccessText || this.container.dataset.saveSuccessText || 'Layout saved successfully!';
    this.errorTitle = options.errorTitle || this.container.dataset.errorTitle || 'Hata';

    this.layoutData = { sections: [] };
    this.catalog = [];

    this.init();
  }

  async init() {
    this.renderSkeleton();

    try {
      const [compRes, layoutRes] = await Promise.all([
        ApiClient.get(this.componentsUrl),
        ApiClient.get(`${this.layoutsUrl}/${this.slug}`).catch(() => null),
      ]);

      this.catalog = compRes.data || [];
      if (layoutRes && layoutRes.data) {
        this.layoutData = layoutRes.data.layout_data || { sections: [] };
      }

      this.renderApp();
      this.dragDrop = new DragDropEngine(this);
    } catch (err) {
      console.error(err);
    }
  }

  renderSkeleton() {
    this.container.innerHTML = `
      <div class="card p-8 text-center animate--fade">
        <h3 class="text-xl">Loading Page Builder...</h3>
      </div>
    `;
  }

  renderApp() {
    this.container.innerHTML = `
      <div class="builder-layout grid grid--cols-12 gap--md" style="height: calc(100vh - 120px);">
        <div class="col-3 card p-4 overflow-y-auto" id="builder-sidebar-left">
          <h3 class="text-lg mb-4">Components</h3>
          <div id="catalog-container"></div>
        </div>
        <div class="col-6 card p-6 overflow-y-auto" id="builder-canvas">
          <div class="toolbar flex justify--between items--center mb-4 pb-2 border-bottom">
            <span class="badge badge--primary">Canvas (${this.slug})</span>
            <div class="flex gap--sm">
              <button class="btn btn--primary btn--sm" id="btn-save">Save Layout</button>
            </div>
          </div>
          <div id="canvas-sections" class="flex flex--col gap--md"></div>
        </div>
        <div class="col-3 card p-4 overflow-y-auto" id="builder-sidebar-right">
          <div id="settings-container">
            <p class="text-muted text-center">Select a component on canvas to configure settings.</p>
          </div>
        </div>
      </div>
    `;

    const catalogEl = this.container.querySelector('#catalog-container');
    this.catalogComponent = new ComponentCatalog(catalogEl, this.catalog);

    const settingsEl = this.container.querySelector('#settings-container');
    this.settingsPanel = new SettingsPanel(settingsEl, () => this.refreshCanvas());

    this.container.querySelector('#btn-save').addEventListener('click', () => this.saveLayout());

    this.refreshCanvas();
  }

  async refreshCanvas() {
    const canvasEl = this.container.querySelector('#canvas-sections');
    if (!canvasEl) return;

    try {
      const res = await ApiClient.post(this.previewUrl, { layout_data: this.layoutData });
      canvasEl.innerHTML = res.data.html || '<p class="text-muted text-center">Empty layout. Drag components here.</p>';

      canvasEl.querySelectorAll('.builder-column, .builder-row, .builder-section').forEach(el => {
        el.addEventListener('click', (e) => {
          e.stopPropagation();
          const widgetId = el.dataset.nodeId;
        });
      });
    } catch (err) {
      console.error(err);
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
        Swal.fire({
          icon: 'success',
          title: this.saveSuccessTitle,
          text: this.saveSuccessText,
          background: '#0a0b0e',
          color: '#fff',
          confirmButtonColor: '#eb1536'
        });
      } else {
        console.log(this.saveSuccessText);
      }
    } catch (err) {
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          icon: 'error',
          title: this.errorTitle,
          text: err.message,
          background: '#0a0b0e',
          color: '#fff',
          confirmButtonColor: '#eb1536'
        });
      } else {
        console.error(err.message);
      }
    }
  }

  addWidgetToColumn(columnId, componentName) {
    let targetSection = this.layoutData.sections[0];
    if (!targetSection) {
      targetSection = { id: 's-' + Date.now(), settings: {}, rows: [{ id: 'r-' + Date.now(), columns: [{ id: 'c-' + Date.now(), widgets: [] }] }] };
      this.layoutData.sections.push(targetSection);
    }

    const col = targetSection.rows[0].columns[0];
    col.widgets.push({
      id: 'w-' + Date.now(),
      component: componentName,
      props: {},
    });

    this.refreshCanvas();
  }
}
