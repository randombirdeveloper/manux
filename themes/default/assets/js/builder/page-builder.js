import { ApiClient } from '../core/api-client.js';
import { DragDropEngine } from './drag-drop.js';
import { ComponentCatalog } from './component-catalog.js';
import { SettingsPanel } from './settings-panel.js';

export class PageBuilderApp {
  constructor(options = {}) {
    this.container = document.querySelector('#page-builder-root');
    if (!this.container) return;

    const ds = this.container.dataset;
    this.slug = options.slug || ds.slug || '';
    this.componentsUrl = options.componentsUrl || ds.componentsUrl || '';
    this.layoutsUrl = options.layoutsUrl || ds.layoutsUrl || '';
    this.previewUrl = options.previewUrl || ds.previewUrl || '';
    this.saveLayoutUrl = options.saveLayoutUrl || ds.saveLayoutUrl || '';
    this.labels = {
      loading: ds.labelLoading || '', components: ds.labelComponents || '', canvas: ds.labelCanvas || '',
      saveLayout: ds.labelSaveLayout || '', selectComponent: ds.labelSelectComponent || '',
      emptyLayout: ds.labelEmptyLayout || '', settingsSuffix: ds.labelSettingsSuffix || '',
      bold: ds.labelBold || '', italic: ds.labelItalic || '', underline: ds.labelUnderline || '',
      strike: ds.labelStrike || '', headingTwo: ds.labelHeadingTwo || '', headingThree: ds.labelHeadingThree || '',
      paragraph: ds.labelParagraph || '', unorderedList: ds.labelUnorderedList || '', orderedList: ds.labelOrderedList || '',
      quote: ds.labelQuote || '', code: ds.labelCode || '', link: ds.labelLink || '', clear: ds.labelClear || '',
      enterUrl: ds.swalInputUrl || ''
    };

    this.layoutData = { sections: [] };
    this.catalog = [];
    this.selectedWidgetId = null;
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
    this.container.innerHTML = `<div class="card p-8 text-center animate--fade"><h3 class="text-xl">${this.labels.loading}</h3></div>`;
  }

  renderApp() {
    this.container.innerHTML = `<div class="builder-layout builder-layout--viewport grid grid--cols-12 gap--md">
      <div class="col-3 card p-4 overflow-y-auto" id="builder-sidebar-left"><h3 class="text-lg mb-4">${this.labels.components}</h3><div id="catalog-container"></div></div>
      <div class="col-6 card p-6 overflow-y-auto" id="builder-canvas">
        <div class="toolbar flex justify--between items--center mb-4 pb-2 border-bottom">
          <span class="badge badge--primary">${this.labels.canvas} (${this.slug})</span>
          <div class="flex gap--sm"><button class="btn btn--primary btn--sm" id="btn-save">${this.labels.saveLayout}</button></div>
        </div>
        <div id="canvas-sections" class="flex flex--col gap--md"></div>
      </div>
      <div class="col-3 card p-4 overflow-y-auto" id="builder-sidebar-right"><div id="settings-container"><p class="text-muted text-center">${this.labels.selectComponent}</p></div></div>
    </div>`;
    this.catalogComponent = new ComponentCatalog(this.container.querySelector('#catalog-container'), this.catalog);
    this.settingsPanel = new SettingsPanel(this.container.querySelector('#settings-container'), () => this.refreshCanvas(), this.labels);
    const saveBtn = this.container.querySelector('#btn-save');
    if (saveBtn) saveBtn.onclick = () => this.saveLayout();
    this.refreshCanvas();
  }

  buildPreviewLayoutData() {
    const clone = JSON.parse(JSON.stringify(this.layoutData || { sections: [] }));
    (clone.sections || []).forEach(sec => {
      sec.visible = true;
      if (sec.settings) sec.settings.visible = true;
      (sec.rows || []).forEach(row => {
        row.visible = true;
        if (row.settings) row.settings.visible = true;
        (row.columns || []).forEach(col => {
          col.visible = true;
          if (col.settings) col.settings.visible = true;
          (col.widgets || []).forEach(w => { w.visible = true; if (w.props) w.props.visible = true; });
        });
      });
    });
    return clone;
  }

  async refreshCanvas() {
    const canvasElement = this.container.querySelector('#canvas-sections');
    if (!canvasElement) return;
    try {
      const response = await ApiClient.post(this.previewUrl, { layout_data: this.buildPreviewLayoutData() });
      const rawHtml = response?.data?.html;
      if (rawHtml) {
        const parsed = new DOMParser().parseFromString(rawHtml, 'text/html');
        parsed.querySelectorAll('script, iframe, object, embed, style, link, meta, base').forEach(el => el.remove());
        parsed.querySelectorAll('*').forEach(el => {
          Array.from(el.attributes).forEach(attr => {
            if (attr.name.startsWith('on') || attr.value.trim().toLowerCase().startsWith('javascript:')) el.removeAttribute(attr.name);
          });
        });
        canvasElement.replaceChildren(...Array.from(parsed.body.childNodes).map(node => document.importNode(node, true)));
      } else {
        const emptyParagraph = document.createElement('p');
        emptyParagraph.className = 'text-muted text-center';
        emptyParagraph.textContent = this.labels.emptyLayout || '';
        canvasElement.replaceChildren(emptyParagraph);
      }
      this.decorateCanvas(canvasElement);
    } catch (error) {
      this.showError(error);
    }
  }

  decorateCanvas(canvasElement) {
    canvasElement.querySelectorAll('.builder-column').forEach(colEl => {
      if (colEl.dataset.builderCol && !colEl.dataset.nodeId) colEl.dataset.nodeId = colEl.dataset.builderCol;
      colEl.addEventListener('click', e => e.stopPropagation());
    });
    canvasElement.querySelectorAll('.builder-section').forEach(secEl => {
      const secId = secEl.dataset.builderSection;
      if (secId) {
        secEl.dataset.nodeId = secId;
        secEl.dataset.dragType = 'section';
        secEl.setAttribute('draggable', 'true');
        const secObj = (this.layoutData.sections || []).find(s => s.id === secId);
        if (secObj && (secObj.visible === false || secObj.settings?.visible === false)) secEl.classList.add('is-hidden-section', 'opacity-50');
      }
      secEl.addEventListener('click', e => e.stopPropagation());
    });
    canvasElement.querySelectorAll('.builder-widget-wrapper').forEach(widgetEl => {
      const widgetId = widgetEl.dataset.widgetId;
      if (!widgetId) return;
      const widget = this.findWidgetById(widgetId)?.widget;
      const isVisible = !widget || (widget.visible !== false && widget.props?.visible !== false);
      widgetEl.dataset.nodeId = widgetId;
      widgetEl.dataset.dragType = 'widget';
      widgetEl.setAttribute('draggable', 'true');
      widgetEl.classList.toggle('is-hidden-widget', !isVisible);
      widgetEl.classList.toggle('opacity-50', !isVisible);
      widgetEl.classList.toggle('is-selected', this.selectedWidgetId === widgetId);

      const toolbar = document.createElement('div');
      toolbar.className = 'builder-widget-toolbar flex justify--between items--center p-2 mb-2 border-bottom';
      toolbar.innerHTML = `<span class="badge badge--secondary text-xs cursor-move"><i class="fa-solid fa-grip-vertical mr-1"></i>${widgetEl.dataset.component || widget?.component || ''}</span><div class="flex gap--xs"><button type="button" class="btn btn--xs btn--ghost" data-widget-action="toggle-visibility" data-widget-id="${widgetId}"><i class="fa-solid ${isVisible ? 'fa-eye' : 'fa-eye-slash'}"></i></button><button type="button" class="btn btn--xs btn--ghost" data-widget-action="move-up" data-widget-id="${widgetId}"><i class="fa-solid fa-arrow-up"></i></button><button type="button" class="btn btn--xs btn--ghost" data-widget-action="move-down" data-widget-id="${widgetId}"><i class="fa-solid fa-arrow-down"></i></button><button type="button" class="btn btn--xs btn--ghost text-danger" data-widget-action="delete" data-widget-id="${widgetId}"><i class="fa-solid fa-trash"></i></button></div>`;
      widgetEl.prepend(toolbar);
      widgetEl.addEventListener('click', e => {
        e.stopPropagation();
        const action = e.target.closest('[data-widget-action]')?.dataset?.widgetAction;
        if (action === 'toggle-visibility') return this.toggleWidgetVisibility(widgetId);
        if (action === 'move-up') return this.stepWidget(widgetId, -1);
        if (action === 'move-down') return this.stepWidget(widgetId, 1);
        if (action === 'delete') return this.removeWidget(widgetId);
        this.selectWidget(widgetId);
      });
    });
  }

  findWidgetById(widgetId) {
    for (const section of (this.layoutData.sections || [])) {
      for (const row of (section.rows || [])) {
        for (const col of (row.columns || [])) {
          const list = col.widgets || col.components || [];
          const index = list.findIndex(w => w.id === widgetId);
          if (index !== -1) return { widget: list[index], list, index, col, row, section };
        }
      }
    }
    return null;
  }

  findCatalogItem(componentName) {
    if (!componentName) return null;
    const alt = componentName.includes('-') ? componentName.replace(/-/g, '_') : componentName.replace(/_/g, '-');
    return (this.catalog || []).find(c => c.name === componentName || c.name === alt) || null;
  }

  selectWidget(widgetId) {
    const found = this.findWidgetById(widgetId);
    if (!found) return;
    this.selectedWidgetId = widgetId;
    this.container.querySelectorAll('.builder-widget-wrapper').forEach(el => el.classList.toggle('is-selected', el.dataset.widgetId === widgetId));
    if (this.settingsPanel) this.settingsPanel.inspect(found.widget, this.findCatalogItem(found.widget.component || found.widget.name));
  }

  toggleWidgetVisibility(widgetId) {
    const found = this.findWidgetById(widgetId);
    if (!found) return;
    found.widget.props = found.widget.props || {};
    const next = !(found.widget.visible !== false && found.widget.props.visible !== false);
    found.widget.visible = found.widget.props.visible = next;
    this.refreshCanvas();
  }

  stepWidget(widgetId, delta) {
    const found = this.findWidgetById(widgetId);
    if (!found || found.index + delta < 0 || found.index + delta >= found.list.length) return;
    const [moved] = found.list.splice(found.index, 1);
    found.list.splice(found.index + delta, 0, moved);
    this.refreshCanvas();
  }

  removeWidget(widgetId) {
    const found = this.findWidgetById(widgetId);
    if (!found) return;
    found.list.splice(found.index, 1);
    if (this.selectedWidgetId === widgetId) this.selectedWidgetId = null;
    this.refreshCanvas();
  }

  moveWidget(widgetId, targetColumnId = null, beforeWidgetId = null) {
    if (beforeWidgetId && widgetId === beforeWidgetId) return;
    const source = this.findWidgetById(widgetId);
    if (!source) return;
    const [widget] = source.list.splice(source.index, 1);
    const targetCol = this.findColumnById(targetColumnId) || source.col;
    const beforeFound = beforeWidgetId ? this.findWidgetById(beforeWidgetId) : null;
    if (beforeFound) {
      beforeFound.list.splice(beforeFound.index, 0, widget);
      return this.refreshCanvas();
    }
    targetCol.widgets = targetCol.widgets || [];
    targetCol.widgets.push(widget);
    this.refreshCanvas();
  }

  moveSection(sectionId, beforeSectionId = null) {
    if (!Array.isArray(this.layoutData.sections) || sectionId === beforeSectionId) return;
    const fromIdx = this.layoutData.sections.findIndex(s => s.id === sectionId);
    if (fromIdx === -1) return;
    const [sec] = this.layoutData.sections.splice(fromIdx, 1);
    const toIdx = beforeSectionId ? this.layoutData.sections.findIndex(s => s.id === beforeSectionId) : -1;
    if (toIdx !== -1) this.layoutData.sections.splice(toIdx, 0, sec);
    else this.layoutData.sections.push(sec);
    this.refreshCanvas();
  }

  findColumnById(columnId) {
    if (!columnId || !Array.isArray(this.layoutData.sections)) return null;
    for (const section of this.layoutData.sections) {
      for (const row of (section.rows || [])) {
        for (const col of (row.columns || [])) {
          if (col.id === columnId) return col;
        }
      }
    }
    return null;
  }

  async saveLayout() {
    try {
      await ApiClient.post(this.saveLayoutUrl, { name: this.slug, slug: this.slug, layout_data: this.layoutData });
      if (typeof Swal !== 'undefined') (window.getSwalDark ? window.getSwalDark() : Swal).fire({ icon: 'success', title: this.container.dataset.swalSuccessTitle || '', text: this.container.dataset.swalSuccessText || '' });
    } catch (error) {
      this.showError(error);
    }
  }

  showError(error) {
    if (typeof Swal !== 'undefined') (window.getSwalDark ? window.getSwalDark() : Swal).fire({ icon: 'error', title: this.container.dataset.swalErrorTitle || '', text: error.message });
  }

  addWidgetToColumn(columnId, componentName, beforeWidgetId = null) {
    let targetCol = this.findColumnById(columnId);
    if (!targetCol) {
      if (!Array.isArray(this.layoutData.sections)) this.layoutData.sections = [];
      let sec = this.layoutData.sections[0];
      if (!sec) {
        sec = { id: 's-' + Date.now(), settings: {}, rows: [{ id: 'r-' + Date.now(), columns: [{ id: 'c-' + Date.now(), widgets: [] }] }] };
        this.layoutData.sections.push(sec);
      }
      if (!Array.isArray(sec.rows) || sec.rows.length === 0) sec.rows = [{ id: 'r-' + Date.now(), columns: [{ id: 'c-' + Date.now(), widgets: [] }] }];
      if (!Array.isArray(sec.rows[0].columns) || sec.rows[0].columns.length === 0) sec.rows[0].columns = [{ id: 'c-' + Date.now(), widgets: [] }];
      targetCol = sec.rows[0].columns[0];
    }
    if (!Array.isArray(targetCol.widgets)) targetCol.widgets = [];
    const catalogItem = this.findCatalogItem(componentName);
    const defaultProps = catalogItem?.default_props && typeof catalogItem.default_props === 'object' && !Array.isArray(catalogItem.default_props) ? { ...catalogItem.default_props } : {};
    const newWidget = { id: 'w-' + Date.now() + '-' + Math.floor(Math.random() * 1000), component: componentName, visible: true, props: defaultProps };

    if (beforeWidgetId) {
      const beforeIdx = targetCol.widgets.findIndex(w => w.id === beforeWidgetId);
      if (beforeIdx !== -1) {
        targetCol.widgets.splice(beforeIdx, 0, newWidget);
        this.selectedWidgetId = newWidget.id;
        return this.refreshCanvas();
      }
    }
    targetCol.widgets.push(newWidget);
    this.selectedWidgetId = newWidget.id;
    this.refreshCanvas();
  }
}
