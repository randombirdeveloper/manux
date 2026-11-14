export const initSearchPage = (scope = document) => {
  const forms = scope.querySelectorAll('.search-form');
  forms.forEach((form) => {
    if (form.__searchInitialized) return;
    form.__searchInitialized = true;
    form.dataset.searchInitialized = 'true';

    const categorySelect = form.querySelector('#search-filter-category');
    const sortSelect = form.querySelector('#search-filter-sort');

    const handleFilterChange = () => {
      form.requestSubmit ? form.requestSubmit() : form.submit();
    };

    if (categorySelect) {
      categorySelect.addEventListener('change', handleFilterChange);
    }
    if (sortSelect) {
      sortSelect.addEventListener('change', handleFilterChange);
    }

    const filterToggle = form.querySelector('#search-filter-toggle');
    const advancedFilters = form.querySelector('#search-advanced-filters');
    if (filterToggle && advancedFilters) {
      filterToggle.addEventListener('click', () => {
        const isHidden = advancedFilters.hasAttribute('hidden');
        if (isHidden) {
          advancedFilters.removeAttribute('hidden');
          filterToggle.setAttribute('aria-expanded', 'true');
        } else {
          advancedFilters.setAttribute('hidden', '');
          filterToggle.setAttribute('aria-expanded', 'false');
        }
      });

      advancedFilters.querySelectorAll('.search-checkbox-label input[type="checkbox"]').forEach((checkbox) => {
        checkbox.addEventListener('change', () => {
          const parent = checkbox.closest('.search-checkbox-label');
          if (parent) {
            parent.classList.toggle('is-active', checkbox.checked);
          }
        });
      });
    }

    let isSubmitting = false;
    form.addEventListener('submit', (event) => {
      if (isSubmitting) {
        event.preventDefault();
        return;
      }
      isSubmitting = true;
      const submitBtn = form.querySelector('.search-form__submit');
      if (submitBtn) {
        submitBtn.setAttribute('aria-busy', 'true');
      }
    });
  });
};

document.addEventListener('DOMContentLoaded', () => {
  initSearchPage();
});

document.addEventListener('htmx:after:swap', (event) => {
  initSearchPage(event.target instanceof Element ? event.target : document);
});
