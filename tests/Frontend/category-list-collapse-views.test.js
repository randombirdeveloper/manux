import { describe, it, expect, beforeEach } from 'vitest';
import { initAppUiEvents, applyCategoryFilter } from '../../themes/default/assets/js/core/app-ui-events.js';
import { applyStoredStates } from '../../themes/default/assets/js/core/app-helpers.js';

describe('Category List Collapse & Single/Double Views', () => {
  beforeEach(() => {
    localStorage.clear();
    document.body.innerHTML = `
      <section class="panel category-section forum-card category-block" id="widget-cl_test">
        <div class="panel__header">
          <div class="panel__actions">
            <div class="view-mode-switcher" role="group" aria-label="Görünüm Modu">
              <button type="button" class="view-mode-btn view-mode-btn--active" data-category-view="double" data-target="#cat-body-test" aria-pressed="true" aria-label="Çift Sütun" title="Çift Sütun">
                <i class="fa-solid fa-table-columns"></i>
              </button>
              <button type="button" class="view-mode-btn" data-category-view="single" data-target="#cat-body-test" aria-pressed="false" aria-label="Tekli Görünüm" title="Tekli Görünüm">
                <i class="fa-solid fa-bars"></i>
              </button>
            </div>
            <button type="button" class="panel__collapse-btn" data-collapse-target="#cat-body-test" data-collapse-storage="collapse_panel_test" aria-expanded="true">
              <i class="fa-solid fa-chevron-up panel__collapse-icon"></i>
            </button>
          </div>
        </div>

        <div id="cat-body-test" class="category-groups p-4 md:p-6">
          <section class="category-group" data-category-group="community">
            <header class="category-group__header" data-group-header-toggle="true">
              <div class="category-group__header-left">
                <h3 class="category-group__title">Topluluk</h3>
                <p class="category-group__description">Genel sohbetler</p>
              </div>
              <div class="category-group__header-right">
                <span class="category-group__count badge">3 kategori</span>
                <button type="button" class="category-group__collapse-btn panel__collapse-btn w-9 h-9" data-collapse-target="#cat-body-test-community" data-collapse-storage="collapse_group_comm" aria-controls="cat-body-test-community" aria-expanded="true">
                  <i class="fa-solid fa-chevron-up panel__collapse-icon"></i>
                </button>
              </div>
            </header>
            <div id="cat-body-test-community" class="category-grid category-grid--cols-2 pt-4">
              <div class="category-card" data-href="/c/genel"><div class="category-card__inner"><h3 class="category-card__title">Genel</h3></div></div>
              <div class="category-card" data-href="/c/sohbet"><div class="category-card__inner"><h3 class="category-card__title">Sohbet</h3></div></div>
            </div>
          </section>

          <section class="category-group category-group--anime-titles" data-category-group="anime_titles">
            <header class="category-group__header" data-group-header-toggle="true">
              <div class="category-group__header-left">
                <h3 class="category-group__title">Anime & Manga</h3>
              </div>
              <div class="category-group__header-right">
                <span class="category-group__count badge">2 yapım</span>
                <button type="button" class="category-group__collapse-btn panel__collapse-btn w-9 h-9" data-collapse-target="#cat-body-test-anime" data-collapse-storage="collapse_group_anime" aria-controls="cat-body-test-anime" aria-expanded="true">
                  <i class="fa-solid fa-chevron-up panel__collapse-icon"></i>
                </button>
              </div>
            </header>
            <div id="cat-body-test-anime" class="category-grid category-grid--cols-2 pt-4">
              <div class="category-card category-card--anime" data-href="/c/naruto"><div class="category-card__inner"><h3 class="category-card__title">Naruto</h3></div></div>
            </div>
          </section>
        </div>
      </section>
    `;
    initAppUiEvents();
  });

  it('toggles collapse when category-group__collapse-btn is clicked and saves to localStorage', () => {
    const btn = document.querySelector('[data-collapse-storage="collapse_group_comm"]');
    const target = document.querySelector('#cat-body-test-community');
    const icon = btn.querySelector('.panel__collapse-icon');

    expect(target.hidden).toBeFalsy();
    expect(btn.getAttribute('aria-expanded')).toBe('true');

    btn.click();

    expect(target.hidden).toBe(true);
    expect(target.classList.contains('hidden')).toBe(true);
    expect(btn.getAttribute('aria-expanded')).toBe('false');
    expect(icon.classList.contains('rotate-180')).toBe(true);
    expect(localStorage.getItem('collapse_group_comm')).toBe('collapsed');

    btn.click();
    expect(target.hidden).toBe(false);
    expect(btn.getAttribute('aria-expanded')).toBe('true');
    expect(localStorage.getItem('collapse_group_comm')).toBe('expanded');
  });

  it('delegates collapse toggle when clicking empty area of category-group__header', () => {
    const header = document.querySelector('.category-group[data-category-group="community"] .category-group__header');
    const target = document.querySelector('#cat-body-test-community');
    const btn = header.querySelector('.category-group__collapse-btn');

    expect(target.hidden).toBeFalsy();

    header.click();

    expect(target.hidden).toBe(true);
    expect(btn.getAttribute('aria-expanded')).toBe('false');

    const badge = header.querySelector('.category-group__count');
    badge.click();
    expect(target.hidden).toBe(true);
  });

  it('restores collapsed state from localStorage using applyStoredStates', () => {
    localStorage.setItem('collapse_group_anime', 'collapsed');

    applyStoredStates(document);

    const animeTarget = document.querySelector('#cat-body-test-anime');
    const animeBtn = document.querySelector('[data-collapse-storage="collapse_group_anime"]');
    expect(animeTarget.hidden).toBe(true);
    expect(animeBtn.getAttribute('aria-expanded')).toBe('false');

    const commTarget = document.querySelector('#cat-body-test-community');
    expect(commTarget.hidden).toBeFalsy();
  });

  it('switches between single and double view without ever adding 3-column classes', () => {
    const doubleBtn = document.querySelector('[data-category-view="double"]');
    const singleBtn = document.querySelector('[data-category-view="single"]');
    const commGrid = document.querySelector('#cat-body-test-community');
    const animeGrid = document.querySelector('#cat-body-test-anime');

    expect(commGrid.classList.contains('category-grid--cols-2')).toBe(true);
    expect(animeGrid.classList.contains('category-grid--cols-2')).toBe(true);

    singleBtn.click();

    expect(commGrid.classList.contains('category-grid--cols-1')).toBe(true);
    expect(commGrid.classList.contains('category-grid--list')).toBe(true);
    expect(commGrid.classList.contains('category-grid--cols-2')).toBe(false);
    expect(commGrid.classList.contains('category-grid--cols-3')).toBe(false);

    expect(animeGrid.classList.contains('category-grid--cols-1')).toBe(true);
    expect(animeGrid.classList.contains('category-grid--cols-2')).toBe(false);
    expect(animeGrid.classList.contains('category-grid--cols-3')).toBe(false);

    expect(singleBtn.classList.contains('view-mode-btn--active')).toBe(true);
    expect(doubleBtn.classList.contains('view-mode-btn--active')).toBe(false);
    expect(localStorage.getItem('category_view_mode')).toBe('single');

    doubleBtn.click();

    expect(commGrid.classList.contains('category-grid--cols-2')).toBe(true);
    expect(commGrid.classList.contains('category-grid--cols-1')).toBe(false);
    expect(commGrid.classList.contains('category-grid--cols-3')).toBe(false);

    expect(animeGrid.classList.contains('category-grid--cols-2')).toBe(true);
    expect(animeGrid.classList.contains('category-grid--cols-1')).toBe(false);
    expect(animeGrid.classList.contains('category-grid--cols-3')).toBe(false);

    expect(localStorage.getItem('category_view_mode')).toBe('double');
  });

  it('restores category_view_mode from localStorage on page load', () => {
    localStorage.setItem('category_view_mode', 'single');

    applyStoredStates(document);

    const commGrid = document.querySelector('#cat-body-test-community');
    expect(commGrid.classList.contains('category-grid--cols-1')).toBe(true);
    expect(commGrid.classList.contains('category-grid--cols-2')).toBe(false);
  });

  it('applies --category-accent on .category-card[data-category-color] and color on .category-card__icon[data-category-color]', () => {
    const card = document.querySelector('#cat-body-test-community .category-card');
    card.setAttribute('data-category-color', '#ef4444');
    const icon = document.createElement('span');
    icon.className = 'category-card__icon';
    icon.setAttribute('data-category-color', '#3b82f6');
    card.appendChild(icon);

    applyStoredStates(document);

    expect(card.style.getPropertyValue('--category-accent')).toBe('#ef4444');
    expect(['#3b82f6', 'rgb(59, 130, 246)']).toContain(icon.style.getPropertyValue('color'));
  });
});

describe('Category Archive Filter & Search Toolbar', () => {
  beforeEach(() => {
    localStorage.clear();
    document.body.innerHTML = `
      <section class="panel category-section forum-card category-block" id="widget-archive-1" data-category-filter-root>
        <div class="category-archive-toolbar">
          <div class="category-archive-toolbar__inner">
            <div class="category-archive-search">
              <input type="search" id="categoryArchiveSearchInput-archive-1" data-category-filter-search class="category-archive-search__input" placeholder="Kategorilerde ara..." />
              <button type="button" id="categoryArchiveSearchClear-archive-1" data-category-filter-clear class="category-archive-search__clear" hidden aria-label="Temizle">X</button>
            </div>
            <div class="category-archive-filters" role="tablist">
              <button type="button" class="category-filter-pill category-filter-pill--active" data-cat-filter="all" aria-pressed="true">Tümü</button>
              <button type="button" class="category-filter-pill" data-cat-filter="community" aria-pressed="false">Topluluk</button>
              <button type="button" class="category-filter-pill" data-cat-filter="technology" aria-pressed="false">Teknoloji</button>
              <button type="button" class="category-filter-pill" data-cat-filter="anime" aria-pressed="false">Anime & Manga</button>
            </div>
          </div>
        </div>
        <div id="cat-body-archive-1" class="category-groups">
          <section class="category-group" data-category-group="community">
            <header class="category-group__header"><h3 class="category-group__title">Topluluk</h3></header>
            <div class="category-group__body">
              <div class="category-card"><h3 class="category-card__title">Genel Sohbet</h3><p class="category-card__desc">Gündelik muhabbetler</p></div>
              <div class="category-card"><h3 class="category-card__title">Kültür & Sanat</h3><p class="category-card__desc">Kitap ve sinema</p></div>
            </div>
          </section>
          <section class="category-group" data-category-group="technology">
            <header class="category-group__header"><h3 class="category-group__title">Teknoloji</h3></header>
            <div class="category-group__body">
              <div class="category-card"><h3 class="category-card__title">Yazılım Geliştirme</h3><p class="category-card__desc">Kodlama ve mimari</p></div>
              <div class="category-card"><h3 class="category-card__title">Donanım</h3><p class="category-card__desc">Sistem ve parçalar</p></div>
            </div>
          </section>
          <section class="category-group category-group--anime-titles" data-category-group="anime_titles">
            <header class="category-group__header"><h3 class="category-group__title">Anime Serileri</h3></header>
            <div class="category-group__body">
              <div class="category-card"><h3 class="category-card__title">One Piece</h3><p class="category-card__desc">Korsanlar dünyası</p></div>
            </div>
          </section>
          <div class="category-filter-empty" data-category-filter-empty hidden role="status" aria-live="polite">Eşleşen kategori bulunamadı.</div>
        </div>
      </section>

      <section class="panel category-section forum-card category-block" id="widget-archive-2" data-category-filter-root>
        <div class="category-archive-toolbar">
          <div class="category-archive-search">
            <input type="search" id="categoryArchiveSearchInput-archive-2" data-category-filter-search class="category-archive-search__input" />
            <button type="button" id="categoryArchiveSearchClear-archive-2" data-category-filter-clear class="category-archive-search__clear" hidden>X</button>
          </div>
          <div class="category-archive-filters">
            <button type="button" class="category-filter-pill category-filter-pill--active" data-cat-filter="all" aria-pressed="true">Tümü</button>
            <button type="button" class="category-filter-pill" data-cat-filter="community" aria-pressed="false">Topluluk</button>
          </div>
        </div>
        <div id="cat-body-archive-2" class="category-groups">
          <section class="category-group" data-category-group="community">
            <div class="category-card"><h3 class="category-card__title">Widget 2 Topluluk</h3></div>
          </section>
          <section class="category-group" data-category-group="technology">
            <div class="category-card"><h3 class="category-card__title">Widget 2 Teknoloji</h3></div>
          </section>
        </div>
      </section>
    `;
    initAppUiEvents();
  });

  it('shows only community groups and updates aria-pressed when Community filter is clicked', () => {
    const root = document.querySelector('#widget-archive-1');
    const commBtn = root.querySelector('[data-cat-filter="community"]');
    const allBtn = root.querySelector('[data-cat-filter="all"]');
    const commGroup = root.querySelector('[data-category-group="community"]');
    const techGroup = root.querySelector('[data-category-group="technology"]');
    const animeGroup = root.querySelector('[data-category-group="anime_titles"]');

    commBtn.click();

    expect(commBtn.classList.contains('category-filter-pill--active')).toBe(true);
    expect(commBtn.getAttribute('aria-pressed')).toBe('true');
    expect(allBtn.classList.contains('category-filter-pill--active')).toBe(false);
    expect(allBtn.getAttribute('aria-pressed')).toBe('false');

    expect(commGroup.hidden).toBe(false);
    expect(techGroup.hidden).toBe(true);
    expect(animeGroup.hidden).toBe(true);
  });

  it('shows only technology/gaming groups when Technology filter is clicked', () => {
    const root = document.querySelector('#widget-archive-1');
    const techBtn = root.querySelector('[data-cat-filter="technology"]');
    const commGroup = root.querySelector('[data-category-group="community"]');
    const techGroup = root.querySelector('[data-category-group="technology"]');
    const animeGroup = root.querySelector('[data-category-group="anime_titles"]');

    techBtn.click();

    expect(techBtn.getAttribute('aria-pressed')).toBe('true');
    expect(commGroup.hidden).toBe(true);
    expect(techGroup.hidden).toBe(false);
    expect(animeGroup.hidden).toBe(true);
  });

  it('shows only anime groups when Anime & Manga filter is clicked', () => {
    const root = document.querySelector('#widget-archive-1');
    const animeBtn = root.querySelector('[data-cat-filter="anime"]');
    const commGroup = root.querySelector('[data-category-group="community"]');
    const techGroup = root.querySelector('[data-category-group="technology"]');
    const animeGroup = root.querySelector('[data-category-group="anime_titles"]');

    animeBtn.click();

    expect(animeBtn.getAttribute('aria-pressed')).toBe('true');
    expect(commGroup.hidden).toBe(true);
    expect(techGroup.hidden).toBe(true);
    expect(animeGroup.hidden).toBe(false);
  });

  it('restores all groups when "Tümü" filter is clicked', () => {
    const root = document.querySelector('#widget-archive-1');
    const animeBtn = root.querySelector('[data-cat-filter="anime"]');
    const allBtn = root.querySelector('[data-cat-filter="all"]');
    const commGroup = root.querySelector('[data-category-group="community"]');
    const techGroup = root.querySelector('[data-category-group="technology"]');
    const animeGroup = root.querySelector('[data-category-group="anime_titles"]');

    animeBtn.click();
    expect(commGroup.hidden).toBe(true);

    allBtn.click();
    expect(allBtn.getAttribute('aria-pressed')).toBe('true');
    expect(animeBtn.getAttribute('aria-pressed')).toBe('false');
    expect(commGroup.hidden).toBe(false);
    expect(techGroup.hidden).toBe(false);
    expect(animeGroup.hidden).toBe(false);
  });

  it('filters cards by search input and shows/hides clear button', () => {
    const root = document.querySelector('#widget-archive-1');
    const input = root.querySelector('#categoryArchiveSearchInput-archive-1');
    const clearBtn = root.querySelector('#categoryArchiveSearchClear-archive-1');
    const commGroup = root.querySelector('[data-category-group="community"]');
    const techGroup = root.querySelector('[data-category-group="technology"]');
    const animeGroup = root.querySelector('[data-category-group="anime_titles"]');
    const codingCard = techGroup.querySelectorAll('.category-card')[0];
    const hardwareCard = techGroup.querySelectorAll('.category-card')[1];

    expect(clearBtn.hidden).toBe(true);

    input.value = 'kodlama';
    input.dispatchEvent(new Event('input', { bubbles: true }));

    expect(clearBtn.hidden).toBe(false);
    expect(techGroup.hidden).toBe(false);
    expect(codingCard.hidden).toBe(false);
    expect(hardwareCard.hidden).toBe(true);
    expect(commGroup.hidden).toBe(true);
    expect(animeGroup.hidden).toBe(true);
  });

  it('combines category filter and search query', () => {
    const root = document.querySelector('#widget-archive-1');
    const commBtn = root.querySelector('[data-cat-filter="community"]');
    const input = root.querySelector('#categoryArchiveSearchInput-archive-1');
    const commGroup = root.querySelector('[data-category-group="community"]');
    const cards = commGroup.querySelectorAll('.category-card');

    commBtn.click();
    input.value = 'sinema';
    input.dispatchEvent(new Event('input', { bubbles: true }));

    expect(commGroup.hidden).toBe(false);
    expect(cards[0].hidden).toBe(true);
    expect(cards[1].hidden).toBe(false);
  });

  it('clears search when clear button is clicked', () => {
    const root = document.querySelector('#widget-archive-1');
    const input = root.querySelector('#categoryArchiveSearchInput-archive-1');
    const clearBtn = root.querySelector('#categoryArchiveSearchClear-archive-1');
    const commGroup = root.querySelector('[data-category-group="community"]');

    input.value = 'kodlama';
    input.dispatchEvent(new Event('input', { bubbles: true }));
    expect(clearBtn.hidden).toBe(false);
    expect(commGroup.hidden).toBe(true);

    clearBtn.click();
    expect(input.value).toBe('');
    expect(clearBtn.hidden).toBe(true);
    expect(commGroup.hidden).toBe(false);
  });

  it('clears search when Escape key is pressed in search input', () => {
    const root = document.querySelector('#widget-archive-1');
    const input = root.querySelector('#categoryArchiveSearchInput-archive-1');
    const commGroup = root.querySelector('[data-category-group="community"]');

    input.value = 'kodlama';
    input.dispatchEvent(new Event('input', { bubbles: true }));
    expect(commGroup.hidden).toBe(true);

    input.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
    expect(input.value).toBe('');
    expect(commGroup.hidden).toBe(false);
  });

  it('isolates filtering between two separate widgets on the same page', () => {
    const root1 = document.querySelector('#widget-archive-1');
    const root2 = document.querySelector('#widget-archive-2');

    const input2 = root2.querySelector('#categoryArchiveSearchInput-archive-2');
    const commGroup1 = root1.querySelector('[data-category-group="community"]');
    const techGroup1 = root1.querySelector('[data-category-group="technology"]');
    const commGroup2 = root2.querySelector('[data-category-group="community"]');
    const techGroup2 = root2.querySelector('[data-category-group="technology"]');

    input2.value = 'Widget 2 Topluluk';
    input2.dispatchEvent(new Event('input', { bubbles: true }));

    expect(commGroup2.hidden).toBe(false);
    expect(techGroup2.hidden).toBe(true);

    expect(commGroup1.hidden).toBe(false);
    expect(techGroup1.hidden).toBe(false);

    const commBtn1 = root1.querySelector('[data-cat-filter="community"]');
    commBtn1.click();

    expect(techGroup1.hidden).toBe(true);

    expect(commGroup2.hidden).toBe(false);
  });

  it('displays accessible empty state message when no categories match and hides when matches exist', () => {
    const root = document.querySelector('#widget-archive-1');
    const input = root.querySelector('#categoryArchiveSearchInput-archive-1');
    const emptyEl = root.querySelector('[data-category-filter-empty]');

    expect(emptyEl.hidden).toBe(true);

    input.value = 'bulunmayan_kategori_xyz';
    input.dispatchEvent(new Event('input', { bubbles: true }));

    expect(emptyEl.hidden).toBe(false);

    input.value = '';
    input.dispatchEvent(new Event('input', { bubbles: true }));

    expect(emptyEl.hidden).toBe(true);
  });

  it('is idempotent on repeated init calls without creating duplicate event handlers', () => {
    initAppUiEvents();
    initAppUiEvents();

    const root = document.querySelector('#widget-archive-1');
    const commBtn = root.querySelector('[data-cat-filter="community"]');
    const techGroup = root.querySelector('[data-category-group="technology"]');

    commBtn.click();
    expect(techGroup.hidden).toBe(true);
  });
});
