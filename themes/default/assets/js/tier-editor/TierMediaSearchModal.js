export class TierMediaSearchModal {
  static escapeHtml(str) {
    if (!str) return '';
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
  }

  constructor(editor, onAddCallback) {
    this.editor = editor;
    this.onAddCallback = onAddCallback;
    this.searchDebounce = null;
  }

  setup() {
    const modal = document.querySelector('[data-media-search-modal]');
    const openBtn = this.editor.querySelector('[data-action="open-search-modal"]');
    if (!modal || !openBtn) return;

    const searchInput = modal.querySelector('[data-search-input]');
    const resultsContainer = modal.querySelector('[data-search-results]');
    const typeSelect = modal.querySelector('[data-search-type]');
    const providerSelect = modal.querySelector('[data-search-provider]');
    const closeBtn = modal.querySelector('[data-modal-close]');

    openBtn.addEventListener('click', () => {
      modal.style.display = 'flex';
      if (searchInput) searchInput.focus();
    });

    if (closeBtn) {
      closeBtn.addEventListener('click', () => {
        modal.style.display = 'none';
      });
    }

    const performSearch = () => {
      const query = searchInput ? searchInput.value.trim() : '';
      if (query.length < 2) return;

      const type = typeSelect ? typeSelect.value : 'anime';
      const provider = providerSelect ? providerSelect.value : '';

      resultsContainer.innerHTML = '<div style="padding: 1rem; text-align: center;"><i class="fa-solid fa-spinner fa-spin"></i></div>';

      const baseSearchUrl = modal.dataset.searchUrl || window.__appConfig?.api?.mediaSearch || '';
      if (!baseSearchUrl) return;
      const urlObj = new URL(baseSearchUrl, window.location.origin);
      urlObj.searchParams.set('q', query);
      urlObj.searchParams.set('type', type);
      if (provider) urlObj.searchParams.set('provider', provider);
      const url = urlObj.toString();

      fetch(url)
        .then((res) => res.json())
        .then((data) => {
          resultsContainer.innerHTML = '';
          const items = data.items || [];
          if (items.length === 0) {
            const emptyText = resultsContainer.dataset.noResults || resultsContainer.dataset.emptyText || '';
            resultsContainer.innerHTML = '<div style="padding: 1rem; text-align: center; color: var(--theme-text-muted);">' + TierMediaSearchModal.escapeHtml(emptyText) + '</div>';
            return;
          }

          items.forEach((item) => {
            const card = document.createElement('div');
            card.className = 'media-card';
            card.style.cursor = 'pointer';
            const titleStr = item.titleRomaji || item.title || '';
            const safeTitle = TierMediaSearchModal.escapeHtml(titleStr);
            const coverUrl = item.coverImage || '/themes/default/assets/images/placeholder-cover.jpg';
            const safeCover = TierMediaSearchModal.escapeHtml(encodeURI(coverUrl));
            card.innerHTML = `
              <div class="media-card__cover-wrap">
                <img src="${safeCover}" alt="${safeTitle}" class="media-card__cover" loading="lazy" />
              </div>
              <div class="media-card__content">
                <h4 class="media-card__title">${safeTitle}</h4>
                <button type="button" class="media-btn media-btn--primary media-btn--sm" style="margin-top:0.5rem;" aria-label="Add">+</button>
              </div>
            `;

            card.addEventListener('click', () => {
              this.importAndAddItem(item, modal);
            });

            resultsContainer.appendChild(card);
          });
        })
        .catch(() => {
          const errorText = resultsContainer.dataset.errorText || '';
          resultsContainer.innerHTML = '<div style="padding: 1rem; text-align: center; color: #f56565;">' + TierMediaSearchModal.escapeHtml(errorText) + '</div>';
        });
    };

    if (searchInput) {
      searchInput.addEventListener('input', () => {
        clearTimeout(this.searchDebounce);
        this.searchDebounce = setTimeout(performSearch, 400);
      });
    }

    if (typeSelect) typeSelect.addEventListener('change', performSearch);
    if (providerSelect) providerSelect.addEventListener('change', performSearch);
  }

  importAndAddItem(itemDTO, modal) {
    const importUrl = this.editor?.dataset?.importUrl || '';
    if (!importUrl) return;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    fetch(importUrl, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrfToken,
      },
      body: JSON.stringify({
        provider: itemDTO.provider,
        provider_item_id: itemDTO.providerItemId,
        type: itemDTO.type,
      }),
    })
      .then((res) => res.json())
      .then((data) => {
        if (data.success && data.item) {
          if (this.onAddCallback) {
            this.onAddCallback(data.item);
          }
          if (modal) modal.style.display = 'none';
          if (typeof Swal !== 'undefined') {
            const addedText = this.editor?.dataset?.addedToPoolText || '';
            Swal.fire({
              toast: true,
              position: 'top-end',
              icon: 'success',
              title: addedText ? `${data.item.title} ${addedText}` : data.item.title,
              showConfirmButton: false,
              timer: 2000,
            });
          }
        }
      });
  }
}
