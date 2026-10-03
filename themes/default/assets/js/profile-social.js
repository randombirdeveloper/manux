(() => {
const initProfileSocial = (scope = document) => {
  if (typeof window !== 'undefined' && window.location.hash === '#tab-settings') {
    const manageLink = (scope.querySelector ? scope : document).querySelector('a[data-action="manage-profile"]');
    if (manageLink && manageLink.getAttribute('href')) {
      window.location.replace(manageLink.getAttribute('href'));
      return;
    }
  }

  const getSwal = () => {
    if (typeof window !== 'undefined' && typeof window.getSwalDark === 'function') {
      return window.getSwalDark();
    }
    return typeof window !== 'undefined' && typeof Swal !== 'undefined' ? Swal : null;
  };

  const getFallbackError = () => {
    return (scope.querySelector ? scope : document).querySelector('[data-swal-config]')?.dataset?.swalError || document.querySelector('[data-swal-config]')?.dataset?.swalError || '';
  };

  const showToast = (message, icon = 'success') => {
    const finalMsg = message || (icon === 'error' ? getFallbackError() : '');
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

  const root = scope.querySelector ? scope : document;

  const renderFollowState = (btn, isFollowing, count) => {
    btn.dataset.following = isFollowing ? '1' : '0';
    const labelSpan = btn.querySelector('.social-btn-label');
    const iconEl = btn.querySelector('i');
    if (isFollowing) {
      if (labelSpan) labelSpan.textContent = btn.dataset.textUnfollow || '';
      btn.classList.remove('btn--primary');
      btn.classList.add('btn--outline');
      if (iconEl) iconEl.className = 'w-4 text-center fa-solid fa-user-minus mr-1.5';
    } else {
      if (labelSpan) labelSpan.textContent = btn.dataset.textFollow || '';
      btn.classList.remove('btn--outline');
      btn.classList.add('btn--primary');
      if (iconEl) iconEl.className = 'w-4 text-center fa-solid fa-user-plus mr-1.5';
    }
    if (typeof count === 'number' && !isNaN(count)) {
      document.querySelectorAll('[data-follower-count], [data-tab-count="followers"]').forEach((el) => {
        el.textContent = String(count);
      });
    }
  };

  root.querySelectorAll('[data-action="follow-toggle"]').forEach((btn) => {
    if (btn.dataset.bound === '1') return;
    btn.dataset.bound = '1';

    btn.addEventListener('click', async (e) => {
      e.preventDefault();
      if (btn.disabled) return;

      const userId = btn.dataset.userId;
      const wasFollowing = btn.dataset.following === '1';
      const willFollow = !wasFollowing;
      const followTpl = window.__appConfig?.api?.socialFollowTemplate || '';
      const unfollowTpl = window.__appConfig?.api?.socialUnfollowTemplate || '';
      const endpoint = wasFollowing ? unfollowTpl.replace(':id', encodeURIComponent(userId)) : followTpl.replace(':id', encodeURIComponent(userId));
      if (!endpoint) return;
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

      const countEl = document.querySelector('[data-follower-count]');
      const prevCount = countEl ? parseInt(countEl.textContent || '0', 10) : 0;
      const optimisticCount = willFollow ? prevCount + 1 : Math.max(0, prevCount - 1);

      btn.disabled = true;
      renderFollowState(btn, willFollow, optimisticCount);

      try {
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken,
          },
        });

        const rawData = await res.json();
        const payload = (rawData && typeof rawData.data === 'object' && rawData.data !== null) ? rawData.data : rawData;
        if (res.ok && (rawData.success || payload.success)) {
          const finalFollowing = typeof payload.following === 'boolean' ? payload.following : (typeof rawData.following === 'boolean' ? rawData.following : willFollow);
          const finalCount = typeof payload.follower_count !== 'undefined' ? parseInt(payload.follower_count, 10) : (typeof rawData.follower_count !== 'undefined' ? parseInt(rawData.follower_count, 10) : optimisticCount);
          renderFollowState(btn, finalFollowing, finalCount);
          if (window.ProfileTabs && typeof window.ProfileTabs.invalidateTab === 'function') {
            window.ProfileTabs.invalidateTab('followers');
          }
          showToast(payload.message || rawData.message || '', 'success');
        } else {
          throw new Error(payload.error || payload.message || rawData.error || rawData.message || '');
        }
      } catch (err) {
        renderFollowState(btn, wasFollowing, prevCount);
        showToast(btn.dataset.errorText || '', 'error');
      } finally {
        btn.disabled = false;
      }
    });
  });

  root.querySelectorAll('[data-action="friend-request"]').forEach((btn) => {
    if (btn.dataset.bound === '1') return;
    btn.dataset.bound = '1';

    btn.addEventListener('click', async (e) => {
      e.preventDefault();
      const userId = btn.dataset.userId;
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

      try {
        btn.disabled = true;
        const tpl = window.__appConfig?.api?.socialFriendRequestTemplate || '';
        const endpoint = btn.dataset.endpoint || (tpl ? tpl.replace(':id', encodeURIComponent(userId)) : '');
        if (!endpoint) return;
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken,
          },
        });

        const data = await res.json();
        if (res.ok && data.success) {
          const labelSpan = btn.querySelector('.social-btn-label');
          if (labelSpan) labelSpan.textContent = btn.dataset.textPending || '';
          btn.classList.remove('btn--primary');
          btn.classList.add('btn--ghost');
          showToast(data.message || '', 'success');
        } else {
          showToast(data.error || data.message || '', 'error');
          btn.disabled = false;
        }
      } catch (err) {
        showToast(btn.dataset.errorText || '', 'error');
        btn.disabled = false;
      }
    });
  });

  root.querySelectorAll('[data-action="friend-accept"]').forEach((btn) => {
    if (btn.dataset.bound === '1') return;
    btn.dataset.bound = '1';

    btn.addEventListener('click', async (e) => {
      e.preventDefault();
      const requestId = btn.dataset.requestId;
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

      try {
        btn.disabled = true;
        const tpl = window.__appConfig?.api?.socialFriendAcceptTemplate || '';
        const endpoint = btn.dataset.endpoint || (tpl ? tpl.replace(':id', encodeURIComponent(requestId)) : '');
        if (!endpoint) return;
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken,
          },
        });

        const data = await res.json();
        if (res.ok && data.success) {
          const item = btn.closest('.profile-request-item');
          if (item) {
            item.remove();
          } else if (btn.closest('.profile-header__actions')) {
            window.location.reload();
          }
          showToast(data.message || '', 'success');
        } else {
          showToast(data.error || data.message || '', 'error');
          btn.disabled = false;
        }
      } catch (err) {
        showToast(btn.dataset.errorText || '', 'error');
        btn.disabled = false;
      }
    });
  });

  root.querySelectorAll('[data-action="friend-reject"]').forEach((btn) => {
    if (btn.dataset.bound === '1') return;
    btn.dataset.bound = '1';

    btn.addEventListener('click', async (e) => {
      e.preventDefault();
      const requestId = btn.dataset.requestId;
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

      try {
        btn.disabled = true;
        const tpl = window.__appConfig?.api?.socialFriendRejectTemplate || '';
        const endpoint = btn.dataset.endpoint || (tpl ? tpl.replace(':id', encodeURIComponent(requestId)) : '');
        if (!endpoint) return;
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken,
          },
        });

        const data = await res.json();
        if (res.ok && data.success) {
          const item = btn.closest('.profile-request-item');
          if (item) {
            item.remove();
          } else {
            window.location.reload();
          }
          showToast(data.message || '', 'info');
        } else {
          showToast(data.error || data.message || '', 'error');
          btn.disabled = false;
        }
      } catch (err) {
        showToast(btn.dataset.errorText || '', 'error');
        btn.disabled = false;
      }
    });
  });

  root.querySelectorAll('[data-action="friend-remove"]').forEach((btn) => {
    if (btn.dataset.bound === '1') return;
    btn.dataset.bound = '1';

    btn.addEventListener('click', async (e) => {
      e.preventDefault();
      const userId = btn.dataset.userId;
      const confirmText = btn.dataset.confirmText || document.querySelector('[data-swal-config]')?.dataset?.swalWarning || '';
      const swal = getSwal();

      if (swal) {
        const result = await swal.fire({
          title: confirmText,
          icon: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#eb1536',
          cancelButtonColor: '#374151',
          confirmButtonText: btn.dataset.confirmYes || document.querySelector('[data-swal-config]')?.dataset?.swalConfirmYes || '',
          cancelButtonText: btn.dataset.confirmNo || document.querySelector('[data-swal-config]')?.dataset?.swalCancel || '',
        });
        if (!result.isConfirmed) {
          return;
        }
      }

      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

      try {
        btn.disabled = true;
        const tpl = window.__appConfig?.api?.socialFriendRemoveTemplate || '';
        const endpoint = btn.dataset.endpoint || (tpl ? tpl.replace(':id', encodeURIComponent(userId)) : '');
        if (!endpoint) return;
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken,
          },
        });

        const data = await res.json();
        if (res.ok && data.success) {
          showToast(data.message || '', 'success');
          setTimeout(() => window.location.reload(), 800);
        } else {
          showToast(data.error || data.message || '', 'error');
          btn.disabled = false;
        }
      } catch (err) {
        showToast(btn.dataset.errorText || '', 'error');
        btn.disabled = false;
      }
    });
  });

  const privacyForm = root.querySelector ? root.querySelector('#profile-privacy-form') : document.getElementById('profile-privacy-form');
  if (privacyForm && privacyForm.dataset.bound !== '1') {
    privacyForm.dataset.bound = '1';
    privacyForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const formData = new FormData(privacyForm);
      const payload = {
        dm_privacy: formData.get('dm_privacy'),
        birthday_visibility: formData.get('birthday_visibility'),
        friends_visibility: formData.get('friends_visibility'),
        show_profile_visitors: formData.get('show_profile_visitors') ? 1 : 0,
      };

      const birthdayVal = formData.get('birthday');
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

      try {
        const submitBtn = privacyForm.querySelector('button[type="submit"]');
        if (submitBtn) submitBtn.disabled = true;

        const privacyEndpoint = window.__appConfig?.api?.socialPrivacy || '';
        if (!privacyEndpoint) return;
        const res = await fetch(privacyEndpoint, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken,
          },
          body: JSON.stringify(payload),
        });

        if (birthdayVal !== null) {
          const birthdayEndpoint = window.__appConfig?.api?.socialBirthday || '';
          if (birthdayEndpoint) {
            await fetch(birthdayEndpoint, {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken,
              },
              body: JSON.stringify({ birthday: birthdayVal }),
            });
          }
        }

        const data = await res.json();
        if (res.ok && data.success) {
          showToast(data.message || '', 'success');
        } else {
          showToast(data.error || data.message || '', 'error');
        }
        if (submitBtn) submitBtn.disabled = false;
      } catch (err) {
        showToast(privacyForm.dataset.errorText || '', 'error');
        const submitBtn = privacyForm.querySelector('button[type="submit"]');
        if (submitBtn) submitBtn.disabled = false;
      }
    });
  }

  const btnToggleCover = root.querySelector ? root.querySelector('#btn-toggle-cover-picker') : document.getElementById('btn-toggle-cover-picker');
  const btnCloseCover = root.querySelector ? root.querySelector('#btn-close-cover-picker') : document.getElementById('btn-close-cover-picker');
  const coverPanel = root.querySelector ? root.querySelector('#profile-cover-picker-panel') : document.getElementById('profile-cover-picker-panel');
  const btnRemoveCustomCover = root.querySelector ? root.querySelector('#btn-remove-custom-cover') : document.getElementById('btn-remove-custom-cover');

  if (btnToggleCover && coverPanel && btnToggleCover.dataset.bound !== '1') {
    btnToggleCover.dataset.bound = '1';
    btnToggleCover.addEventListener('click', () => {
      const isHidden = coverPanel.classList.toggle('hidden');
      btnToggleCover.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
    });
  }

  if (btnCloseCover && coverPanel && btnCloseCover.dataset.bound !== '1') {
    btnCloseCover.dataset.bound = '1';
    btnCloseCover.addEventListener('click', () => {
      coverPanel.classList.add('hidden');
      if (btnToggleCover) {
        btnToggleCover.setAttribute('aria-expanded', 'false');
      }
    });
  }

  const switchProfileCoverTab = (tab, btn) => {
    const doc = (btn && btn.ownerDocument) ? btn.ownerDocument : document;
    const container = btn ? (btn.closest('#profile-cover-picker-panel') || doc) : doc;
    const tabs = container.querySelectorAll('.profile-cover-tab-btn');
    tabs.forEach((b) => {
      b.classList.remove('btn--primary', 'is-active');
      b.classList.add('btn--outline');
      b.setAttribute('aria-selected', 'false');
    });
    if (btn) {
      btn.classList.remove('btn--outline');
      btn.classList.add('btn--primary', 'is-active');
      btn.setAttribute('aria-selected', 'true');
    } else {
      const target = container.querySelector(`.profile-cover-tab-btn[data-cover-tab="${tab}"]`);
      if (target) {
        target.classList.remove('btn--outline');
        target.classList.add('btn--primary', 'is-active');
        target.setAttribute('aria-selected', 'true');
      }
    }
    const animePane = container.querySelector('#profile-cover-tab-anime-manga') || doc.getElementById('profile-cover-tab-anime-manga');
    const gradientsPane = container.querySelector('#profile-cover-tab-gradients') || doc.getElementById('profile-cover-tab-gradients');
    if (tab === 'anime-manga') {
      if (animePane) animePane.classList.remove('hidden');
      if (gradientsPane) gradientsPane.classList.add('hidden');
    } else {
      if (animePane) animePane.classList.add('hidden');
      if (gradientsPane) gradientsPane.classList.remove('hidden');
    }
  };

  const setupPresetImageLoaders = (scope) => {
    if (!scope) return;
    const images = scope.querySelectorAll('img');
    images.forEach((img) => {
      const handleLoad = () => {
        img.classList.add('preset-img-loaded');
        const parentBtn = img.closest('.avatar-preset-select-btn, .profile-banner-preset-btn, .banner-preset-select-btn');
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

  const BANNER_CHUNK_SIZE = 16;
  let bannerRenderedCount = BANNER_CHUNK_SIZE;
  let matchingBannerItems = [];

  const renderVisibleBannerChunks = () => {
    matchingBannerItems.forEach((item, index) => {
      if (index < bannerRenderedCount) {
        item.classList.remove('preset-chunk-hidden');
      } else {
        item.classList.add('preset-chunk-hidden');
      }
    });
  };

  const filterProfileBanners = (container) => {
    const parent = container || document;
    const searchInput = parent.querySelector('#profile-banner-search');
    const query = searchInput ? (searchInput.value || '').trim().toLocaleLowerCase('tr') : '';
    const activeCategoryBtn = parent.querySelector('.profile-banner-filter-btn.btn--primary');
    const category = activeCategoryBtn ? (activeCategoryBtn.dataset.category || 'all') : 'all';
    const clearBtn = parent.querySelector('#profile-banner-search-clear');
    if (clearBtn) {
      if (query.length > 0) {
        clearBtn.classList.remove('hidden');
      } else {
        clearBtn.classList.add('hidden');
      }
    }
    const bannerItems = parent.querySelectorAll('.profile-banner-preset-btn');
    matchingBannerItems = [];
    bannerItems.forEach((item) => {
      const matchCat = (category === 'all' || item.dataset.category === category);
      const title = (item.dataset.title || item.getAttribute('title') || '').toLocaleLowerCase('tr');
      const slug = (item.dataset.presetSlug || '').toLocaleLowerCase('tr');
      const matchSearch = query === '' || title.includes(query) || slug.includes(query);
      if (matchCat && matchSearch) {
        item.classList.remove('hidden');
        matchingBannerItems.push(item);
      } else {
        item.classList.add('hidden');
        item.classList.remove('preset-chunk-hidden');
      }
    });

    bannerRenderedCount = BANNER_CHUNK_SIZE;
    renderVisibleBannerChunks();

    const bannerContainer = parent.querySelector('#profile-banner-presets-container');
    if (bannerContainer) {
      bannerContainer.scrollTop = 0;
      setupPresetImageLoaders(bannerContainer);
      if (bannerContainer.dataset.scrollBound !== '1') {
        bannerContainer.dataset.scrollBound = '1';
        bannerContainer.addEventListener('scroll', () => {
          if (bannerContainer.scrollTop + bannerContainer.clientHeight >= bannerContainer.scrollHeight - 60) {
            if (bannerRenderedCount < matchingBannerItems.length) {
              bannerRenderedCount = Math.min(bannerRenderedCount + BANNER_CHUNK_SIZE, matchingBannerItems.length);
              renderVisibleBannerChunks();
            }
          }
        }, { passive: true });
      }
    }

    const emptyState = parent.querySelector('#profile-banner-empty');
    if (emptyState) {
      if (matchingBannerItems.length === 0) {
        emptyState.classList.remove('hidden');
      } else {
        emptyState.classList.add('hidden');
      }
    }
  };

  const switchProfileBannerFilter = (category, btn) => {
    const doc = (btn && btn.ownerDocument) ? btn.ownerDocument : document;
    const container = btn ? (btn.closest('#profile-cover-picker-panel') || doc) : doc;
    const filterBtns = container.querySelectorAll('.profile-banner-filter-btn');
    filterBtns.forEach((b) => {
      b.classList.remove('btn--primary');
      b.classList.add('btn--outline');
    });
    if (btn) {
      btn.classList.remove('btn--outline');
      btn.classList.add('btn--primary');
    } else {
      const target = container.querySelector(`.profile-banner-filter-btn[data-category="${category}"]`);
      if (target) {
        target.classList.remove('btn--outline');
        target.classList.add('btn--primary');
      }
    }
    filterProfileBanners(container);
  };

  if (typeof window !== 'undefined') {
    window.switchProfileCoverTab = switchProfileCoverTab;
    window.switchProfileBannerFilter = switchProfileBannerFilter;
  }

  const profileCoverTabBtns = root.querySelectorAll('.profile-cover-tab-btn');
  profileCoverTabBtns.forEach((btn) => {
    if (btn.dataset.bound === '1') return;
    btn.dataset.bound = '1';
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      const tab = btn.dataset.coverTab || 'anime-manga';
      switchProfileCoverTab(tab, btn);
    });
  });

  const bannerFilterBtns = root.querySelectorAll('.profile-banner-filter-btn');
  bannerFilterBtns.forEach((btn) => {
    if (btn.dataset.bound === '1') return;
    btn.dataset.bound = '1';
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      const category = btn.dataset.category || 'all';
      switchProfileBannerFilter(category, btn);
    });
  });

  const bannerSearchInput = root.querySelector ? root.querySelector('#profile-banner-search') : document.getElementById('profile-banner-search');
  const bannerSearchClear = root.querySelector ? root.querySelector('#profile-banner-search-clear') : document.getElementById('profile-banner-search-clear');
  if (bannerSearchInput && bannerSearchInput.dataset.bound !== '1') {
    bannerSearchInput.dataset.bound = '1';
    bannerSearchInput.addEventListener('input', () => {
      filterProfileBanners(bannerSearchInput.closest('#profile-cover-picker-panel') || root);
    });
  }
  if (bannerSearchClear && bannerSearchClear.dataset.bound !== '1') {
    bannerSearchClear.dataset.bound = '1';
    bannerSearchClear.addEventListener('click', () => {
      if (bannerSearchInput) {
        bannerSearchInput.value = '';
        bannerSearchInput.focus();
      }
      filterProfileBanners(bannerSearchClear.closest('#profile-cover-picker-panel') || root);
    });
  }

  const bannerPresetBtns = root.querySelectorAll('.profile-banner-preset-btn');
  bannerPresetBtns.forEach((btn) => {
    if (btn.dataset.bound === '1') return;
    btn.dataset.bound = '1';
    btn.addEventListener('click', async (e) => {
      e.preventDefault();
      const slug = btn.dataset.presetSlug;
      if (!slug) return;
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

      try {
        const endpoint = window.__appConfig?.api?.socialCoverPreset || '/api/v1/social/cover/preset';
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-Token': csrfToken,
          },
          body: JSON.stringify({ preset: slug, csrf_token: csrfToken }),
        });

        const data = await res.json().catch(() => ({}));
        if (res.ok && data.success) {
          const currentBanner = root.querySelector ? root.querySelector('#profile-cover-banner') : document.getElementById('profile-cover-banner');
          const currentImg = root.querySelector ? root.querySelector('#profile-cover-img') : document.getElementById('profile-cover-img');
          if (currentBanner) {
            currentBanner.dataset.coverType = 'image';
          }
          if (currentImg && data.cover_url) {
            currentImg.src = data.cover_url;
          }

          bannerPresetBtns.forEach((b) => {
            b.classList.remove('border-primary', 'ring-2', 'ring-primary/40', 'is-active');
            const badge = b.querySelector('.profile-banner-check-badge');
            if (badge) badge.remove();
          });

          const gradientItems = root.querySelectorAll('.gradient-picker-item');
          gradientItems.forEach((el) => el.classList.remove('is-active'));

          btn.classList.add('border-primary', 'ring-2', 'ring-primary/40', 'is-active');
          const badge = document.createElement('span');
          badge.className = 'profile-banner-check-badge';
          badge.innerHTML = '<i class="fa-solid fa-check"></i>';
          btn.appendChild(badge);

          if (btnRemoveCustomCover) {
            btnRemoveCustomCover.classList.remove('hidden');
          }
          showToast(data.message || '', 'success');
        } else {
          showToast(data.error || data.message || '', 'error');
        }
      } catch (err) {
        showToast('', 'error');
      }
    });
  });

  const gradientItems = root.querySelectorAll('.gradient-picker-item');
  gradientItems.forEach((item) => {
    if (item.dataset.bound === '1') return;
    item.dataset.bound = '1';

    item.addEventListener('click', async () => {
      const gradientKey = item.dataset.gradientKey;
      if (!gradientKey) return;
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

      try {
        const coverEndpoint = window.__appConfig?.api?.socialCover || '';
        if (!coverEndpoint) return;
        const res = await fetch(coverEndpoint, {
          method: 'PUT',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken,
          },
          body: JSON.stringify({
            cover_type: 'gradient',
            cover_gradient: gradientKey,
          }),
        });

        const data = await res.json();
        if (res.ok && data.success) {
          const currentBanner = root.querySelector ? root.querySelector('#profile-cover-banner') : document.getElementById('profile-cover-banner');
          if (currentBanner) {
            currentBanner.dataset.gradient = data.cover_gradient || gradientKey;
            currentBanner.dataset.coverType = 'gradient';
          }
          gradientItems.forEach((el) => el.classList.remove('is-active'));
          item.classList.add('is-active');
          if (btnRemoveCustomCover) {
            btnRemoveCustomCover.classList.add('hidden');
          }
          showToast(data.message || '', 'success');
        } else {
          showToast(data.error || data.message || '', 'error');
        }
      } catch (err) {
        showToast('', 'error');
      }
    });
  });

  if (btnRemoveCustomCover && btnRemoveCustomCover.dataset.bound !== '1') {
    btnRemoveCustomCover.dataset.bound = '1';
    btnRemoveCustomCover.addEventListener('click', async () => {
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
      try {
        btnRemoveCustomCover.disabled = true;
        const coverEndpoint = window.__appConfig?.api?.socialCover || '';
        if (!coverEndpoint) return;
        const res = await fetch(coverEndpoint, {
          method: 'PUT',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken,
          },
          body: JSON.stringify({
            cover_type: 'gradient',
            cover_gradient: 'sunset_blaze',
          }),
        });

        const data = await res.json();
        if (res.ok && data.success) {
          const currentBanner = root.querySelector ? root.querySelector('#profile-cover-banner') : document.getElementById('profile-cover-banner');
          if (currentBanner) {
            currentBanner.dataset.gradient = 'sunset_blaze';
            currentBanner.dataset.coverType = 'gradient';
          }
          gradientItems.forEach((el) => {
            if (el.dataset.gradientKey === 'sunset_blaze') {
              el.classList.add('is-active');
            } else {
              el.classList.remove('is-active');
            }
          });
          const bannerPresetBtns = root.querySelectorAll('.profile-banner-preset-btn');
          bannerPresetBtns.forEach((b) => {
            b.classList.remove('border-primary', 'ring-2', 'ring-primary/40', 'is-active');
            b.classList.add('border-base-300');
            const badge = b.querySelector('.profile-banner-check-badge');
            if (badge) badge.remove();
          });
          btnRemoveCustomCover.classList.add('hidden');
          showToast(data.message || '', 'success');
        } else {
          showToast(data.error || data.message || '', 'error');
        }
      } catch (err) {
        showToast('', 'error');
      } finally {
        btnRemoveCustomCover.disabled = false;
      }
    });
  }

  const coverInput = root.querySelector ? root.querySelector('#profile-cover-input') : document.getElementById('profile-cover-input');
  if (coverInput && coverInput.dataset.bound !== '1') {
    coverInput.dataset.bound = '1';
    coverInput.addEventListener('change', async () => {
      const file = coverInput.files?.[0];
      if (!file) return;

      const formData = new FormData();
      formData.append('cover', file);
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

      try {
        const coverUploadEndpoint = window.__appConfig?.api?.socialCoverUpload || '';
        if (!coverUploadEndpoint) return;
        const res = await fetch(coverUploadEndpoint, {
          method: 'POST',
          headers: {
            'X-CSRF-Token': csrfToken,
          },
          body: formData,
        });

        const data = await res.json();
        if (res.ok && data.success) {
          const currentBanner = root.querySelector ? root.querySelector('#profile-cover-banner') : document.getElementById('profile-cover-banner');
          const currentImg = root.querySelector ? root.querySelector('#profile-cover-img') : document.getElementById('profile-cover-img');
          if (currentBanner) {
            currentBanner.dataset.coverType = 'image';
          }
          if (currentImg && data.cover_url) {
            currentImg.src = data.cover_url;
          }
          gradientItems.forEach((el) => el.classList.remove('is-active'));
          const bannerPresetBtns = root.querySelectorAll('.profile-banner-preset-btn');
          bannerPresetBtns.forEach((b) => {
            b.classList.remove('border-primary', 'ring-2', 'ring-primary/40', 'is-active');
            b.classList.add('border-base-300');
            const badge = b.querySelector('.profile-banner-check-badge');
            if (badge) badge.remove();
          });
          if (btnRemoveCustomCover) {
            btnRemoveCustomCover.classList.remove('hidden');
          }
          showToast(data.message || '', 'success');
        } else {
          showToast(data.error || data.message || '', 'error');
        }
      } catch (err) {
        showToast('', 'error');
      } finally {
        coverInput.value = '';
      }
    });
  }

  const avatarInput = root.querySelector ? root.querySelector('#profile-avatar-input') : document.getElementById('profile-avatar-input');
  const avatarImg = root.querySelector ? root.querySelector('#profile-avatar-img') : document.getElementById('profile-avatar-img');
  const avatarFallback = root.querySelector ? root.querySelector('#profile-avatar-fallback') : document.getElementById('profile-avatar-fallback');

  if (avatarImg && !avatarImg.__errorBound) {
    avatarImg.__errorBound = true;
    if (avatarImg.complete && avatarImg.naturalWidth === 0 && avatarImg.src) {
      avatarImg.classList.add('hidden');
      if (avatarFallback) {
        avatarFallback.classList.remove('hidden');
      }
    } else {
      avatarImg.addEventListener('error', () => {
        avatarImg.classList.add('hidden');
        if (avatarFallback) {
          avatarFallback.classList.remove('hidden');
        }
      });
    }
  }

  if (avatarInput && avatarInput.dataset.bound !== '1') {
    avatarInput.dataset.bound = '1';
    avatarInput.addEventListener('change', async () => {
      const file = avatarInput.files?.[0];
      if (!file) return;

      const formData = new FormData();
      formData.append('avatar', file);
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

      try {
        const avatarUploadEndpoint = window.__appConfig?.api?.socialAvatarUpload || '';
        if (!avatarUploadEndpoint) return;
        const res = await fetch(avatarUploadEndpoint, {
          method: 'POST',
          headers: {
            'X-CSRF-Token': csrfToken,
          },
          body: formData,
        });

        const data = await res.json();
        if (res.ok && data.success) {
          if (avatarImg && data.avatar_url) {
            avatarImg.src = data.avatar_url;
            avatarImg.classList.remove('hidden');
            avatarImg.onerror = () => {
              avatarImg.classList.add('hidden');
              if (avatarFallback) {
                avatarFallback.classList.remove('hidden');
              }
            };
          }
          if (avatarFallback) {
            avatarFallback.classList.add('hidden');
          }
          const navAvatar = document.querySelector('.navbar .avatar img');
          if (navAvatar && data.avatar_url) {
            navAvatar.src = data.avatar_url;
          }
          showToast(data.message || '', 'success');
        } else {
          showToast(data.error || data.message || '', 'error');
        }
      } catch (err) {
        showToast('', 'error');
      } finally {
        avatarInput.value = '';
      }
    });
  }

  const avatarModal = root.querySelector ? root.querySelector('#profile-avatar-picker-modal') : document.getElementById('profile-avatar-picker-modal');
  const btnToggleAvatarModal = root.querySelector ? root.querySelector('#btn-toggle-avatar-modal') : document.getElementById('btn-toggle-avatar-modal');

  const openAvatarModal = () => {
    if (!avatarModal) return;
    avatarModal.removeAttribute('inert');
    avatarModal.classList.remove('hidden');
    avatarModal.removeAttribute('hidden');
    avatarModal.setAttribute('aria-hidden', 'false');
    document.body.classList.add('overflow-hidden');
    setupPresetImageLoaders(avatarModal);
    const search = avatarModal.querySelector('#modal-avatar-search');
    if (search) {
      setTimeout(() => search.focus(), 80);
    }
  };

  const closeAvatarModal = () => {
    if (!avatarModal) return;
    if (typeof document !== 'undefined' && document.activeElement && avatarModal.contains(document.activeElement)) {
      document.activeElement.blur();
    }
    if (btnToggleAvatarModal && typeof btnToggleAvatarModal.focus === 'function') {
      btnToggleAvatarModal.focus();
    }
    avatarModal.setAttribute('inert', '');
    avatarModal.setAttribute('aria-hidden', 'true');
    avatarModal.setAttribute('hidden', '');
    avatarModal.classList.add('hidden');
    document.body.classList.remove('overflow-hidden');
  };

  if (btnToggleAvatarModal && btnToggleAvatarModal.dataset.bound !== '1') {
    btnToggleAvatarModal.dataset.bound = '1';
    btnToggleAvatarModal.addEventListener('click', (e) => {
      e.preventDefault();
      openAvatarModal();
    });
  }

  if (avatarModal && avatarModal.dataset.bound !== '1') {
    avatarModal.dataset.bound = '1';

    avatarModal.querySelectorAll('[data-action="close-avatar-modal"]').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        closeAvatarModal();
      });
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !avatarModal.classList.contains('hidden')) {
        closeAvatarModal();
      }
    });

    const modalTabBtns = avatarModal.querySelectorAll('.profile-avatar-modal-tab-btn');
    const presetsPane = avatarModal.querySelector('#profile-avatar-tab-presets');
    const uploadPane = avatarModal.querySelector('#profile-avatar-tab-upload');

    modalTabBtns.forEach((tabBtn) => {
      tabBtn.addEventListener('click', (e) => {
        e.preventDefault();
        const tab = tabBtn.dataset.avatarTab;
        modalTabBtns.forEach((b) => {
          b.classList.remove('btn--primary', 'is-active');
          b.classList.add('btn--outline');
          b.setAttribute('aria-selected', 'false');
        });
        tabBtn.classList.remove('btn--outline');
        tabBtn.classList.add('btn--primary', 'is-active');
        tabBtn.setAttribute('aria-selected', 'true');

        if (tab === 'presets') {
          if (presetsPane) presetsPane.classList.remove('hidden');
          if (uploadPane) uploadPane.classList.add('hidden');
        } else {
          if (presetsPane) presetsPane.classList.add('hidden');
          if (uploadPane) uploadPane.classList.remove('hidden');
        }
      });
    });

    const modalPresetsGrid = avatarModal.querySelector('#modal-avatar-presets-grid');
    const modalSearchInput = avatarModal.querySelector('#modal-avatar-search');
    const modalSearchClear = avatarModal.querySelector('#modal-avatar-search-clear');
    const modalFilterBtns = avatarModal.querySelectorAll('.profile-avatar-filter-btn');
    const modalPresetItems = avatarModal.querySelectorAll('.avatar-preset-item');
    const modalEmptyState = avatarModal.querySelector('#modal-avatar-empty-state');

    const AVATAR_CHUNK_SIZE = 24;
    let modalAvatarRenderedCount = AVATAR_CHUNK_SIZE;
    let matchingModalAvatars = [];

    const renderVisibleModalAvatarChunks = () => {
      matchingModalAvatars.forEach((item, index) => {
        if (index < modalAvatarRenderedCount) {
          item.classList.remove('preset-chunk-hidden');
        } else {
          item.classList.add('preset-chunk-hidden');
        }
      });
    };

    const filterModalAvatars = () => {
      const query = (modalSearchInput ? modalSearchInput.value : '').trim().toLocaleLowerCase('tr');
      const activeGenderBtn = avatarModal.querySelector('.profile-avatar-filter-btn.btn--primary');
      const activeGender = activeGenderBtn ? (activeGenderBtn.dataset.gender || 'all') : 'all';

      if (modalSearchClear) {
        if (query.length > 0) {
          modalSearchClear.classList.remove('hidden');
        } else {
          modalSearchClear.classList.add('hidden');
        }
      }

      matchingModalAvatars = [];
      modalPresetItems.forEach((item) => {
        const itemGender = item.dataset.gender || '';
        const itemName = (item.dataset.name || '').toLocaleLowerCase('tr');
        const itemSlug = (item.dataset.slug || '').toLocaleLowerCase('tr');
        const matchGender = (activeGender === 'all' || itemGender === activeGender);
        const matchQuery = (query === '' || itemName.includes(query) || itemSlug.includes(query));

        if (matchGender && matchQuery) {
          item.classList.remove('hidden');
          matchingModalAvatars.push(item);
        } else {
          item.classList.add('hidden');
          item.classList.remove('preset-chunk-hidden');
        }
      });

      modalAvatarRenderedCount = AVATAR_CHUNK_SIZE;
      renderVisibleModalAvatarChunks();

      if (modalPresetsGrid) {
        modalPresetsGrid.scrollTop = 0;
        setupPresetImageLoaders(modalPresetsGrid);

        if (modalPresetsGrid.dataset.gridNavBound !== '1') {
          modalPresetsGrid.dataset.gridNavBound = '1';

          const getVisibleButtons = () => {
            return Array.from(modalPresetsGrid.querySelectorAll('.avatar-preset-select-btn')).filter((btn) => {
              const item = btn.closest('.avatar-preset-item') || btn;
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

          modalPresetsGrid.addEventListener('keydown', (e) => {
            const navKeys = ['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End', 'PageUp', 'PageDown', 'Enter', ' '];
            if (!navKeys.includes(e.key)) return;

            const visibleButtons = getVisibleButtons();
            if (!visibleButtons.length) return;

            const currentFocused = document.activeElement;
            let currentIndex = visibleButtons.indexOf(currentFocused);
            if (currentIndex === -1) {
              const activeBtn = modalPresetsGrid.querySelector('.avatar-preset-select-btn.is-active');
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
            const totalCount = matchingModalAvatars.length || visibleButtons.length;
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

            if (targetIndex >= modalAvatarRenderedCount && modalAvatarRenderedCount < totalCount) {
              modalAvatarRenderedCount = Math.min(Math.max(modalAvatarRenderedCount + AVATAR_CHUNK_SIZE, targetIndex + 1), totalCount);
              renderVisibleModalAvatarChunks();
              setupPresetImageLoaders(modalPresetsGrid);
            }

            const updatedButtons = getVisibleButtons();
            const targetBtn = updatedButtons[targetIndex] || updatedButtons[updatedButtons.length - 1];
            if (targetBtn) {
              targetBtn.focus();
              targetBtn.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: 'smooth' });
              const name = targetBtn.dataset.presetName;
              const activeNameSpan = avatarModal.querySelector('#modal-avatar-active-name');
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

          modalPresetsGrid.addEventListener('mousedown', (e) => {
            if (e.target.closest('button, input, a')) return;
            isMouseDown = true;
            startY = e.pageY - modalPresetsGrid.offsetTop;
            startX = e.pageX - modalPresetsGrid.offsetLeft;
            scrollTop = modalPresetsGrid.scrollTop;
            scrollLeft = modalPresetsGrid.scrollLeft;
          });

          modalPresetsGrid.addEventListener('mouseleave', () => {
            isMouseDown = false;
          });

          modalPresetsGrid.addEventListener('mouseup', () => {
            isMouseDown = false;
          });

          modalPresetsGrid.addEventListener('mousemove', (e) => {
            if (!isMouseDown) return;
            e.preventDefault();
            const y = e.pageY - modalPresetsGrid.offsetTop;
            const x = e.pageX - modalPresetsGrid.offsetLeft;
            modalPresetsGrid.scrollTop = scrollTop - (y - startY) * 1.2;
            modalPresetsGrid.scrollLeft = scrollLeft - (x - startX) * 1.2;
          });
        }

        if (modalPresetsGrid.dataset.scrollBound !== '1') {
          modalPresetsGrid.dataset.scrollBound = '1';
          modalPresetsGrid.addEventListener('scroll', () => {
            if (modalPresetsGrid.scrollTop + modalPresetsGrid.clientHeight >= modalPresetsGrid.scrollHeight - 80) {
              if (modalAvatarRenderedCount < matchingModalAvatars.length) {
                modalAvatarRenderedCount = Math.min(modalAvatarRenderedCount + AVATAR_CHUNK_SIZE, matchingModalAvatars.length);
                renderVisibleModalAvatarChunks();
              }
            }
          }, { passive: true });
        }
      }

      if (modalEmptyState) {
        if (matchingModalAvatars.length === 0) {
          modalEmptyState.classList.remove('hidden');
        } else {
          modalEmptyState.classList.add('hidden');
        }
      }
    };

    let modalSearchTimer = null;
    let modalSearchRaf = null;
    const scheduleFilterModalAvatars = () => {
      if (modalSearchTimer) clearTimeout(modalSearchTimer);
      modalSearchTimer = setTimeout(() => {
        if (modalSearchRaf) cancelAnimationFrame(modalSearchRaf);
        modalSearchRaf = requestAnimationFrame(() => filterModalAvatars());
      }, 75);
    };

    if (modalSearchInput) {
      modalSearchInput.addEventListener('input', scheduleFilterModalAvatars);
    }

    if (modalSearchClear) {
      modalSearchClear.addEventListener('click', () => {
        if (modalSearchInput) {
          modalSearchInput.value = '';
          modalSearchInput.focus();
        }
        filterModalAvatars();
      });
    }

    modalFilterBtns.forEach((btn) => {
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        modalFilterBtns.forEach((b) => {
          b.classList.remove('btn--primary', 'is-active');
          b.classList.add('btn--outline');
        });
        btn.classList.remove('btn--outline');
        btn.classList.add('btn--primary', 'is-active');
        filterModalAvatars();
      });
    });

    const activeNameSpan = avatarModal.querySelector('#modal-avatar-active-name');
    const presetSelectBtns = avatarModal.querySelectorAll('.avatar-preset-select-btn');

    presetSelectBtns.forEach((btn) => {
      btn.addEventListener('click', async (e) => {
        e.preventDefault();
        const slug = btn.dataset.presetSlug;
        const name = btn.dataset.presetName || slug;
        const endpoint = btn.dataset.endpoint || window.__appConfig?.api?.socialAvatarPreset || '/api/v1/social/avatar/preset';
        const csrfToken = btn.dataset.csrf || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        if (!slug || !endpoint) return;

        try {
          const res = await fetch(endpoint, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-Token': csrfToken,
            },
            body: JSON.stringify({ preset: slug, csrf_token: csrfToken }),
          });

          const data = await res.json().catch(() => ({}));
          if (res.ok && data.success) {
            presetSelectBtns.forEach((b) => {
              b.classList.remove('border-primary', 'is-active');
              const badge = b.querySelector('.avatar-preset-check-badge');
              if (badge) badge.remove();
            });

            btn.classList.add('border-primary', 'is-active');
            const checkBadge = document.createElement('span');
            checkBadge.className = 'avatar-preset-check-badge';
            checkBadge.innerHTML = '<i class="fa-solid fa-check"></i>';
            btn.appendChild(checkBadge);

            if (activeNameSpan) {
              activeNameSpan.textContent = name;
            }

            if (avatarImg && data.avatar_url) {
              avatarImg.src = data.avatar_url;
              avatarImg.classList.remove('hidden');
            }
            if (avatarFallback) {
              avatarFallback.classList.add('hidden');
            }
            document.querySelectorAll('.navbar .avatar img').forEach((navImg) => {
              if (data.avatar_url) navImg.src = data.avatar_url;
            });

            showToast(data.message || '', 'success');
            setTimeout(() => closeAvatarModal(), 350);
          } else {
            showToast(data.error || data.message || '', 'error');
          }
        } catch (err) {
          showToast('', 'error');
        }
      });
    });

    let stagedFile = null;
    const dropzone = avatarModal.querySelector('#modal-avatar-dropzone');
    const fileInput = avatarModal.querySelector('#modal-avatar-file-input');
    const browseBtn = avatarModal.querySelector('#modal-avatar-browse-btn');
    const previewWrap = avatarModal.querySelector('#modal-avatar-upload-preview');
    const previewImg = avatarModal.querySelector('#modal-avatar-preview-img');
    const previewName = avatarModal.querySelector('#modal-avatar-preview-name');
    const previewSize = avatarModal.querySelector('#modal-avatar-preview-size');
    const confirmUploadBtn = avatarModal.querySelector('#modal-avatar-upload-confirm-btn');
    const removeAvatarBtn = avatarModal.querySelector('#modal-btn-remove-avatar');

    const formatBytes = (bytes) => {
      if (bytes === 0) return '0 B';
      const k = 1024;
      const sizes = ['B', 'KB', 'MB', 'GB'];
      const i = Math.floor(Math.log(bytes) / Math.log(k));
      return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
    };

    const handleAvatarFile = (file) => {
      if (!file || !file.type.startsWith('image/')) {
        showToast('', 'error');
        return;
      }
      stagedFile = file;
      if (previewName) previewName.textContent = file.name;
      if (previewSize) previewSize.textContent = formatBytes(file.size);
      if (previewImg) {
        const reader = new FileReader();
        reader.onload = (e) => {
          previewImg.src = e.target?.result || '';
          if (previewWrap) previewWrap.classList.remove('hidden');
        };
        reader.readAsDataURL(file);
      }
    };

    if (browseBtn && fileInput) {
      browseBtn.addEventListener('click', (e) => {
        e.preventDefault();
        fileInput.click();
      });
    }

    if (fileInput) {
      fileInput.addEventListener('change', () => {
        const file = fileInput.files?.[0];
        if (file) handleAvatarFile(file);
      });
    }

    if (dropzone) {
      ['dragenter', 'dragover'].forEach((eventName) => {
        dropzone.addEventListener(eventName, (e) => {
          e.preventDefault();
          e.stopPropagation();
          dropzone.classList.add('border-primary', 'bg-primary/5');
        });
      });

      ['dragleave', 'drop'].forEach((eventName) => {
        dropzone.addEventListener(eventName, (e) => {
          e.preventDefault();
          e.stopPropagation();
          dropzone.classList.remove('border-primary', 'bg-primary/5');
        });
      });

      dropzone.addEventListener('drop', (e) => {
        const file = e.dataTransfer?.files?.[0];
        if (file) handleAvatarFile(file);
      });
    }

    if (confirmUploadBtn) {
      confirmUploadBtn.addEventListener('click', async (e) => {
        e.preventDefault();
        if (!stagedFile) return;

        const csrfToken = confirmUploadBtn.dataset.csrf || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const endpoint = confirmUploadBtn.dataset.endpoint || window.__appConfig?.api?.socialAvatarUpload || '/api/v1/social/avatar/upload';
        const formData = new FormData();
        formData.append('avatar', stagedFile);
        formData.append('csrf_token', csrfToken);

        const originalHtml = confirmUploadBtn.innerHTML;
        confirmUploadBtn.disabled = true;
        confirmUploadBtn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin mr-1.5" aria-hidden="true"></i><span>...</span>';
        try {
          const res = await fetch(endpoint, {
            method: 'POST',
            headers: {
              'X-CSRF-Token': csrfToken,
            },
            body: formData,
          });

          const data = await res.json().catch(() => ({}));
          if (res.ok && data.success) {
            if (avatarImg && data.avatar_url) {
              avatarImg.src = data.avatar_url;
              avatarImg.classList.remove('hidden');
            }
            if (avatarFallback) {
              avatarFallback.classList.add('hidden');
            }
            document.querySelectorAll('.navbar .avatar img').forEach((navImg) => {
              if (data.avatar_url) navImg.src = data.avatar_url;
            });

            presetSelectBtns.forEach((b) => {
              b.classList.remove('border-primary', 'is-active');
              const badge = b.querySelector('.avatar-preset-check-badge');
              if (badge) badge.remove();
            });
            if (activeNameSpan) {
              activeNameSpan.textContent = '';
            }

            showToast(data.message || '', 'success');
            stagedFile = null;
            if (previewWrap) previewWrap.classList.add('hidden');
            if (fileInput) fileInput.value = '';
            closeAvatarModal();
          } else {
            showToast(data.error || data.message || '', 'error');
          }
        } catch (err) {
          showToast('', 'error');
        } finally {
          confirmUploadBtn.disabled = false;
          confirmUploadBtn.innerHTML = originalHtml;
        }
      });
    }

    if (removeAvatarBtn) {
      removeAvatarBtn.addEventListener('click', async (e) => {
        e.preventDefault();
        const swal = getSwal();
        const executeDelete = async () => {
          const csrfToken = removeAvatarBtn.dataset.csrf || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
          const endpoint = removeAvatarBtn.dataset.endpoint || '/api/v1/user/avatar';
          try {
            removeAvatarBtn.disabled = true;
            const res = await fetch(endpoint, {
              method: 'DELETE',
              headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-Token': csrfToken,
              },
            });
            const data = await res.json().catch(() => ({}));
            if (res.ok && data.success) {
              if (avatarImg) {
                avatarImg.src = '';
                avatarImg.classList.add('hidden');
              }
              if (avatarFallback) {
                avatarFallback.classList.remove('hidden');
              }
              document.querySelectorAll('.navbar .avatar img').forEach((navImg) => {
                navImg.src = '/assets/images/default-avatar.svg';
              });
              presetSelectBtns.forEach((b) => {
                b.classList.remove('border-primary', 'is-active');
                const badge = b.querySelector('.avatar-preset-check-badge');
                if (badge) badge.remove();
              });
              if (activeNameSpan) {
                activeNameSpan.textContent = '';
              }
              showToast(data.message || '', 'success');
              setTimeout(() => closeAvatarModal(), 350);
            } else {
              showToast(data.error || data.message || '', 'error');
            }
          } catch (err) {
            showToast('', 'error');
          } finally {
            removeAvatarBtn.disabled = false;
          }
        };

        if (swal) {
          const result = await swal.fire({
            title: removeAvatarBtn.dataset.confirm || '',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: removeAvatarBtn.dataset.swalConfirmYes || 'Yes',
            cancelButtonText: removeAvatarBtn.dataset.swalConfirmNo || 'No',
            confirmButtonColor: '#ef4444',
          });
          if (result.isConfirmed) {
            await executeDelete();
          }
        } else {
          await executeDelete();
        }
      });
    }
  }
};

if (typeof window !== 'undefined') {
  window.initProfileSocial = initProfileSocial;
}

if (typeof document !== 'undefined') {
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initProfileSocial());
  } else {
    initProfileSocial();
  }

  document.addEventListener('htmx:afterSwap', (event) => {
    initProfileSocial(event.detail?.target instanceof Element ? event.detail.target : document);
  });

  document.addEventListener('htmx:afterSettle', (event) => {
    initProfileSocial(event.detail?.target instanceof Element ? event.detail.target : document);
  });

  document.addEventListener('htmx:historyRestore', () => {
    initProfileSocial();
  });

  document.addEventListener('click', (e) => {
    const coverTabBtn = e.target.closest('.profile-cover-tab-btn');
    if (coverTabBtn) {
      const tab = coverTabBtn.dataset.coverTab || 'anime-manga';
      e.preventDefault();
      if (typeof window !== 'undefined' && typeof window.switchProfileCoverTab === 'function') {
        window.switchProfileCoverTab(tab, coverTabBtn);
      }
      return;
    }

    const bannerFilterBtn = e.target.closest('.profile-banner-filter-btn');
    if (bannerFilterBtn) {
      const cat = bannerFilterBtn.dataset.category || 'all';
      e.preventDefault();
      if (typeof window !== 'undefined' && typeof window.switchProfileBannerFilter === 'function') {
        window.switchProfileBannerFilter(cat, bannerFilterBtn);
      }
    }
  });
}
})();
