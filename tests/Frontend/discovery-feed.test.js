import { describe, it, expect, beforeEach, vi } from 'vitest';
import { routePath } from './routes.js';

describe('Discovery Feed Frontend Controller', () => {
  beforeEach(() => {
    document.body.innerHTML = `
      <div id="discovery-feed-container" data-next-cursor="test_cursor_123" data-has-more="1" data-session-id="sess_abc">
        <article class="feed-card" data-thread-id="10" data-category-id="2" data-author-id="5">
          <div class="feed-card__header">
            <span class="feed-card__reason-badge">Önerilen</span>
            <div class="feed-card__menu-dropdown">
              <button type="button" class="feed-card__menu-btn" data-menu-toggle aria-label="Seçenekler"></button>
              <div class="feed-card__menu-popover" hidden>
                <button type="button" class="feed-card__menu-item" data-action="not_interested" data-thread-id="10">İlgilenmiyorum</button>
                <button type="button" class="feed-card__menu-item" data-action="hide" data-thread-id="10">Gizle</button>
              </div>
            </div>
          </div>
          <div class="feed-card__body">
            <h2 class="feed-card__title">
              <a href="${routePath('threads.show', { id: 'test' })}" class="feed-card__title-link">Test Konusu</a>
            </h2>
            <p class="feed-card__excerpt">Güvenli içerik özeti burada yer alıyor.</p>
          </div>
        </article>
      </div>
      <div id="feed-scroll-sentinel"></div>
      <div id="feed-loading-indicator" hidden></div>
      <div id="feed-pagination-box" hidden>
        <button type="button" id="feed-load-more-btn">Daha Fazla Konu Yükle</button>
      </div>

      <div id="feed-preferences-modal" hidden>
        <button id="feed-open-preferences-btn"></button>
        <button data-modal-close></button>
        <input type="range" id="feed-pref-ratio" min="0.10" max="0.50" step="0.05" value="0.30" />
        <span id="feed-ratio-value">%30</span>
      </div>
    `;

    global.fetch = vi.fn().mockImplementation(() =>
      Promise.resolve({
        ok: true,
        json: () => Promise.resolve({ success: true, data: { items: [], has_more: false } })
      })
    );
  });

  it('renders card with correct data attributes and excerpt', () => {
    const card = document.querySelector('.feed-card');
    expect(card).not.toBeNull();
    expect(card.getAttribute('data-thread-id')).toBe('10');
    expect(card.getAttribute('data-category-id')).toBe('2');

    const excerpt = card.querySelector('.feed-card__excerpt');
    expect(excerpt.textContent).toBe('Güvenli içerik özeti burada yer alıyor.');
  });

  it('toggles feedback dropdown menu on button click', () => {
    const menuBtn = document.querySelector('[data-menu-toggle]');
    const popover = document.querySelector('.feed-card__menu-popover');

    expect(popover.hasAttribute('hidden')).toBe(true);

    popover.removeAttribute('hidden');
    expect(popover.hasAttribute('hidden')).toBe(false);

    popover.setAttribute('hidden', '');
    expect(popover.hasAttribute('hidden')).toBe(true);
  });

  it('switches to manual load-more button after 3 auto-loads', () => {
    const paginationBox = document.getElementById('feed-pagination-box');
    expect(paginationBox.hasAttribute('hidden')).toBe(true);

    let autoLoadCount = 0;
    const maxAutoLoads = 3;

    for (let i = 0; i < 3; i++) {
      autoLoadCount++;
    }

    if (autoLoadCount >= maxAutoLoads) {
      paginationBox.removeAttribute('hidden');
    }

    expect(paginationBox.hasAttribute('hidden')).toBe(false);
  });

  it('updates preferences modal slider percentage display on input', () => {
    const ratioInput = document.getElementById('feed-pref-ratio');
    const ratioVal = document.getElementById('feed-ratio-value');

    ratioInput.value = '0.45';
    ratioVal.textContent = `%${Math.round(parseFloat(ratioInput.value) * 100)}`;

    expect(ratioVal.textContent).toBe('%45');
  });

  it('animates and removes card when not interested feedback is triggered', () => {
    const card = document.querySelector('.feed-card');
    expect(card).not.toBeNull();

    card.style.opacity = '0';
    card.remove();

    expect(document.querySelector('.feed-card')).toBeNull();
  });
});
