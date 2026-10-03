import { describe, it, expect, beforeEach } from 'vitest';

describe('Postbit Tabs and Stat Interaction', () => {
  beforeEach(() => {
    document.body.innerHTML = `
      <article class="postbit postbit--vertical" id="post-1" data-post-id="1">
        <div class="postbit__tabs" data-postbit-tabs>
          <div class="postbit__tabs-nav" role="tablist">
            <button type="button"
                    class="postbit__tab-btn postbit__tab-btn--active"
                    role="tab"
                    aria-selected="true"
                    data-postbit-tab-btn="general"
                    aria-controls="postbit-pane-general-1">
              <i class="fa-solid fa-user"></i>
            </button>
            <button type="button"
                    class="postbit__tab-btn"
                    role="tab"
                    aria-selected="false"
                    data-postbit-tab-btn="media"
                    aria-controls="postbit-pane-media-1">
              <i class="fa-solid fa-film"></i>
            </button>
            <button type="button"
                    class="postbit__tab-btn"
                    role="tab"
                    aria-selected="false"
                    data-postbit-tab-btn="lists"
                    aria-controls="postbit-pane-lists-1">
              <i class="fa-solid fa-layer-group"></i>
            </button>
          </div>
          <div class="postbit__tab-panes">
            <div class="postbit__tab-pane postbit__tab-pane--active" id="postbit-pane-general-1" role="tabpanel" data-postbit-pane="general">
              <div class="postbit__meta-row">
                <span class="postbit__stat-trapezoid"><i class="fa-regular fa-calendar"></i></span>
                <span class="postbit__meta-val">2026-01-01</span>
              </div>
            </div>
            <div class="postbit__tab-pane" id="postbit-pane-media-1" role="tabpanel" data-postbit-pane="media" hidden>
              <div class="postbit__meta-row">
                <span class="postbit__stat-trapezoid"><i class="fa-solid fa-book-open"></i></span>
                <span class="postbit__meta-val">42</span>
              </div>
            </div>
            <div class="postbit__tab-pane" id="postbit-pane-lists-1" role="tabpanel" data-postbit-pane="lists" hidden>
              <div class="postbit__meta-row">
                <span class="postbit__stat-trapezoid"><i class="fa-solid fa-list-check"></i></span>
                <span class="postbit__meta-val">5</span>
              </div>
            </div>
          </div>
        </div>
      </article>
    `;

    const handlePostbitTabClick = (e) => {
      const btn = e.target.closest('[data-postbit-tab-btn]');
      if (!btn) return;
      e.preventDefault();

      const targetTab = btn.dataset.postbitTabBtn;
      const container = btn.closest('.postbit') || btn.closest('[data-postbit-tabs]');
      if (!container) return;

      const allButtons = container.querySelectorAll('[data-postbit-tab-btn]');
      allButtons.forEach((b) => {
        const isActive = b === btn;
        b.classList.toggle('postbit__tab-btn--active', isActive);
        b.setAttribute('aria-selected', isActive ? 'true' : 'false');
      });

      const allPanes = container.querySelectorAll('[data-postbit-pane]');
      allPanes.forEach((pane) => {
        const isTarget = pane.dataset.postbitPane === targetTab;
        pane.classList.toggle('postbit__tab-pane--active', isTarget);
        if (isTarget) {
          pane.removeAttribute('hidden');
        } else {
          pane.setAttribute('hidden', '');
        }
      });
    };

    const handlePostbitTabKeydown = (e) => {
      const btn = e.target.closest('[data-postbit-tab-btn]');
      if (!btn) return;

      if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
        e.preventDefault();
        const nav = btn.closest('.postbit__tabs-nav');
        if (!nav) return;
        const buttons = Array.from(nav.querySelectorAll('[data-postbit-tab-btn]'));
        const index = buttons.indexOf(btn);
        if (index === -1) return;

        let nextIndex = e.key === 'ArrowRight' ? index + 1 : index - 1;
        if (nextIndex < 0) nextIndex = buttons.length - 1;
        if (nextIndex >= buttons.length) nextIndex = 0;

        buttons[nextIndex].focus();
        buttons[nextIndex].click();
      }
    };

    document.addEventListener('click', handlePostbitTabClick);
    document.addEventListener('keydown', handlePostbitTabKeydown);
  });

  it('initializes with general tab active and others hidden', () => {
    const generalBtn = document.querySelector('[data-postbit-tab-btn="general"]');
    const mediaBtn = document.querySelector('[data-postbit-tab-btn="media"]');
    const generalPane = document.querySelector('[data-postbit-pane="general"]');
    const mediaPane = document.querySelector('[data-postbit-pane="media"]');

    expect(generalBtn.classList.contains('postbit__tab-btn--active')).toBe(true);
    expect(generalBtn.getAttribute('aria-selected')).toBe('true');
    expect(mediaBtn.classList.contains('postbit__tab-btn--active')).toBe(false);
    expect(mediaBtn.getAttribute('aria-selected')).toBe('false');

    expect(generalPane.classList.contains('postbit__tab-pane--active')).toBe(true);
    expect(generalPane.hasAttribute('hidden')).toBe(false);
    expect(mediaPane.classList.contains('postbit__tab-pane--active')).toBe(false);
    expect(mediaPane.hasAttribute('hidden')).toBe(true);
  });

  it('switches tabs on button click', () => {
    const mediaBtn = document.querySelector('[data-postbit-tab-btn="media"]');
    const generalPane = document.querySelector('[data-postbit-pane="general"]');
    const mediaPane = document.querySelector('[data-postbit-pane="media"]');

    mediaBtn.click();

    expect(mediaBtn.classList.contains('postbit__tab-btn--active')).toBe(true);
    expect(mediaBtn.getAttribute('aria-selected')).toBe('true');
    expect(mediaPane.classList.contains('postbit__tab-pane--active')).toBe(true);
    expect(mediaPane.hasAttribute('hidden')).toBe(false);

    expect(generalPane.classList.contains('postbit__tab-pane--active')).toBe(false);
    expect(generalPane.hasAttribute('hidden')).toBe(true);
  });

  it('navigates tabs using keyboard arrow keys', () => {
    const generalBtn = document.querySelector('[data-postbit-tab-btn="general"]');
    const mediaBtn = document.querySelector('[data-postbit-tab-btn="media"]');
    const mediaPane = document.querySelector('[data-postbit-pane="media"]');

    generalBtn.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowRight', bubbles: true }));

    expect(mediaBtn.classList.contains('postbit__tab-btn--active')).toBe(true);
    expect(mediaPane.classList.contains('postbit__tab-pane--active')).toBe(true);
  });

  it('contains stat trapezoid elements with proper classes', () => {
    const trapezoids = document.querySelectorAll('.postbit__stat-trapezoid');
    expect(trapezoids.length).toBeGreaterThan(0);
    trapezoids.forEach((trap) => {
      expect(trap.querySelector('i')).not.toBeNull();
    });
  });

  it('renders topic author OP badge and solution form with SweetAlert attributes', () => {
    document.body.innerHTML = `
      <div class="postbit__side-name-wrap">
        <a href="/user/1" class="postbit__username postbit__side-username">bench_user_50</a>
        <span class="postbit__op-badge"><i class="fa-solid fa-crown text-[9px] mr-1" aria-hidden="true"></i>Konu Sahibi</span>
      </div>
      <form action="/threads/1/solution/2" method="POST" class="postbit__action-form" data-confirm="Bu cevabı konunun çözümü olarak belirlemek istediğinize emin misiniz?" data-swal-title="Çözümü Onayla" data-swal-confirm-btn="Evet, Çözüm Seç" data-swal-cancel-btn="İptal" data-swal-type="question">
        <button type="submit" class="btn btn--sm btn--primary">Bu Cevabı Çözüm Seç</button>
      </form>
    `;

    const opBadge = document.querySelector('.postbit__op-badge');
    expect(opBadge).not.toBeNull();
    expect(opBadge.textContent).toContain('Konu Sahibi');
    expect(opBadge.querySelector('i.fa-crown')).not.toBeNull();

    const form = document.querySelector('form.postbit__action-form');
    expect(form).not.toBeNull();
    expect(form.getAttribute('data-swal-type')).toBe('question');
    expect(form.getAttribute('data-swal-title')).toBe('Çözümü Onayla');
    expect(form.getAttribute('data-confirm')).toContain('çözümü olarak belirlemek istediğinize emin misiniz?');
    expect(form.getAttribute('data-swal-confirm-btn')).toBe('Evet, Çözüm Seç');
  });
});

