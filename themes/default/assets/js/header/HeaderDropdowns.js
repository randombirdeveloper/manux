export class HeaderDropdowns {
  static closeAllDropdowns() {
    document.querySelectorAll('.dropdown.is-active, .dropdown-menu.show').forEach((dd) => {
      if (dd.classList.contains('dropdown')) {
        dd.classList.remove('is-active');
      }
      if (dd.classList.contains('dropdown-menu')) {
        dd.classList.remove('show');
      }
      const m = dd.querySelector ? dd.querySelector('.dropdown-menu') : null;
      if (m) m.classList.remove('show');
      const t = dd.querySelector ? dd.querySelector('.dropdown-toggle') : null;
      if (t) t.setAttribute('aria-expanded', 'false');
    });
    document.querySelectorAll('.dropdown-toggle[aria-expanded="true"], [data-dropdown-toggle][aria-expanded="true"]').forEach((t) => {
      t.setAttribute('aria-expanded', 'false');
    });
  }

  static setup(root) {
    const dropdownToggles = (root || document).querySelectorAll('.dropdown-toggle, [data-dropdown-toggle]');
    dropdownToggles.forEach((toggle) => {
      if (toggle.__headerBound) return;
      toggle.__headerBound = true;
      toggle.dataset.headerBound = 'true';

      toggle.addEventListener('click', (e) => {
        e.stopPropagation();
        const parent = toggle.closest('.dropdown');
        if (!parent) return;
        const isExpanded = parent.classList.contains('is-active');
        HeaderDropdowns.closeAllDropdowns();
        if (!isExpanded) {
          parent.classList.add('is-active');
          const menuEl = parent.querySelector('.dropdown-menu');
          if (menuEl) menuEl.classList.add('show');
          toggle.setAttribute('aria-expanded', 'true');
        }
      });
    });
  }
}
