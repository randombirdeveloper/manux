export function bindCategoryToggle() {
  var catToggleBtn = document.getElementById('sidebar-categories-toggle');
  var catExtraWrap = document.getElementById('sidebar-extra-categories');
  if (catToggleBtn && catExtraWrap && !catToggleBtn.__catBound) {
    catToggleBtn.__catBound = true;
    catToggleBtn.dataset.sidebarBound = 'true';
    catToggleBtn.addEventListener('click', function(e) {
      e.preventDefault();
      var isHidden = catExtraWrap.classList.contains('hidden');
      var labelMore = catToggleBtn.getAttribute('data-label-more') || '';
      var labelLess = catToggleBtn.getAttribute('data-label-less') || '';
      var textEl = catToggleBtn.querySelector('.sidebar-nav__more-text');
      var iconEl = catToggleBtn.querySelector('.sidebar-nav__more-icon');

      if (isHidden) {
        catExtraWrap.classList.remove('hidden');
        catToggleBtn.setAttribute('aria-expanded', 'true');
        if (textEl) textEl.textContent = labelLess;
        if (iconEl) {
          iconEl.classList.remove('fa-chevron-down');
          iconEl.classList.add('fa-chevron-up');
        }
      } else {
        catExtraWrap.classList.add('hidden');
        catToggleBtn.setAttribute('aria-expanded', 'false');
        if (textEl) textEl.textContent = labelMore;
        if (iconEl) {
          iconEl.classList.remove('fa-chevron-up');
          iconEl.classList.add('fa-chevron-down');
        }
      }
    });
  }
}
