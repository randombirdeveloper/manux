let headerNaturalNavWidth = 0;

export class HeaderLayout {
  static updateHeaderNavLayout(root = document) {
    const header = root.querySelector ? root.querySelector('#site-header') : document.getElementById('site-header');
    if (!header) return;
    const inner = header.querySelector('.site-header__inner');
    const nav = header.querySelector('.site-header__nav');
    const brand = header.querySelector('.site-header__brand');
    const utilities = header.querySelector('.site-header__utilities');
    const search = header.querySelector('.site-header__search');
    if (!inner || !nav) return;

    const isUnder1200 = (typeof window !== 'undefined' ? window.innerWidth : 1200) < 1200;
    if (isUnder1200) {
      header.classList.add('site-header--compact-nav');
      return;
    }

    if (nav.offsetWidth > 0 && !header.classList.contains('site-header--compact-nav')) {
      headerNaturalNavWidth = Math.max(headerNaturalNavWidth, nav.scrollWidth);
    }

    const brandWidth = brand ? brand.offsetWidth : 0;
    const utilsWidth = utilities ? utilities.offsetWidth : 0;
    const minSearchWidth = search ? 180 : 0;
    const gapSum = 48;

    const requiredWidth = brandWidth + minSearchWidth + (headerNaturalNavWidth || 320) + utilsWidth + gapSum;
    const availableWidth = inner.clientWidth;

    const shouldBeCompact = availableWidth > 0 && availableWidth < requiredWidth;
    header.classList.toggle('site-header--compact-nav', shouldBeCompact);
  }
}
