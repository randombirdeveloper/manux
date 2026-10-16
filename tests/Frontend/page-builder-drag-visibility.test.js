import { describe, it, expect, beforeEach, afterEach, vi } from 'vitest';
import { PageBuilderApp } from '../../themes/default/assets/js/builder/page-builder.js';
import { LiveDesignerCanvasSync } from '../../themes/default/assets/js/builder/LiveDesignerCanvasSync.js';
import { ApiClient } from '../../themes/default/assets/js/core/api-client.js';

describe('PageBuilder Drag-and-Drop, Visibility Toggles & Live Forum DOM Sync', () => {
  let app;

  beforeEach(() => {
    document.body.innerHTML = `
      <div id="page-builder-root"
           data-slug="home"
           data-components-url="/api/v1/builder/components"
           data-layouts-url="/api/v1/builder/layouts"
           data-preview-url="/api/v1/builder/preview"
           data-save-layout-url="/api/v1/builder/save">
      </div>
    `;

    vi.spyOn(ApiClient, 'get').mockImplementation(async (url) => {
      if (url.includes('/components')) {
        return {
          data: [
            {
              name: 'hero',
              icon: 'bolt',
              default_props: { title: 'Varsayılan Başlık', subtitle: 'Varsayılan Alt Başlık' },
              editable_props: { title: 'text', subtitle: 'textarea' },
            },
            {
              name: 'alert',
              icon: 'bell',
              default_props: { message: 'Mesaj' },
              editable_props: { message: 'text' },
            },
          ],
        };
      }
      return { data: { layout_data: { sections: [] } } };
    });

    vi.spyOn(ApiClient, 'post').mockImplementation(async (_url, body) => {
      const sections = body?.layout_data?.sections || [];
      let html = '';
      for (const sec of sections) {
        html += `<section class="builder-section" data-builder-section="${sec.id}">`;
        for (const row of (sec.rows || [])) {
          html += `<div class="builder-row" data-builder-row="${row.id}">`;
          for (const col of (row.columns || [])) {
            html += `<div class="builder-column" data-builder-col="${col.id}">`;
            for (const w of (col.widgets || [])) {
              html += `<div class="builder-widget-wrapper" data-widget-id="${w.id}" data-component="${w.component}">${w.component}</div>`;
            }
            html += `</div>`;
          }
          html += `</div>`;
        }
        html += `</section>`;
      }
      return { data: { html } };
    });
  });

  afterEach(() => {
    if (app?.dragDrop) {
      app.dragDrop.destroy();
    }
    vi.restoreAllMocks();
  });

  it('auto-creates a section and column when dropping a widget onto an empty canvas', async () => {
    app = new PageBuilderApp();
    await new Promise((r) => setTimeout(r, 20));

    const dropEvent = new Event('drop', { bubbles: true, cancelable: true });
    dropEvent.dataTransfer = {
      getData: () => JSON.stringify({ type: 'component', component: 'hero' }),
    };

    const canvas = document.querySelector('#builder-canvas');
    canvas.dispatchEvent(dropEvent);
    await new Promise((r) => setTimeout(r, 20));

    expect(app.layoutData.sections.length).toBe(1);
    const widgets = app.layoutData.sections[0].rows[0].columns[0].widgets;
    expect(widgets.length).toBe(1);
    expect(widgets[0].component).toBe('hero');
    expect(widgets[0].visible).toBe(true);
  });

  it('toggles widget visibility and reflects hidden state on canvas and in SettingsPanel', async () => {
    app = new PageBuilderApp();
    await new Promise((r) => setTimeout(r, 20));

    app.layoutData = {
      sections: [
        {
          id: 'sec_1',
          visible: true,
          rows: [
            {
              id: 'row_1',
              columns: [
                {
                  id: 'col_1',
                  widgets: [
                    {
                      id: 'w_1',
                      component: 'hero',
                      visible: true,
                      props: { title: 'Test Başlık', visible: true },
                    },
                  ],
                },
              ],
            },
          ],
        },
      ],
    };
    await app.refreshCanvas();

    app.toggleWidgetVisibility('w_1');
    await new Promise((r) => setTimeout(r, 20));

    const widget = app.layoutData.sections[0].rows[0].columns[0].widgets[0];
    expect(widget.visible).toBe(false);
    expect(widget.props.visible).toBe(false);

    const widgetEl = document.querySelector('.builder-widget-wrapper[data-widget-id="w_1"]');
    expect(widgetEl.classList.contains('is-hidden-widget')).toBe(true);

    app.selectWidget('w_1');
    const visibleCheckbox = document.querySelector('#settings-container input[name="visible"]');
    expect(visibleCheckbox).not.toBeNull();
    expect(visibleCheckbox.checked).toBe(false);

    visibleCheckbox.checked = true;
    visibleCheckbox.dispatchEvent(new Event('change', { bubbles: true }));

    expect(widget.visible).toBe(true);
    expect(widget.props.visible).toBe(true);
  });

  it('reorders widgets across indices via stepWidget and moveWidget', async () => {
    app = new PageBuilderApp();
    await new Promise((r) => setTimeout(r, 20));

    app.layoutData = {
      sections: [
        {
          id: 'sec_1',
          rows: [
            {
              id: 'row_1',
              columns: [
                {
                  id: 'col_1',
                  widgets: [
                    { id: 'w_1', component: 'hero', visible: true, props: {} },
                    { id: 'w_2', component: 'alert', visible: true, props: {} },
                  ],
                },
              ],
            },
          ],
        },
      ],
    };

    app.stepWidget('w_1', 1);
    let widgets = app.layoutData.sections[0].rows[0].columns[0].widgets;
    expect(widgets[0].id).toBe('w_2');
    expect(widgets[1].id).toBe('w_1');

    app.moveWidget('w_1', 'col_1', 'w_2');
    widgets = app.layoutData.sections[0].rows[0].columns[0].widgets;
    expect(widgets[0].id).toBe('w_1');
    expect(widgets[1].id).toBe('w_2');
  });

  it('updates live forum widget DOM texts in-place without destroying original component structure', () => {
    document.body.innerHTML = `
      <div data-shell-widget="w_hero_1" data-component="hero">
        <section class="hero-card hero-card--member">
          <span class="hero-card__eyebrow">ESKİ ROZET</span>
          <h1 class="hero-card__title">Eski Başlık</h1>
          <p class="hero-card__subtitle">Eski Açıklama</p>
          <div class="hero-card__actions">
            <a href="/categories" class="btn btn--secondary"><span>Eski Buton</span></a>
          </div>
        </section>
      </div>
      <div data-shell-widget="w_cat_1" data-component="category-list">
        <div class="category-showcase">
          <section class="category-showcase__section">
            <div class="category-showcase__heading">
              <h2 class="category-showcase__title"><i class="fa-solid fa-comments category-showcase__title-icon"></i><span>Eski Topluluk</span></h2>
              <p class="category-showcase__description">Eski Topluluk Açıklama</p>
            </div>
          </section>
          <section class="category-showcase__section">
            <div class="category-showcase__heading">
              <h2 class="category-showcase__title"><i class="fa-solid fa-wand-magic-sparkles category-showcase__title-icon category-showcase__title-icon--anime"></i><span>Eski Anime</span></h2>
              <p class="category-showcase__description">Eski Anime Açıklama</p>
            </div>
          </section>
        </div>
      </div>
    `;

    const mockInspector = {
      renderWidgetPreviewHtml: () => '<div>Fallback</div>',
      buildElementToolbarHtml: () => '',
    };

    LiveDesignerCanvasSync.updateCanvasWidgetPreview(
      {
        id: 'w_hero_1',
        name: 'hero',
        props: {
          eyebrow: 'YENİ ROZET',
          title: 'Yeni Hero Başlığı',
          subtitle: 'Yeni Hero Açıklaması',
          cta_primary_text: 'Yeni Keşfet',
        },
      },
      mockInspector
    );

    expect(document.querySelector('[data-shell-widget="w_hero_1"] .hero-card')).not.toBeNull();
    expect(document.querySelector('.hero-card__eyebrow').textContent).toBe('YENİ ROZET');
    expect(document.querySelector('.hero-card__title').textContent).toBe('Yeni Hero Başlığı');
    expect(document.querySelector('.hero-card__subtitle').textContent).toBe('Yeni Hero Açıklaması');
    expect(document.querySelector('.hero-card__actions .btn span').textContent).toBe('Yeni Keşfet');

    LiveDesignerCanvasSync.updateCanvasWidgetPreview(
      {
        id: 'w_cat_1',
        name: 'category-list',
        props: {
          title: 'Yeni Topluluk Başlığı',
          subtitle: 'Yeni Topluluk Açıklaması',
          anime_title: 'Yeni Anime Başlığı',
          anime_description: 'Yeni Anime Açıklaması',
        },
      },
      mockInspector
    );

    const sections = document.querySelectorAll('.category-showcase__section');
    expect(sections[0].querySelector('.category-showcase__title span').textContent).toBe('Yeni Topluluk Başlığı');
    expect(sections[0].querySelector('.category-showcase__description').textContent).toBe('Yeni Topluluk Açıklaması');
    expect(sections[1].querySelector('.category-showcase__title span').textContent).toBe('Yeni Anime Başlığı');
    expect(sections[1].querySelector('.category-showcase__description').textContent).toBe('Yeni Anime Açıklaması');
  });
});
