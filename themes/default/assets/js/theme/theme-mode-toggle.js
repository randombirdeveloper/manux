export const THEME_MODES = ['midnight', 'dark', 'light', 'ocean'];

export const MODE_ICONS = {
  midnight: 'fa-moon',
  dark: 'fa-cloud',
  light: 'fa-sun',
  ocean: 'fa-cloud-rain'
};

const ALL_MODE_ICONS = ['fa-moon', 'fa-cloud', 'fa-sun', 'fa-cloud-rain', 'fa-water', 'fa-cloud-moon'];

export function getNextMode(currentMode) {
  var idx = THEME_MODES.indexOf(currentMode);
  if (idx === -1) {
    return currentMode === 'light' ? 'dark' : 'light';
  }
  return THEME_MODES[(idx + 1) % THEME_MODES.length];
}

export function initThemeModeToggle(root = document) {
  if (typeof document === 'undefined') return;

  var targetRoot = root || document;
  var wraps = [];
  if (targetRoot.matches && targetRoot.matches('.theme-mode-wrap')) {
    wraps = [targetRoot];
  } else if (targetRoot.querySelectorAll) {
    wraps = Array.from(targetRoot.querySelectorAll('.theme-mode-wrap'));
  }

  var win = (targetRoot && targetRoot.ownerDocument && targetRoot.ownerDocument.defaultView)
    ? targetRoot.ownerDocument.defaultView
    : (typeof window !== 'undefined' ? window : null);
  var doc = (targetRoot && targetRoot.ownerDocument) ? targetRoot.ownerDocument : (typeof document !== 'undefined' ? document : null);

  if (win && !win.__themeModeListenerBound) {
    win.__themeModeListenerBound = true;
    var handler = function(e) {
      var targetDoc = win.document || doc;
      if (!targetDoc) return;
      var mode = e && e.detail ? e.detail.mode : null;
      var allWraps = targetDoc.querySelectorAll('.theme-mode-wrap');
      for (var i = 0; i < allWraps.length; i++) {
        var w = allWraps[i];
        if (typeof w.__updateThemeModeWrap === 'function') {
          w.__updateThemeModeWrap(mode);
        }
      }
    };
    win.addEventListener('theme-mode-changed', handler);
  }

  wraps.forEach(function(wrap) {
    var toggleBtn = wrap.querySelector('#theme-toggle, #mobile-theme-toggle, .theme-toggle');
    var arrowBtn = wrap.querySelector('[data-theme-mode-arrow]');
    var dropdown = wrap.querySelector('.theme-mode-dropdown');
    var hoverTimer = null;

    function updateWrapState(overrideMode) {
      var current = overrideMode || ((window.ThemeManager && typeof window.ThemeManager.getState === 'function')
        ? window.ThemeManager.getState().mode
        : (document.documentElement.dataset.theme || document.documentElement.dataset.themeMode || 'dark'));

      if (wrap.__currentMode === current) {
        return;
      }
      wrap.__currentMode = current;

      var iconName = MODE_ICONS[current] || 'fa-cloud';
      var iconEl = wrap.__themeIconEl;
      if (!iconEl || !wrap.contains(iconEl)) {
        iconEl = wrap.querySelector('[data-theme-mode-icon]') || (toggleBtn ? toggleBtn.querySelector('i') : null);
        wrap.__themeIconEl = iconEl;
      }
      if (iconEl && !iconEl.classList.contains(iconName)) {
        for (var i = 0; i < ALL_MODE_ICONS.length; i++) {
          iconEl.classList.remove(ALL_MODE_ICONS[i]);
        }
        iconEl.classList.add(iconName);
      }

      if (dropdown) {
        var options = wrap.__themeOptions;
        if (!options || options.length === 0 || !wrap.contains(options[0])) {
          options = Array.from(dropdown.querySelectorAll('.theme-mode-option'));
          wrap.__themeOptions = options;
        }
        for (var j = 0; j < options.length; j++) {
          var opt = options[j];
          var isMatch = opt.getAttribute('data-mode') === current;
          var strMatch = isMatch ? 'true' : 'false';
          if (opt.getAttribute('aria-checked') !== strMatch) {
            opt.setAttribute('aria-checked', strMatch);
          }
          if (isMatch) {
            if (!opt.classList.contains('active')) {
              opt.classList.add('active');
            }
          } else {
            if (opt.classList.contains('active')) {
              opt.classList.remove('active');
            }
          }
        }
      }
    }

    wrap.__updateThemeModeWrap = updateWrapState;

    if (wrap.dataset.themeModeBound) {
      updateWrapState();
      return;
    }
    wrap.dataset.themeModeBound = 'true';
    updateWrapState();

    function openDropdown() {
      if (!dropdown) return;
      clearTimeout(hoverTimer);
      updateWrapState();
      dropdown.classList.remove('hidden');
      if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'true');
      if (arrowBtn) arrowBtn.setAttribute('aria-expanded', 'true');
    }

    function closeDropdown() {
      if (!dropdown) return;
      clearTimeout(hoverTimer);
      hoverTimer = setTimeout(function() {
        dropdown.classList.add('hidden');
        if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'false');
        if (arrowBtn) arrowBtn.setAttribute('aria-expanded', 'false');
      }, 200);
    }

    wrap.addEventListener('mouseenter', openDropdown);
    wrap.addEventListener('mouseleave', closeDropdown);

    document.addEventListener('click', function(e) {
      if (!wrap.contains(e.target) && dropdown && !dropdown.classList.contains('hidden')) {
        dropdown.classList.add('hidden');
        if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'false');
        if (arrowBtn) arrowBtn.setAttribute('aria-expanded', 'false');
      }
    });

    if (toggleBtn) {
      toggleBtn.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var current = (window.ThemeManager && typeof window.ThemeManager.getState === 'function')
          ? window.ThemeManager.getState().mode
          : (document.documentElement.dataset.theme || 'dark');
        var next = getNextMode(current);
        if (window.ThemeManager && typeof window.ThemeManager.apply === 'function') {
          window.ThemeManager.apply({ mode: next });
        } else {
          document.documentElement.dataset.theme = next;
          document.documentElement.dataset.themeMode = next;
          try { localStorage.setItem('theme_mode', next); } catch (_) {}
        }
        updateWrapState(next);
        if (dropdown) dropdown.classList.add('hidden');
      });
    }

    if (arrowBtn) {
      arrowBtn.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        if (!dropdown) return;
        var isHidden = dropdown.classList.contains('hidden');
        if (isHidden) {
          openDropdown();
        } else {
          dropdown.classList.add('hidden');
          arrowBtn.setAttribute('aria-expanded', 'false');
          if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'false');
        }
      });
    }

    if (dropdown) {
      dropdown.querySelectorAll('.theme-mode-option').forEach(function(opt) {
        opt.addEventListener('click', function(e) {
          e.preventDefault();
          var mode = opt.getAttribute('data-mode');
          if (!mode) return;
          if (window.ThemeManager && typeof window.ThemeManager.apply === 'function') {
            window.ThemeManager.apply({ mode: mode });
          } else {
            document.documentElement.dataset.theme = mode;
            document.documentElement.dataset.themeMode = mode;
            try { localStorage.setItem('theme_mode', mode); } catch (_) {}
          }
          updateWrapState(mode);
          dropdown.classList.add('hidden');
          if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'false');
          if (arrowBtn) arrowBtn.setAttribute('aria-expanded', 'false');
        });
      });
    }

    wrap.addEventListener('keydown', function(e) {
      if (!dropdown) return;
      var options = Array.from(dropdown.querySelectorAll('.theme-mode-option'));
      if (options.length === 0) return;
      var activeIndex = options.indexOf(document.activeElement);

      if (e.key === 'ArrowDown') {
        e.preventDefault();
        if (dropdown.classList.contains('hidden')) {
          openDropdown();
          options[0].focus();
        } else {
          var nextIndex = activeIndex === -1 ? 0 : (activeIndex + 1) % options.length;
          options[nextIndex].focus();
        }
      } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        if (dropdown.classList.contains('hidden')) {
          openDropdown();
          options[options.length - 1].focus();
        } else {
          var prevIndex = activeIndex === -1 ? options.length - 1 : (activeIndex - 1 + options.length) % options.length;
          options[prevIndex].focus();
        }
      } else if (e.key === 'Escape') {
        if (!dropdown.classList.contains('hidden')) {
          e.preventDefault();
          dropdown.classList.add('hidden');
          if (toggleBtn) {
            toggleBtn.setAttribute('aria-expanded', 'false');
            toggleBtn.focus();
          }
          if (arrowBtn) arrowBtn.setAttribute('aria-expanded', 'false');
        }
      }
    });
  });
}



if (typeof document !== 'undefined') {
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
      initThemeModeToggle();
    });
  } else {
    initThemeModeToggle();
  }
  document.addEventListener('htmx:afterSettle', function(e) {
    initThemeModeToggle(e.target instanceof Element ? e.target : document);
  });
}
