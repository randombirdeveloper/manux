export class ComponentCatalog {
  constructor(catalogContainer, componentsList = []) {
    this.container = catalogContainer;
    this.components = componentsList;
    this.render();
  }

  render() {
    if (!this.container) return;

    const headerDiv = document.createElement('div');
    headerDiv.className = 'catalog-header mb-4';

    const searchInput = document.createElement('input');
    searchInput.type = 'text';
    searchInput.className = 'input input--search';
    const lang = (document.documentElement.lang || 'tr').toLowerCase().slice(0, 2);
    searchInput.placeholder = this.container.dataset.searchPlaceholder || (lang === 'tr' ? 'Bileşen ara...' : (lang === 'de' ? 'Komponenten suchen...' : 'Search components...'));
    searchInput.id = 'catalog-search';
    headerDiv.appendChild(searchInput);

    const listDiv = document.createElement('div');
    listDiv.className = 'catalog-list flex flex--col gap--sm';

    this.components.forEach(comp => {
      const card = document.createElement('div');
      card.className = 'card card--hoverable p-3 flex items--center gap--md cursor-grab';
      card.setAttribute('draggable', 'true');
      card.dataset.dragType = 'widget';
      card.dataset.componentName = comp.name || '';

      const badge = document.createElement('div');
      badge.className = 'badge badge--primary p-2';
      badge.textContent = comp.category || '';

      const textContainer = document.createElement('div');
      const nameStrong = document.createElement('strong');
      nameStrong.className = 'text-sm block';
      nameStrong.textContent = comp.name || '';
      textContainer.appendChild(nameStrong);

      card.append(badge, textContainer);
      listDiv.appendChild(card);
    });

    this.container.replaceChildren(headerDiv, listDiv);

    let searchTimer = null;
    searchInput.addEventListener('input', (e) => {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(() => {
        const query = (e.target.value || '').toLowerCase();
        this.container.querySelectorAll('.catalog-list .card').forEach(card => {
          const name = (card.dataset.componentName || '').toLowerCase();
          if (name.includes(query)) {
            card.classList.remove('hidden');
          } else {
            card.classList.add('hidden');
          }
        });
      }, 300);
    });
  }
}
