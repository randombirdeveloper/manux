import { renderSkeleton, renderEmpty, renderResults, updateSelectedItem } from './spotlight/SpotlightRenderer.js';
import { fetchSpotlightItems } from './spotlight/SpotlightSearchApi.js';
import { handleKeyDown } from './spotlight/SpotlightKeyNavigator.js';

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

  const setSelectedIndex = (index) => {
    selectedIndex = updateSelectedItem(resultsContainer, index);
  };

  const filterAndRenderResults = (query) => {
    let filtered = currentItems;
    if (activeFilter !== 'all') {
      filtered = currentItems.filter((item) => item.type === activeFilter);
    }

    if (filtered.length === 0) {
      renderEmpty(resultsContainer, backdrop);
      selectedIndex = -1;
      return;
    }

    selectedIndex = 0;
    renderResults(resultsContainer, filtered, query, (idx) => {
      setSelectedIndex(idx);
    });
  };

  const performSearch = async (query) => {
    if (abortController) {
      abortController.abort();
    }
    abortController = new AbortController();

    try {
      currentItems = await fetchSpotlightItems(query, backdrop, abortController.signal);
      if (currentItems.length === 0) {
        renderEmpty(resultsContainer, backdrop);
        return;
      }
      filterAndRenderResults(query);
    } catch (err) {
      if (err.name !== 'AbortError') {
        renderEmpty(resultsContainer, backdrop);
      }
    }
  };

  const openModal = () => {
    if (!getElements()) return;
    backdrop.hidden = false;
    requestAnimationFrame(() => {
      backdrop.classList.add('is-open');
      input.value = '';
      selectedIndex = -1;
      currentItems = [];
      renderSkeleton(resultsContainer);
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

  let isKeydownBound = false;

  const initEvents = () => {
    if (!getElements()) return;

    if (!isKeydownBound) {
      isKeydownBound = true;
      document.addEventListener('keydown', (e) => {
        getElements();
        handleKeyDown(
          e,
          { backdrop, resultsContainer, selectedIndex },
          { closeModal, openModal, setSelectedIndex }
        );
      });
    }

    if (backdrop.dataset.spotlightBound !== '1') {
      backdrop.dataset.spotlightBound = '1';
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
        renderSkeleton(resultsContainer);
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
    }

    document.querySelectorAll('[data-action="open-spotlight"]').forEach((trigger) => {
      if (trigger.dataset.spotlightTriggerBound === '1') return;
      trigger.dataset.spotlightTriggerBound = '1';
      trigger.addEventListener('click', (e) => {
        e.preventDefault();
        openModal();
      });
      if (trigger.tagName === 'INPUT') {
        trigger.addEventListener('focus', (e) => {
          e.preventDefault();
          trigger.blur();
          openModal();
        });
      }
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

  document.addEventListener('htmx:after:swap', () => {
    initEvents();
  });
})();
