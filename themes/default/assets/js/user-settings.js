(() => {
const initUserSettings = (scope = document) => {
  const getSwal = () => {
    if (typeof window !== 'undefined' && typeof window.getSwalDark === 'function') {
      return window.getSwalDark();
    }
    return typeof window !== 'undefined' && typeof Swal !== 'undefined' ? Swal : null;
  };

  const getCsrfToken = () => {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
      || document.querySelector('input[name="csrf_token"]')?.value
      || '';
  };

  const getFallbackError = () => {
    return (scope.querySelector ? scope : document).querySelector('[data-swal-config]')?.dataset?.swalError
      || document.querySelector('[data-swal-config]')?.dataset?.swalError
      || '';
  };

  const getFallbackSuccess = () => {
    return (scope.querySelector ? scope : document).querySelector('[data-swal-config]')?.dataset?.swalSuccess
      || document.querySelector('[data-swal-config]')?.dataset?.swalSuccess
      || '';
  };

  const showToast = (message, icon = 'success') => {
    const finalMsg = message || (icon === 'error' ? getFallbackError() : getFallbackSuccess());
    if (!finalMsg) return;
    const swal = getSwal();
    if (swal) {
      swal.fire({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
        icon,
        title: finalMsg,
        customClass: {
          popup: 'swal2-sleek-toast',
          title: 'swal2-sleek-title',
          timerProgressBar: 'swal2-sleek-progress',
        },
      });
      return;
    }
    if (typeof document !== 'undefined') {
      let container = document.getElementById('app-sleek-toast-container');
      if (!container) {
        container = document.createElement('div');
        container.id = 'app-sleek-toast-container';
        container.className = 'app-sleek-toast-container';
        document.body.appendChild(container);
      }
      const toast = document.createElement('div');
      toast.className = `app-sleek-toast app-sleek-toast--${icon}`;
      const iconClass = icon === 'success' ? 'fa-check' : (icon === 'error' ? 'fa-triangle-exclamation' : 'fa-info');
      const iconDiv = document.createElement('div');
      iconDiv.className = 'app-sleek-toast__icon';
      iconDiv.innerHTML = `<i class="fa-solid ${iconClass}"></i>`;
      const msgDiv = document.createElement('div');
      msgDiv.className = 'app-sleek-toast__msg';
      msgDiv.textContent = finalMsg;
      toast.appendChild(iconDiv);
      toast.appendChild(msgDiv);
      container.appendChild(toast);
      setTimeout(() => {
        toast.classList.add('is-hiding');
        setTimeout(() => toast.remove(), 260);
      }, 3000);
    }
  };

  const showModal = (options) => {
    const swal = getSwal();
    if (swal) {
      return swal.fire(options);
    }
    return Promise.resolve({ isConfirmed: true });
  };

  const root = scope.querySelector ? scope : document;

  root.querySelectorAll('form[data-ajax-profile-form]').forEach((form) => {
    if (form.dataset.bound === '1') return;
    form.dataset.bound = '1';

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const submitBtn = form.querySelector('button[type="submit"]');
      if (submitBtn) submitBtn.disabled = true;

      const action = form.getAttribute('action') || window.location.pathname;
      const methodInput = form.querySelector('input[name="_method"]');
      const method = (methodInput ? methodInput.value : (form.getAttribute('method') || 'POST')).toUpperCase();
      const formData = new FormData(form);
      const payload = {};
      formData.forEach((value, key) => {
        if (key !== '_method' && key !== 'csrf_token') {
          payload[key] = value;
        }
      });

      const csrf = getCsrfToken();

      try {
        const res = await fetch(action, {
          method,
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-Token': csrf,
          },
          body: JSON.stringify(payload),
        });

        const data = await res.json().catch(() => ({}));

        if (res.ok && (data.success || data.message || !data.error)) {
          showToast(data.message || data.success, 'success');

          if (data.user && typeof data.user.version !== 'undefined') {
            const versionInput = form.querySelector('input[name="version"]');
            if (versionInput) versionInput.value = data.user.version;
          }

          if (form.id === 'password-change-form') {
            form.reset();
          }

          if (form.id === 'email-change-form' && data.pending_email) {
            window.location.reload();
          }
        } else {
          if (res.status === 409) {
            await showModal({
              icon: 'warning',
              title: data.error || data.message || '',
              text: data.message || '',
            });
            window.location.reload();
            return;
          }
          showToast(data.error || data.message, 'error');
        }
      } catch (err) {
        showToast(err.message, 'error');
      } finally {
        if (submitBtn) submitBtn.disabled = false;
      }
    });
  });

  const avatarInput = root.querySelector ? root.querySelector('#avatar-file-input') : document.getElementById('avatar-file-input');
  if (avatarInput && avatarInput.dataset.bound !== '1') {
    avatarInput.dataset.bound = '1';
    avatarInput.addEventListener('change', async () => {
      if (!avatarInput.files || avatarInput.files.length === 0) return;
      const file = avatarInput.files[0];
      const formData = new FormData();
      formData.append('avatar', file);
      formData.append('csrf_token', getCsrfToken());

      const form = avatarInput.closest('form') || document.getElementById('avatar-upload-form');
      const uploadEndpoint = form?.getAttribute('action') || avatarInput.dataset.endpoint || '';
      if (!uploadEndpoint) return;

      try {
        const res = await fetch(uploadEndpoint, {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-Token': getCsrfToken(),
          },
          body: formData,
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.success) {
          showToast(data.message, 'success');
          if (data.avatar_url) {
            const preview = document.getElementById('appearance-avatar-preview');
            const fallback = document.getElementById('appearance-avatar-fallback');
            if (preview) {
              preview.src = data.avatar_url;
              preview.classList.remove('hidden');
            }
            if (fallback) fallback.classList.add('hidden');
          }
          setTimeout(() => window.location.reload(), 800);
        } else {
          showToast(data.error || data.message, 'error');
        }
      } catch (err) {
        showToast(err.message, 'error');
      }
    });
  }

  const btnRemoveAvatar = root.querySelector ? root.querySelector('#btn-remove-avatar') : document.getElementById('btn-remove-avatar');
  if (btnRemoveAvatar && btnRemoveAvatar.dataset.bound !== '1') {
    btnRemoveAvatar.dataset.bound = '1';
    btnRemoveAvatar.addEventListener('click', async (e) => {
      e.preventDefault();
      const confirmText = btnRemoveAvatar.dataset.confirm || '';
      const yesText = btnRemoveAvatar.dataset.swalConfirmYes || '';
      const noText = btnRemoveAvatar.dataset.swalConfirmNo || '';

      const result = await showModal({
        icon: 'warning',
        title: confirmText,
        showCancelButton: true,
        confirmButtonText: yesText,
        cancelButtonText: noText,
      });

      if (!result.isConfirmed) return;

      const endpoint = btnRemoveAvatar.dataset.endpoint || '';
      if (!endpoint) return;

      try {
        const res = await fetch(endpoint, {
          method: 'DELETE',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-Token': getCsrfToken(),
          },
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.success) {
          showToast(data.message, 'success');
          setTimeout(() => window.location.reload(), 600);
        } else {
          showToast(data.error || data.message, 'error');
        }
      } catch (err) {
        showToast(err.message, 'error');
      }
    });
  }

  const setupPresetImageLoaders = (container) => {
    if (!container) return;
    const images = container.querySelectorAll('img');
    images.forEach((img) => {
      const handleLoad = () => {
        img.classList.add('preset-img-loaded');
        const parentBtn = img.closest('.avatar-preset-select-btn, .banner-preset-select-btn, .profile-banner-preset-btn');
        if (parentBtn) {
          parentBtn.classList.add('has-loaded');
        }
      };
      if (img.dataset.src && !img.getAttribute('src')) {
        img.src = img.dataset.src;
      }
      if (img.dataset.originalSrc && !img.getAttribute('src')) {
        img.src = img.dataset.originalSrc;
      }
      if (img.complete && img.naturalWidth > 0) {
        handleLoad();
      } else {
        img.addEventListener('load', handleLoad, { once: true });
        img.addEventListener('error', handleLoad, { once: true });
        if (typeof img.decode === 'function' && img.src) {
          img.decode().then(handleLoad).catch(() => {});
        }
      }
    });
  };

  const AVATAR_CHUNK_SIZE = 24;
  let avatarRenderedCount = AVATAR_CHUNK_SIZE;
  let matchingSettingsAvatars = [];

  const renderVisibleSettingsAvatarChunks = () => {
    matchingSettingsAvatars.forEach((item, index) => {
      if (index < avatarRenderedCount) {
        item.classList.remove('preset-chunk-hidden');
      } else {
        item.classList.add('preset-chunk-hidden');
      }
    });
  };

  const setupGrid2dNavigation = (container, options = {}) => {
    if (!container || container.dataset.gridNavBound === '1') return;
    container.dataset.gridNavBound = '1';

    const getMatchingItems = options.getMatchingItems || (() => []);
    const getRenderedCount = options.getRenderedCount || (() => 0);
    const setRenderedCount = options.setRenderedCount || (() => {});
    const renderChunks = options.renderChunks || (() => {});
    const chunkSize = options.chunkSize || 24;
    const itemSelector = options.itemSelector || '.avatar-preset-select-btn';

    const getVisibleButtons = () => {
      return Array.from(container.querySelectorAll(itemSelector)).filter((btn) => {
        const item = btn.closest('.avatar-preset-item, .banner-preset-item') || btn;
        return !item.classList.contains('hidden') && !item.classList.contains('preset-chunk-hidden') && btn.offsetParent !== null;
      });
    };

    const getColumnCount = () => {
      const btns = getVisibleButtons();
      if (btns.length < 2) return 1;
      const firstTop = btns[0].offsetTop;
      let count = 0;
      for (let i = 0; i < btns.length; i++) {
        if (Math.abs(btns[i].offsetTop - firstTop) < 8) {
          count++;
        } else {
          break;
        }
      }
      return Math.max(1, count);
    };

    container.addEventListener('keydown', (e) => {
      const navKeys = ['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End', 'PageUp', 'PageDown', 'Enter', ' '];
      if (!navKeys.includes(e.key)) return;

      const visibleButtons = getVisibleButtons();
      if (!visibleButtons.length) return;

      const currentFocused = document.activeElement;
      let currentIndex = visibleButtons.indexOf(currentFocused);
      if (currentIndex === -1) {
        const activeBtn = container.querySelector(`${itemSelector}.is-active`);
        currentIndex = activeBtn ? visibleButtons.indexOf(activeBtn) : 0;
        if (currentIndex === -1) currentIndex = 0;
      }

      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        if (visibleButtons[currentIndex]) {
          visibleButtons[currentIndex].click();
        }
        return;
      }

      const cols = getColumnCount();
      const matchingItems = getMatchingItems();
      const totalCount = matchingItems.length || visibleButtons.length;
      let targetIndex = currentIndex;

      if (e.key === 'ArrowRight') {
        targetIndex = Math.min(currentIndex + 1, totalCount - 1);
      } else if (e.key === 'ArrowLeft') {
        targetIndex = Math.max(0, currentIndex - 1);
      } else if (e.key === 'ArrowDown') {
        targetIndex = Math.min(currentIndex + cols, totalCount - 1);
      } else if (e.key === 'ArrowUp') {
        targetIndex = Math.max(0, currentIndex - cols);
      } else if (e.key === 'Home') {
        targetIndex = 0;
      } else if (e.key === 'End') {
        targetIndex = totalCount - 1;
      } else if (e.key === 'PageDown') {
        targetIndex = Math.min(currentIndex + cols * 3, totalCount - 1);
      } else if (e.key === 'PageUp') {
        targetIndex = Math.max(0, currentIndex - cols * 3);
      }

      if (targetIndex === currentIndex && (e.key === 'ArrowRight' || e.key === 'ArrowDown')) {
        return;
      }

      e.preventDefault();

      let renderedCount = getRenderedCount();
      if (targetIndex >= renderedCount && renderedCount < totalCount) {
        const nextRenderCount = Math.min(Math.max(renderedCount + chunkSize, targetIndex + 1), totalCount);
        setRenderedCount(nextRenderCount);
        renderChunks();
        setupPresetImageLoaders(container);
      }

      const updatedButtons = getVisibleButtons();
      const targetBtn = updatedButtons[targetIndex] || updatedButtons[updatedButtons.length - 1];
      if (targetBtn) {
        targetBtn.focus();
        targetBtn.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: 'smooth' });
        const name = targetBtn.dataset.presetName || targetBtn.dataset.title;
        const activeNameSpan = document.getElementById('avatar-active-name');
        if (activeNameSpan && name) {
          activeNameSpan.textContent = name;
        }
      }
    });

    let isMouseDown = false;
    let startY = 0;
    let startX = 0;
    let scrollTop = 0;
    let scrollLeft = 0;

    container.addEventListener('mousedown', (e) => {
      if (e.target.closest('button, input, a')) return;
      isMouseDown = true;
      startY = e.pageY - container.offsetTop;
      startX = e.pageX - container.offsetLeft;
      scrollTop = container.scrollTop;
      scrollLeft = container.scrollLeft;
    });

    container.addEventListener('mouseleave', () => {
      isMouseDown = false;
    });

    container.addEventListener('mouseup', () => {
      isMouseDown = false;
    });

    container.addEventListener('mousemove', (e) => {
      if (!isMouseDown) return;
      e.preventDefault();
      const y = e.pageY - container.offsetTop;
      const x = e.pageX - container.offsetLeft;
      container.scrollTop = scrollTop - (y - startY) * 1.2;
      container.scrollLeft = scrollLeft - (x - startX) * 1.2;
    });
  };

  const filterAvatars = () => {
    const activeTab = (scope.querySelector ? scope : document).querySelector('.avatar-preset-tab-btn.is-active');
    const gender = activeTab ? (activeTab.dataset.gender || 'male') : 'male';
    const searchInput = (scope.querySelector ? scope : document).querySelector('#appearance-avatar-search');
    const query = searchInput ? (searchInput.value || '').trim().toLocaleLowerCase('tr') : '';
    const items = (scope.querySelectorAll ? scope : document).querySelectorAll('#avatar-presets-container .avatar-preset-item');
    matchingSettingsAvatars = [];

    items.forEach((item) => {
      const matchGender = item.dataset.gender === gender;
      const name = (item.dataset.name || '').toLocaleLowerCase('tr');
      const slug = (item.dataset.slug || '').toLocaleLowerCase('tr');
      const matchQuery = !query || name.includes(query) || slug.includes(query);

      if (matchGender && matchQuery) {
        item.classList.remove('hidden');
        matchingSettingsAvatars.push(item);
      } else {
        item.classList.add('hidden');
        item.classList.remove('preset-chunk-hidden');
      }
    });

    avatarRenderedCount = AVATAR_CHUNK_SIZE;
    renderVisibleSettingsAvatarChunks();

    const container = (scope.querySelector ? scope : document).querySelector('#avatar-presets-container');
    if (container) {
      container.scrollTop = 0;
      setupPresetImageLoaders(container);
      setupGrid2dNavigation(container, {
        getMatchingItems: () => matchingSettingsAvatars,
        getRenderedCount: () => avatarRenderedCount,
        setRenderedCount: (count) => { avatarRenderedCount = count; },
        renderChunks: renderVisibleSettingsAvatarChunks,
        chunkSize: AVATAR_CHUNK_SIZE,
        itemSelector: '.avatar-preset-select-btn',
      });
      if (container.dataset.scrollBound !== '1') {
        container.dataset.scrollBound = '1';
        container.addEventListener('scroll', () => {
          if (container.scrollTop + container.clientHeight >= container.scrollHeight - 80) {
            if (avatarRenderedCount < matchingSettingsAvatars.length) {
              avatarRenderedCount = Math.min(avatarRenderedCount + AVATAR_CHUNK_SIZE, matchingSettingsAvatars.length);
              renderVisibleSettingsAvatarChunks();
            }
          }
        }, { passive: true });
      }
    }

    const emptyEl = (scope.querySelector ? scope : document).querySelector('#appearance-avatar-empty');
    if (emptyEl) {
      if (matchingSettingsAvatars.length === 0) {
        emptyEl.classList.remove('hidden');
      } else {
        emptyEl.classList.add('hidden');
      }
    }
  };

  const BANNER_CHUNK_SIZE = 16;
  let bannerRenderedCount = BANNER_CHUNK_SIZE;
  let matchingSettingsBanners = [];

  const renderVisibleSettingsBannerChunks = () => {
    matchingSettingsBanners.forEach((item, index) => {
      if (index < bannerRenderedCount) {
        item.classList.remove('preset-chunk-hidden');
      } else {
        item.classList.add('preset-chunk-hidden');
      }
    });
  };

  const filterBanners = () => {
    const container = (scope.querySelector ? scope : document).querySelector('#profile-appearance-settings') || document;
    const activeBtn = container.querySelector('.banner-filter-btn.btn--primary');
    const category = activeBtn ? (activeBtn.dataset.category || 'all') : 'all';
    const searchInput = container.querySelector('#appearance-banner-search');
    const query = searchInput ? (searchInput.value || '').trim().toLocaleLowerCase('tr') : '';
    const bannerItems = container.querySelectorAll('.banner-preset-select-btn');
    matchingSettingsBanners = [];

    bannerItems.forEach((item) => {
      const matchCategory = category === 'all' || item.dataset.category === category;
      const title = (item.dataset.title || '').toLocaleLowerCase('tr');
      const slug = (item.dataset.presetSlug || '').toLocaleLowerCase('tr');
      const matchQuery = !query || title.includes(query) || slug.includes(query);

      if (matchCategory && matchQuery) {
        item.classList.remove('hidden');
        matchingSettingsBanners.push(item);
      } else {
        item.classList.add('hidden');
        item.classList.remove('preset-chunk-hidden');
      }
    });

    bannerRenderedCount = BANNER_CHUNK_SIZE;
    renderVisibleSettingsBannerChunks();

    const presetsContainer = container.querySelector('#banner-presets-container');
    if (presetsContainer) {
      presetsContainer.scrollTop = 0;
      setupPresetImageLoaders(presetsContainer);
      setupGrid2dNavigation(presetsContainer, {
        getMatchingItems: () => matchingSettingsBanners,
        getRenderedCount: () => bannerRenderedCount,
        setRenderedCount: (count) => { bannerRenderedCount = count; },
        renderChunks: renderVisibleSettingsBannerChunks,
        chunkSize: BANNER_CHUNK_SIZE,
        itemSelector: '.banner-preset-select-btn',
      });
      if (presetsContainer.dataset.scrollBound !== '1') {
        presetsContainer.dataset.scrollBound = '1';
        presetsContainer.addEventListener('scroll', () => {
          if (presetsContainer.scrollTop + presetsContainer.clientHeight >= presetsContainer.scrollHeight - 80) {
            if (bannerRenderedCount < matchingSettingsBanners.length) {
              bannerRenderedCount = Math.min(bannerRenderedCount + BANNER_CHUNK_SIZE, matchingSettingsBanners.length);
              renderVisibleSettingsBannerChunks();
            }
          }
        }, { passive: true });
      }
    }

    const emptyEl = container.querySelector('#appearance-banner-empty');
    if (emptyEl) {
      if (matchingSettingsBanners.length === 0) {
        emptyEl.classList.remove('hidden');
      } else {
        emptyEl.classList.add('hidden');
      }
    }
  };

  const switchAvatarTab = (gender, btn) => {
    if (!gender) return;
    const allTabs = (scope.querySelectorAll ? scope : document).querySelectorAll('.avatar-preset-tab-btn');
    allTabs.forEach((b) => {
      b.classList.remove('btn--primary', 'is-active');
      b.classList.add('btn--outline');
      b.setAttribute('aria-selected', 'false');
    });

    if (btn) {
      btn.classList.remove('btn--outline');
      btn.classList.add('btn--primary', 'is-active');
      btn.setAttribute('aria-selected', 'true');
    } else {
      const targetBtn = (scope.querySelector ? scope : document).querySelector(`.avatar-preset-tab-btn[data-gender="${gender}"]`);
      if (targetBtn) {
        targetBtn.classList.remove('btn--outline');
        targetBtn.classList.add('btn--primary', 'is-active');
        targetBtn.setAttribute('aria-selected', 'true');
      }
    }

    filterAvatars();
    const container = (scope.querySelector ? scope : document).querySelector('#avatar-presets-container') || document.getElementById('avatar-presets-container');
    if (container) container.scrollTop = 0;
  };

  const switchCoverTab = (tab, btn) => {
    if (!tab) return;
    const doc = (btn && btn.ownerDocument) ? btn.ownerDocument : document;
    const container = btn ? (btn.closest('#profile-appearance-settings') || doc) : ((scope && scope.querySelector) ? scope : doc);
    const allTabs = container.querySelectorAll('.cover-preset-tab-btn');
    allTabs.forEach((b) => {
      b.classList.remove('btn--primary', 'is-active');
      b.classList.add('btn--outline');
      b.setAttribute('aria-selected', 'false');
    });

    if (btn) {
      btn.classList.remove('btn--outline');
      btn.classList.add('btn--primary', 'is-active');
      btn.setAttribute('aria-selected', 'true');
    } else {
      const targetBtn = container.querySelector(`.cover-preset-tab-btn[data-tab="${tab}"]`);
      if (targetBtn) {
        targetBtn.classList.remove('btn--outline');
        targetBtn.classList.add('btn--primary', 'is-active');
        targetBtn.setAttribute('aria-selected', 'true');
      }
    }

    const animePane = container.querySelector('#cover-tab-pane-anime-manga') || doc.getElementById('cover-tab-pane-anime-manga');
    const gradientsPane = container.querySelector('#cover-tab-pane-gradients') || doc.getElementById('cover-tab-pane-gradients');

    if (tab === 'anime-manga') {
      if (animePane) animePane.classList.remove('hidden');
      if (gradientsPane) gradientsPane.classList.add('hidden');
    } else {
      if (animePane) animePane.classList.add('hidden');
      if (gradientsPane) gradientsPane.classList.remove('hidden');
    }
  };

  const switchBannerCategory = (category, btn) => {
    const doc = (btn && btn.ownerDocument) ? btn.ownerDocument : document;
    const container = btn ? (btn.closest('#profile-appearance-settings') || doc) : ((scope && scope.querySelector) ? scope : doc);
    const filterBtns = container.querySelectorAll('.banner-filter-btn');
    filterBtns.forEach((b) => {
      b.classList.remove('btn--primary');
      b.classList.add('btn--outline');
    });
    if (btn) {
      btn.classList.remove('btn--outline');
      btn.classList.add('btn--primary');
    } else {
      const target = container.querySelector(`.banner-filter-btn[data-category="${category}"]`);
      if (target) {
        target.classList.remove('btn--outline');
        target.classList.add('btn--primary');
      }
    }

    filterBanners();
  };

  let avatarSearchTimer = null;
  let avatarSearchRaf = null;
  const scheduleFilterAvatars = () => {
    if (avatarSearchTimer) clearTimeout(avatarSearchTimer);
    avatarSearchTimer = setTimeout(() => {
      if (avatarSearchRaf) cancelAnimationFrame(avatarSearchRaf);
      avatarSearchRaf = requestAnimationFrame(() => filterAvatars());
    }, 75);
  };

  let bannerSearchTimer = null;
  let bannerSearchRaf = null;
  const scheduleFilterBanners = () => {
    if (bannerSearchTimer) clearTimeout(bannerSearchTimer);
    bannerSearchTimer = setTimeout(() => {
      if (bannerSearchRaf) cancelAnimationFrame(bannerSearchRaf);
      bannerSearchRaf = requestAnimationFrame(() => filterBanners());
    }, 75);
  };

  const avatarSearchInput = (scope.querySelector ? scope : document).querySelector('#appearance-avatar-search');
  const avatarSearchClear = (scope.querySelector ? scope : document).querySelector('#appearance-avatar-search-clear');
  if (avatarSearchInput && avatarSearchInput.dataset.bound !== '1') {
    avatarSearchInput.dataset.bound = '1';
    avatarSearchInput.addEventListener('input', () => {
      if (avatarSearchClear) {
        avatarSearchClear.classList.toggle('hidden', !avatarSearchInput.value);
      }
      scheduleFilterAvatars();
    });
  }
  if (avatarSearchClear && avatarSearchClear.dataset.bound !== '1') {
    avatarSearchClear.dataset.bound = '1';
    avatarSearchClear.addEventListener('click', () => {
      if (avatarSearchInput) {
        avatarSearchInput.value = '';
        avatarSearchClear.classList.add('hidden');
        filterAvatars();
        avatarSearchInput.focus();
      }
    });
  }

  const bannerSearchInput = (scope.querySelector ? scope : document).querySelector('#appearance-banner-search');
  const bannerSearchClear = (scope.querySelector ? scope : document).querySelector('#appearance-banner-search-clear');
  if (bannerSearchInput && bannerSearchInput.dataset.bound !== '1') {
    bannerSearchInput.dataset.bound = '1';
    bannerSearchInput.addEventListener('input', () => {
      if (bannerSearchClear) {
        bannerSearchClear.classList.toggle('hidden', !bannerSearchInput.value);
      }
      scheduleFilterBanners();
    });
  }
  if (bannerSearchClear && bannerSearchClear.dataset.bound !== '1') {
    bannerSearchClear.dataset.bound = '1';
    bannerSearchClear.addEventListener('click', () => {
      if (bannerSearchInput) {
        bannerSearchInput.value = '';
        bannerSearchClear.classList.add('hidden');
        filterBanners();
        bannerSearchInput.focus();
      }
    });
  }

  if (typeof window !== 'undefined') {
    window.switchAvatarPresetTab = switchAvatarTab;
    window.switchCoverPresetTab = switchCoverTab;
    window.switchBannerCategoryTab = switchBannerCategory;
  }

  root.querySelectorAll('.cover-preset-tab-btn').forEach((btn) => {
    if (btn.dataset.bound === '1') return;
    btn.dataset.bound = '1';
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      const tab = btn.dataset.tab || 'anime-manga';
      switchCoverTab(tab, btn);
    });
  });

  root.querySelectorAll('.avatar-preset-tab-btn').forEach((btn) => {
    if (btn.dataset.bound === '1') return;
    btn.dataset.bound = '1';
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      const gender = btn.dataset.gender || btn.dataset.target?.replace('avatar-tab-', '') || 'male';
      switchAvatarTab(gender, btn);
    });
  });

  root.querySelectorAll('.avatar-preset-select-btn').forEach((btn) => {
    if (btn.dataset.bound === '1') return;
    btn.dataset.bound = '1';

    btn.addEventListener('mouseenter', () => {
      const name = btn.dataset.presetName;
      const activeNameSpan = document.getElementById('avatar-active-name');
      if (activeNameSpan && name) {
        activeNameSpan.dataset.previousName = activeNameSpan.textContent;
        activeNameSpan.textContent = name;
      }
    });

    btn.addEventListener('mouseleave', () => {
      const activeNameSpan = document.getElementById('avatar-active-name');
      if (activeNameSpan && activeNameSpan.dataset.previousName) {
        activeNameSpan.textContent = activeNameSpan.dataset.previousName;
        delete activeNameSpan.dataset.previousName;
      }
    });

    btn.addEventListener('click', async (e) => {
      e.preventDefault();
      const slug = btn.dataset.presetSlug;
      const endpoint = btn.dataset.endpoint;
      const name = btn.dataset.presetName || '';
      if (!slug || !endpoint) return;

      root.querySelectorAll('.avatar-preset-select-btn').forEach((b) => {
        b.classList.remove('is-active', 'border-primary', 'ring-2', 'ring-primary/40');
        b.classList.add('border-base-300');
        const badge = b.querySelector('.avatar-preset-check-badge');
        if (badge) badge.remove();
      });

      btn.classList.remove('border-base-300');
      btn.classList.add('is-active', 'border-primary');

      const checkBadge = document.createElement('span');
      checkBadge.className = 'avatar-preset-check-badge';
      checkBadge.innerHTML = '<i class="fa-solid fa-check"></i>';
      btn.appendChild(checkBadge);

      const activeNameSpan = document.getElementById('avatar-active-name');
      if (activeNameSpan && name) {
        activeNameSpan.textContent = name;
        delete activeNameSpan.dataset.previousName;
      }

      try {
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-Token': getCsrfToken(),
          },
          body: JSON.stringify({ preset: slug, csrf_token: getCsrfToken() }),
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.success) {
          showToast(data.message, 'success');
          const preview = document.getElementById('appearance-avatar-preview');
          const fallback = document.getElementById('appearance-avatar-fallback');
          if (preview && data.avatar_url) {
            preview.src = data.avatar_url;
            preview.classList.remove('hidden');
          }
          if (fallback) fallback.classList.add('hidden');
        } else {
          showToast(data.error || data.message, 'error');
        }
      } catch (err) {
        showToast(err.message, 'error');
      }
    });
  });

  root.querySelectorAll('.banner-filter-btn').forEach((btn) => {
    if (btn.dataset.bound === '1') return;
    btn.dataset.bound = '1';
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      const category = btn.dataset.category || 'all';
      switchBannerCategory(category, btn);
    });
  });

  root.querySelectorAll('.banner-preset-select-btn').forEach((btn) => {
    if (btn.dataset.bound === '1') return;
    btn.dataset.bound = '1';
    btn.addEventListener('click', async (e) => {
      e.preventDefault();
      const slug = btn.dataset.presetSlug;
      const endpoint = btn.dataset.endpoint;
      if (!slug || !endpoint) return;

      const parentContainer = btn.closest('#profile-appearance-settings') || document;
      parentContainer.querySelectorAll('.banner-preset-select-btn').forEach((b) => {
        b.classList.remove('border-primary', 'ring-2', 'ring-primary/40', 'is-active');
      });
      parentContainer.querySelectorAll('.cover-gradient-preset-btn').forEach((b) => {
        b.classList.remove('border-primary', 'shadow-lg', 'scale-105', 'is-active');
        b.classList.add('border-transparent');
        const badge = b.querySelector('span');
        if (badge) badge.remove();
      });

      btn.classList.add('border-primary', 'ring-2', 'ring-primary/40', 'is-active');

      try {
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-Token': getCsrfToken(),
          },
          body: JSON.stringify({ preset: slug, csrf_token: getCsrfToken() }),
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.success) {
          showToast(data.message, 'success');
          const previewBox = document.getElementById('cover-preview-box');
          const imgWrap = document.getElementById('appearance-cover-img-wrap');
          const img = document.getElementById('appearance-cover-img');
          if (previewBox) {
            previewBox.dataset.coverType = 'image';
          }
          if (imgWrap && img && data.cover_url) {
            img.src = data.cover_url;
            imgWrap.classList.remove('hidden');
          }
        } else {
          showToast(data.error || data.message, 'error');
        }
      } catch (err) {
        showToast(err.message, 'error');
      }
    });
  });

  root.querySelectorAll('.cover-gradient-preset-btn').forEach((btn) => {
    if (btn.dataset.bound === '1') return;
    btn.dataset.bound = '1';

    btn.addEventListener('click', async (e) => {
      e.preventDefault();
      const presetKey = btn.dataset.presetKey;
      const previewBox = document.getElementById('cover-preview-box');

      if (previewBox && presetKey) {
        previewBox.dataset.gradient = presetKey;
        previewBox.dataset.coverType = 'gradient';
        const imgWrap = document.getElementById('appearance-cover-img-wrap');
        if (imgWrap) imgWrap.classList.add('hidden');
      }

      root.querySelectorAll('.cover-gradient-preset-btn').forEach((b) => {
        b.classList.remove('border-primary', 'shadow-lg', 'scale-105');
        b.classList.add('border-transparent');
        const badge = b.querySelector('span');
        if (badge) badge.remove();
      });

      btn.classList.remove('border-transparent');
      btn.classList.add('border-primary', 'shadow-lg', 'scale-105');
      const dot = document.createElement('span');
      dot.className = 'absolute top-1 right-1 w-2.5 h-2.5 rounded-full bg-primary ring-2 ring-white';
      btn.appendChild(dot);

      const endpoint = btn.dataset.endpoint || '';
      if (!endpoint) return;

      try {
        const res = await fetch(endpoint, {
          method: 'PUT',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-Token': getCsrfToken(),
          },
          body: JSON.stringify({
            cover_type: 'gradient',
            cover_gradient: presetKey,
          }),
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.success) {
          showToast(data.message, 'success');
        } else {
          showToast(data.error || data.message, 'error');
        }
      } catch (err) {
        showToast(err.message, 'error');
      }
    });
  });

  const coverInput = root.querySelector ? root.querySelector('#cover-file-input') : document.getElementById('cover-file-input');
  if (coverInput && coverInput.dataset.bound !== '1') {
    coverInput.dataset.bound = '1';
    coverInput.addEventListener('change', async () => {
      if (!coverInput.files || coverInput.files.length === 0) return;
      const file = coverInput.files[0];
      const formData = new FormData();
      formData.append('cover', file);
      formData.append('csrf_token', getCsrfToken());

      const form = coverInput.closest('form') || document.getElementById('cover-upload-form');
      const uploadEndpoint = form?.getAttribute('action') || coverInput.dataset.endpoint || '';
      if (!uploadEndpoint) return;

      try {
        const res = await fetch(uploadEndpoint, {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-Token': getCsrfToken(),
          },
          body: formData,
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.success) {
          showToast(data.message, 'success');
          setTimeout(() => window.location.reload(), 800);
        } else {
          showToast(data.error || data.message, 'error');
        }
      } catch (err) {
        showToast(err.message, 'error');
      }
    });
  }

  const btnRemoveCover = root.querySelector ? root.querySelector('#btn-remove-cover') : document.getElementById('btn-remove-cover');
  if (btnRemoveCover && btnRemoveCover.dataset.bound !== '1') {
    btnRemoveCover.dataset.bound = '1';
    btnRemoveCover.addEventListener('click', async (e) => {
      e.preventDefault();
      const confirmText = btnRemoveCover.dataset.confirm || '';
      const yesText = btnRemoveCover.dataset.swalConfirmYes || '';
      const noText = btnRemoveCover.dataset.swalConfirmNo || '';

      const result = await showModal({
        icon: 'warning',
        title: confirmText,
        showCancelButton: true,
        confirmButtonText: yesText,
        cancelButtonText: noText,
      });

      if (!result.isConfirmed) return;

      const endpoint = btnRemoveCover.dataset.endpoint || '';
      if (!endpoint) return;

      try {
        const res = await fetch(endpoint, {
          method: 'DELETE',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-Token': getCsrfToken(),
          },
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.success) {
          showToast(data.message, 'success');
          setTimeout(() => window.location.reload(), 600);
        } else {
          showToast(data.error || data.message, 'error');
        }
      } catch (err) {
        showToast(err.message, 'error');
      }
    });
  }

  const btnResendEmail = root.querySelector ? root.querySelector('#btn-resend-email-change') : document.getElementById('btn-resend-email-change');
  if (btnResendEmail && btnResendEmail.dataset.bound !== '1') {
    btnResendEmail.dataset.bound = '1';
    btnResendEmail.addEventListener('click', async (e) => {
      e.preventDefault();
      btnResendEmail.disabled = true;

      const endpoint = btnResendEmail.dataset.endpoint || '';
      if (!endpoint) return;

      try {
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-Token': getCsrfToken(),
          },
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.success) {
          showToast(data.message, 'success');
          let seconds = 60;
          const origText = btnResendEmail.innerHTML;
          const interval = setInterval(() => {
            seconds--;
            btnResendEmail.innerText = `(${seconds}s)`;
            if (seconds <= 0) {
              clearInterval(interval);
              btnResendEmail.innerHTML = origText;
              btnResendEmail.disabled = false;
            }
          }, 1000);
        } else {
          showToast(data.error || data.message, 'error');
          btnResendEmail.disabled = false;
        }
      } catch (err) {
        showToast(err.message, 'error');
        btnResendEmail.disabled = false;
      }
    });
  }

  const btnCancelEmail = root.querySelector ? root.querySelector('#btn-cancel-email-change') : document.getElementById('btn-cancel-email-change');
  if (btnCancelEmail && btnCancelEmail.dataset.bound !== '1') {
    btnCancelEmail.dataset.bound = '1';
    btnCancelEmail.addEventListener('click', async (e) => {
      e.preventDefault();
      const confirmText = btnCancelEmail.dataset.confirm || '';
      const yesText = btnCancelEmail.dataset.swalConfirmYes || '';
      const noText = btnCancelEmail.dataset.swalConfirmNo || '';

      const result = await showModal({
        icon: 'question',
        title: confirmText,
        showCancelButton: true,
        confirmButtonText: yesText,
        cancelButtonText: noText,
      });

      if (!result.isConfirmed) return;

      const endpoint = btnCancelEmail.dataset.endpoint || '';
      if (!endpoint) return;

      try {
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-Token': getCsrfToken(),
          },
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.success) {
          showToast(data.message, 'success');
          setTimeout(() => window.location.reload(), 600);
        } else {
          showToast(data.error || data.message, 'error');
        }
      } catch (err) {
        showToast(err.message, 'error');
      }
    });
  }

  root.querySelectorAll('[data-action="friend-accept"]').forEach((btn) => {
    if (btn.dataset.bound === '1') return;
    btn.dataset.bound = '1';

    btn.addEventListener('click', async (e) => {
      e.preventDefault();
      const userId = btn.dataset.userId;
      const endpoint = btn.dataset.endpoint || (userId ? ['/api', 'v1', 'social', 'friends', userId, 'accept'].join('/') : '');
      if (!endpoint) return;

      try {
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-Token': getCsrfToken(),
          },
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.success) {
          showToast(data.message, 'success');
          const row = document.getElementById(`pending-req-${userId}`);
          if (row) row.remove();
          const pendingSection = document.getElementById('pending-friends-section');
          const remaining = document.querySelectorAll('#pending-requests-list .profile-item-card');
          if (pendingSection && remaining.length === 0) {
            pendingSection.remove();
          }
          const pendingBadge = document.querySelector('[data-pending-friend-count]');
          if (pendingBadge) {
            const c = parseInt(pendingBadge.textContent || '1', 10) - 1;
            if (c <= 0) pendingBadge.remove();
            else pendingBadge.textContent = String(c);
          }
          setTimeout(() => window.location.reload(), 600);
        } else {
          showToast(data.error || data.message, 'error');
        }
      } catch (err) {
        showToast(err.message, 'error');
      }
    });
  });

  root.querySelectorAll('[data-action="friend-reject"]').forEach((btn) => {
    if (btn.dataset.bound === '1') return;
    btn.dataset.bound = '1';

    btn.addEventListener('click', async (e) => {
      e.preventDefault();
      const userId = btn.dataset.userId;
      const endpoint = btn.dataset.endpoint || (userId ? ['/api', 'v1', 'social', 'friends', userId, 'reject'].join('/') : '');
      if (!endpoint) return;

      try {
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-Token': getCsrfToken(),
          },
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.success) {
          showToast(data.message, 'success');
          const row = document.getElementById(`pending-req-${userId}`);
          if (row) row.remove();
          const pendingSection = document.getElementById('pending-friends-section');
          const remaining = document.querySelectorAll('#pending-requests-list .profile-item-card');
          if (pendingSection && remaining.length === 0) {
            pendingSection.remove();
          }
          const pendingBadge = document.querySelector('[data-pending-friend-count]');
          if (pendingBadge) {
            const c = parseInt(pendingBadge.textContent || '1', 10) - 1;
            if (c <= 0) pendingBadge.remove();
            else pendingBadge.textContent = String(c);
          }
        } else {
          showToast(data.error || data.message, 'error');
        }
      } catch (err) {
        showToast(err.message, 'error');
      }
    });
  });

  root.querySelectorAll('[data-action="friend-remove"]').forEach((btn) => {
    if (btn.dataset.bound === '1') return;
    btn.dataset.bound = '1';

    btn.addEventListener('click', async (e) => {
      e.preventDefault();
      const userId = btn.dataset.userId;
      const endpoint = btn.dataset.endpoint || (userId ? ['/api', 'v1', 'social', 'friends', userId, 'remove'].join('/') : '');
      if (!endpoint) return;

      const confirmText = btn.dataset.confirm || '';
      const yesText = btn.dataset.swalConfirmYes || '';
      const noText = btn.dataset.swalConfirmNo || '';

      const result = await showModal({
        icon: 'warning',
        title: confirmText,
        showCancelButton: true,
        confirmButtonText: yesText,
        cancelButtonText: noText,
      });

      if (!result.isConfirmed) return;

      try {
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-Token': getCsrfToken(),
          },
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.success) {
          showToast(data.message, 'success');
          const row = document.getElementById(`friend-item-${userId}`);
          if (row) row.remove();
          const badge = document.getElementById('friends-count-badge');
          if (badge) {
            const c = Math.max(0, parseInt(badge.textContent || '0', 10) - 1);
            badge.textContent = String(c);
          }
          const remaining = document.querySelectorAll('#friends-list-container .profile-item-card');
          if (remaining.length === 0) {
            const emptyState = document.getElementById('friends-empty-state');
            if (emptyState) emptyState.classList.remove('hidden');
          }
        } else {
          showToast(data.error || data.message, 'error');
        }
      } catch (err) {
        showToast(err.message, 'error');
      }
    });
  });

  const avatarContainer = (scope.querySelector ? scope : document).querySelector('#avatar-presets-container');
  if (avatarContainer) {
    filterAvatars();
    setupPresetImageLoaders(avatarContainer);
  }

  const bannerContainer = (scope.querySelector ? scope : document).querySelector('#banner-presets-container');
  if (bannerContainer) {
    filterBanners();
    setupPresetImageLoaders(bannerContainer);
  }
};

if (typeof window !== 'undefined') {
  window.initUserSettings = initUserSettings;
}

if (typeof document !== 'undefined') {
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initUserSettings());
  } else {
    initUserSettings();
  }

  document.addEventListener('htmx:afterSwap', (event) => {
    initUserSettings(event.detail?.target instanceof Element ? event.detail.target : document);
  });

  document.addEventListener('htmx:afterSettle', (event) => {
    initUserSettings(event.detail?.target instanceof Element ? event.detail.target : document);
  });

  document.addEventListener('htmx:load', () => {
    initUserSettings();
  });

  document.addEventListener('htmx:historyRestore', () => {
    initUserSettings();
  });

  document.addEventListener('click', (e) => {
    const tabBtn = e.target.closest('.avatar-preset-tab-btn');
    if (tabBtn) {
      const gender = tabBtn.dataset.gender || tabBtn.dataset.target?.replace('avatar-tab-', '');
      if (gender && typeof window !== 'undefined' && typeof window.switchAvatarPresetTab === 'function') {
        e.preventDefault();
        window.switchAvatarPresetTab(gender, tabBtn);
      }
      return;
    }

    const coverTabBtn = e.target.closest('.cover-preset-tab-btn');
    if (coverTabBtn) {
      const tab = coverTabBtn.dataset.tab;
      if (tab && typeof window !== 'undefined' && typeof window.switchCoverPresetTab === 'function') {
        e.preventDefault();
        window.switchCoverPresetTab(tab, coverTabBtn);
      }
      return;
    }

    const bannerFilterBtn = e.target.closest('.banner-filter-btn');
    if (bannerFilterBtn) {
      const category = bannerFilterBtn.dataset.category || 'all';
      e.preventDefault();
      if (typeof window !== 'undefined' && typeof window.switchBannerCategoryTab === 'function') {
        window.switchBannerCategoryTab(category, bannerFilterBtn);
      }
    }
  });
}
})();
