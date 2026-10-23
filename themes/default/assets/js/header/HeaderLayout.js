let headerNaturalNavWidth = 0;
let resizeBound = false;

export class HeaderLayout {
  static updateHeaderNavLayout(root = document) {
    const header = (root && root.querySelector ? root.querySelector('#site-header') : null) || document.getElementById('site-header');
    if (!header) return;
    const inner = header.querySelector('.site-header__inner');
    const nav = header.querySelector('.site-header__nav');
    const brand = header.querySelector('.site-header__brand');
    const utilities = header.querySelector('.site-header__utilities');
    const search = header.querySelector('.site-header__search');
    if (!inner || !nav) return;

    if (!resizeBound && typeof window !== 'undefined') {
      resizeBound = true;
      window.addEventListener('resize', () => HeaderLayout.updateHeaderNavLayout(document));
    }

    const isUnder1200 = (typeof window !== 'undefined' ? window.innerWidth : 1200) < 1200;
    if (isUnder1200) {
      header.classList.add('site-header--compact-nav');
      return;
    }

    const wasCompact = header.classList.contains('site-header--compact-nav');
    if (wasCompact) {
      header.classList.remove('site-header--compact-nav');
    }
    if (nav.scrollWidth > 0) {
      headerNaturalNavWidth = nav.scrollWidth;
    }

    const computedInner = typeof window !== 'undefined' && window.getComputedStyle ? window.getComputedStyle(inner) : null;
    const padX = computedInner
      ? (parseFloat(computedInner.paddingLeft || '0') + parseFloat(computedInner.paddingRight || '0'))
      : 64;

    const brandWidth = brand ? brand.offsetWidth : 0;
    const utilsWidth = utilities ? utilities.offsetWidth : 0;
    const minSearchWidth = (search && !search.classList.contains('hidden')) ? 150 : 0;
    const gapSum = 48;

    const requiredWidth = brandWidth + minSearchWidth + (headerNaturalNavWidth || 320) + utilsWidth + gapSum;
    const availableWidth = Math.max(0, inner.clientWidth - padX);

    const shouldBeCompact = availableWidth > 0 && availableWidth < requiredWidth;
    header.classList.toggle('site-header--compact-nav', shouldBeCompact);
  }
}
