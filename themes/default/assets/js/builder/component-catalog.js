export class ComponentCatalog {
  constructor(catalogContainer, componentsList = []) {
    this.container = catalogContainer;
    this.components = componentsList;
    this.render();
  }

  render() {
    if (!this.container) return;

    let html = `
      <div class="catalog-header mb-4">
        <input type="text" class="input input--search" placeholder="Search components..." id="catalog-search" />
      </div>
      <div class="catalog-list flex flex--col gap--sm">
    `;

    this.components.forEach(comp => {
      html += `
        <div class="card card--hoverable p-3 flex items--center gap--md cursor-grab" 
             draggable="true" 
             data-drag-type="widget" 
             data-component-name="${comp.name}">
          <div class="badge badge--primary p-2">${comp.category}</div>
          <div>
            <strong class="text-sm block">${comp.name}</strong>
          </div>
        </div>
      `;
    });

    html += `</div>`;
    this.container.innerHTML = html;

    const searchInput = this.container.querySelector('#catalog-search');
    if (searchInput) {
      searchInput.addEventListener('input', (e) => {
        const query = e.target.value.toLowerCase();
        this.container.querySelectorAll('.catalog-list .card').forEach(card => {
          const name = card.dataset.componentName.toLowerCase();
          card.style.display = name.includes(query) ? 'flex' : 'none';
        });
      });
    }
  }
}
