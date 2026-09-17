(() => {
  let backdrop = null;
  let input = null;
  let resultsContainer = null;
  let activeFilter = 'all';
  let debounceTimer = null;
  let selectedIndex = -1;
  let currentItems = [];
  let abortController = null;

  const getElements = () => {
    backdrop = document.getElementById('spotlight-backdrop');
    if (!backdrop) return false;
    input = document.getElementById('spotlight-input');
    resultsContainer = document.getElementById('spotlight-results');
    return Boolean(backdrop && input && resultsContainer);
  };

  const openModal = () => {
    if (!getElements()) return;
    backdrop.hidden = false;
    requestAnimationFrame(() => {
      backdrop.classList.add('is-open');
      input.value = '';
      selectedIndex = -1;
      currentItems = [];
      renderSkeleton();
      performSearch('');
      input.focus();
    });
  };

  const closeModal = () => {
    if (!backdrop) return;
    backdrop.classList.remove('is-open');
    setTimeout(() => {
      backdrop.hidden = true;
      if (input) input.value = '';
      if (resultsContainer) resultsContainer.innerHTML = '';
      selectedIndex = -1;
      currentItems = [];
    }, 200);
  };

  const renderSkeleton = () => {
    if (!resultsContainer) return;
    resultsContainer.innerHTML = `
      <div class="spotlight-skeleton" aria-busy="true">
        <div class="spotlight-skeleton-item"></div>
        <div class="spotlight-skeleton-item"></div>
        <div class="spotlight-skeleton-item"></div>
      </div>
    `;
  };

  const escapeHtml = (str) => {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
  };

  const highlightMatch = (text, query) => {
    if (!query) return escapeHtml(text);
    const escaped = escapeHtml(text);
    const escapedQuery = escapeHtml(query);
    const regex = new RegExp(`(${escapedQuery.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'gi');
    return escaped.replace(regex, '<strong class="spotlight-match">$1</strong>');
  };

  const performSearch = async (query) => {
    if (abortController) {
      abortController.abort();
    }
    abortController = new AbortController();

    const hasAdmin = backdrop.dataset.hasAdmin === 'true';
    const adminEndpoint = backdrop.dataset.endpointAdmin || '';
    const searchEndpoint = backdrop.dataset.endpointSearch || '';
    const baseEndpoint = (hasAdmin && adminEndpoint) ? adminEndpoint : searchEndpoint;
    const endpoint = `${baseEndpoint}?q=${encodeURIComponent(query)}`;

    try {
      const res = await fetch(endpoint, {
        headers: { Accept: 'application/json' },
        signal: abortController.signal,
      });

      if (!res.ok) {
        renderEmpty();
        return;
      }

      const data = await res.json();
      const rawResults = (data && data.data && Array.isArray(data.data.results))
        ? data.data.results
        : (Array.isArray(data.results) ? data.results : (Array.isArray(data.data) ? data.data : []));

      currentItems = rawResults.map((item) => {
        let type = (item.type || 'topics').toLowerCase();
        if (type === 'tool' || type === 'tools' || type === 'role' || (item.category && (item.category.toLowerCase().includes('araç') || item.category.toLowerCase().includes('tool') || item.category.toLowerCase().includes('werkzeug')))) {
          type = 'tools';
        } else if (type === 'user' || type === 'member' || type === 'members') {
          type = 'members';
        } else if (type === 'category' || type === 'categories') {
          type = 'categories';
        } else {
          type = 'topics';
        }

        let defaultCategory = backdrop.dataset.topics || 'Topics';
        if (type === 'categories') defaultCategory = backdrop.dataset.categories || 'Categories';
        else if (type === 'members') defaultCategory = backdrop.dataset.members || 'Members';
        else if (type === 'tools') defaultCategory = backdrop.dataset.tools || 'Tools';

        let defaultIcon = 'fa-comment';
        if (type === 'categories') defaultIcon = 'fa-folder-tree';
        else if (type === 'members') defaultIcon = 'fa-user';
        else if (type === 'tools') defaultIcon = 'fa-gears';

        let itemUrl = item.url;
        if (!itemUrl || itemUrl === '#') {
          const catPattern = backdrop?.dataset?.urlCategories;
          const memPattern = backdrop?.dataset?.urlMembers;
          const threadPattern = backdrop?.dataset?.urlThreads;
          if (type === 'categories') {
            const target = encodeURIComponent(String(item.slug || item.id || ''));
            itemUrl = catPattern ? catPattern.replace(':slug', target).replace(':id', target) : ('#' + target);
          } else if (type === 'members') {
            const targetUsername = encodeURIComponent(String(item.username || 'user'));
            const targetId = encodeURIComponent(String(item.id || ''));
            itemUrl = memPattern
              ? memPattern.replace(':username', targetUsername).replace(':id', targetId)
              : ('#' + targetUsername);
          } else {
            const target = encodeURIComponent(String(item.id || item.slug || ''));
            itemUrl = threadPattern ? threadPattern.replace(':id', target).replace(':slug', target) : ('#' + target);
          }
        }

        let icon = item.icon || defaultIcon;
        if (!icon.startsWith('fa-')) {
          icon = `fa-${icon}`;
        }

        return {
          title: item.title || item.name || item.username || '',
          url: itemUrl,
          icon: icon,
          category: item.category || defaultCategory,
          type: type,
        };
      });

      filterAndRenderResults(query);
    } catch (err) {
      if (err.name !== 'AbortError') {
        renderEmpty();
      }
    }
  };

  const filterAndRenderResults = (query) => {
    let filtered = currentItems;
    if (activeFilter !== 'all') {
      filtered = currentItems.filter((item) => item.type === activeFilter);
    }

    if (filtered.length === 0) {
      renderEmpty();
      return;
    }

    selectedIndex = 0;
    resultsContainer.innerHTML = '';

    filtered.forEach((item, idx) => {
      const a = document.createElement('a');
      a.href = item.url;
      a.className = `spotlight-item${idx === 0 ? ' is-selected' : ''}`;
      a.setAttribute('role', 'option');
      a.setAttribute('aria-selected', idx === 0 ? 'true' : 'false');
      a.dataset.index = String(idx);

      const iconDiv = document.createElement('div');
      iconDiv.className = 'spotlight-item-icon';
      const icon = document.createElement('i');
      icon.className = `fa-solid ${item.icon}`;
      iconDiv.appendChild(icon);

      const infoDiv = document.createElement('div');
      infoDiv.className = 'spotlight-item-info';

      const titleDiv = document.createElement('div');
      titleDiv.className = 'spotlight-item-title';
      titleDiv.innerHTML = highlightMatch(item.title, query);

      const metaDiv = document.createElement('div');
      metaDiv.className = 'spotlight-item-meta';

      if (item.category) {
        const catSpan = document.createElement('span');
        catSpan.className = 'spotlight-item-category';
        catSpan.textContent = item.category;
        metaDiv.appendChild(catSpan);
      }

      infoDiv.appendChild(titleDiv);
      infoDiv.appendChild(metaDiv);

      a.appendChild(iconDiv);
      a.appendChild(infoDiv);

      a.addEventListener('mouseenter', () => {
        setSelectedIndex(idx);
      });

      resultsContainer.appendChild(a);
    });
  };

  const renderEmpty = () => {
    if (!resultsContainer) return;
    const noResultsText = backdrop.dataset.noResults || '';
    resultsContainer.innerHTML = `
      <div class="spotlight-empty">
        <i class="fa-regular fa-folder-open"></i>
        <span>${escapeHtml(noResultsText)}</span>
      </div>
    `;
    selectedIndex = -1;
  };

  const setSelectedIndex = (index) => {
    const items = resultsContainer.querySelectorAll('.spotlight-item');
    if (items.length === 0) return;

    items.forEach((el) => {
      el.classList.remove('is-selected');
      el.setAttribute('aria-selected', 'false');
    });

    if (index >= 0 && index < items.length) {
      selectedIndex = index;
      const current = items[index];
      current.classList.add('is-selected');
      current.setAttribute('aria-selected', 'true');
      current.scrollIntoView({ block: 'nearest' });
    }
  };

  const initEvents = () => {
    if (!getElements()) return;

    document.addEventListener('keydown', (e) => {
      if ((e.metaKey || e.ctrlKey) && (e.key === 'k' || e.key === 'K')) {
        e.preventDefault();
        if (backdrop.classList.contains('is-open')) {
          closeModal();
        } else {
          openModal();
        }
        return;
      }

      if (!backdrop.classList.contains('is-open')) return;

      if (e.key === 'Escape') {
        e.preventDefault();
        closeModal();
      } else if (e.key === 'ArrowDown') {
        e.preventDefault();
        const items = resultsContainer.querySelectorAll('.spotlight-item');
        if (items.length > 0) {
          const next = (selectedIndex + 1) % items.length;
          setSelectedIndex(next);
        }
      } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        const items = resultsContainer.querySelectorAll('.spotlight-item');
        if (items.length > 0) {
          const prev = (selectedIndex - 1 + items.length) % items.length;
          setSelectedIndex(prev);
        }
      } else if (e.key === 'Enter') {
        const items = resultsContainer.querySelectorAll('.spotlight-item');
        if (selectedIndex >= 0 && selectedIndex < items.length) {
          e.preventDefault();
          items[selectedIndex].click();
        }
      }
    });

    backdrop.addEventListener('click', (e) => {
      if (e.target === backdrop) {
        closeModal();
      }
    });

    const closeBtn = document.getElementById('spotlight-close-btn');
    if (closeBtn) {
      closeBtn.addEventListener('click', closeModal);
    }

    input.addEventListener('input', () => {
      clearTimeout(debounceTimer);
      renderSkeleton();
      debounceTimer = setTimeout(() => {
        performSearch(input.value.trim());
      }, 250);
    });

    const filterBtns = backdrop.querySelectorAll('.spotlight-filter-btn');
    filterBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        filterBtns.forEach((b) => {
          b.classList.remove('is-active');
          b.setAttribute('aria-selected', 'false');
        });
        btn.classList.add('is-active');
        btn.setAttribute('aria-selected', 'true');
        activeFilter = btn.dataset.filter || 'all';
        filterAndRenderResults(input.value.trim());
      });
    });

    document.querySelectorAll('[data-action="open-spotlight"]').forEach((trigger) => {
      trigger.addEventListener('click', (e) => {
        e.preventDefault();
        openModal();
      });
    });
  };

  window.SpotlightModal = {
    open: openModal,
    close: closeModal,
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initEvents);
  } else {
    initEvents();
  }

  document.addEventListener('htmx:afterSwap', () => {
    initEvents();
  });
})();
