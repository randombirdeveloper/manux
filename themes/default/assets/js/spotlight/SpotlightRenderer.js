import { escapeHtml, highlightMatch } from './SpotlightItemNormalizer.js';

export function renderSkeleton(resultsContainer) {
  if (!resultsContainer) return;
  resultsContainer.innerHTML = `
    <div class="spotlight-skeleton" aria-busy="true">
      <div class="spotlight-skeleton-item"></div>
      <div class="spotlight-skeleton-item"></div>
      <div class="spotlight-skeleton-item"></div>
    </div>
  `;
}

export function renderEmpty(resultsContainer, backdrop) {
  if (!resultsContainer) return;
  const noResultsText = backdrop?.dataset?.noResults || '';
  resultsContainer.innerHTML = `
    <div class="spotlight-empty">
      <i class="fa-regular fa-folder-open"></i>
      <span>${escapeHtml(noResultsText)}</span>
    </div>
  `;
}

export function renderResults(resultsContainer, filtered, query, onSelect) {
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
      if (typeof onSelect === 'function') {
        onSelect(idx);
      }
    });

    resultsContainer.appendChild(a);
  });
}

export function updateSelectedItem(resultsContainer, index) {
  const items = resultsContainer.querySelectorAll('.spotlight-item');
  if (items.length === 0) return -1;

  items.forEach((el) => {
    el.classList.remove('is-selected');
    el.setAttribute('aria-selected', 'false');
  });

  if (index >= 0 && index < items.length) {
    const current = items[index];
    current.classList.add('is-selected');
    current.setAttribute('aria-selected', 'true');
    current.scrollIntoView({ block: 'nearest' });
    return index;
  }
  return -1;
}
