export class HeaderMobileMenu {
  static setup(root) {
    const btn = root.querySelector ? root.querySelector('#mobile-menu-toggle') : document.getElementById('mobile-menu-toggle');
    const menu = root.querySelector ? root.querySelector('#mobile-nav-menu') : document.getElementById('mobile-nav-menu');

    if (btn && menu && !btn.__headerBound) {
      btn.__headerBound = true;
      btn.dataset.headerBound = 'true';
      const focusableSelectors = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

      const openMenu = () => {
        menu.classList.remove('hidden');
        btn.setAttribute('aria-expanded', 'true');
        document.body.classList.add('menu-open');
        const focusable = menu.querySelectorAll(focusableSelectors);
        if (focusable.length > 0) {
          focusable[0].focus();
        }
      };

      const closeMenu = () => {
        if (!menu.classList.contains('hidden')) {
          menu.classList.add('hidden');
          btn.setAttribute('aria-expanded', 'false');
          document.body.classList.remove('menu-open');
          btn.focus();
        }
      };

      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        if (menu.classList.contains('hidden')) {
          openMenu();
        } else {
          closeMenu();
        }
      });
    }

    const searchToggle = root.querySelector ? root.querySelector('#mobile-search-toggle') : document.getElementById('mobile-search-toggle');
    const searchBar = root.querySelector ? root.querySelector('#mobile-search-bar') : document.getElementById('mobile-search-bar');
    const searchClose = root.querySelector ? root.querySelector('#mobile-search-close') : document.getElementById('mobile-search-close');
    const searchInput = root.querySelector ? root.querySelector('#mobile-search-input') : document.getElementById('mobile-search-input');

    if (searchToggle && searchBar && !searchToggle.__headerBound) {
      searchToggle.__headerBound = true;
      searchToggle.dataset.headerBound = 'true';

      const openSearchBar = () => {
        searchBar.classList.remove('hidden');
        searchToggle.setAttribute('aria-expanded', 'true');
        if (searchInput) {
          searchInput.focus();
        }
      };

      const closeSearchBar = () => {
        if (!searchBar.classList.contains('hidden')) {
          searchBar.classList.add('hidden');
          searchToggle.setAttribute('aria-expanded', 'false');
          searchToggle.focus();
        }
      };

      searchToggle.addEventListener('click', (e) => {
        e.stopPropagation();
        if (searchBar.classList.contains('hidden')) {
          openSearchBar();
        } else {
          closeSearchBar();
        }
      });

      if (searchClose && !searchClose.__headerBound) {
        searchClose.__headerBound = true;
        searchClose.dataset.headerBound = 'true';
        searchClose.addEventListener('click', (e) => {
          e.stopPropagation();
          closeSearchBar();
        });
      }
    }
  }
}
