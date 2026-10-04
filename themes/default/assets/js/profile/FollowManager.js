export class FollowManager {
  constructor(showToast) {
    this.showToast = showToast;
  }

  renderFollowState(btn, isFollowing, count) {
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
  }

  setup(root) {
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
        this.renderFollowState(btn, willFollow, optimisticCount);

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
            this.renderFollowState(btn, finalFollowing, finalCount);
            if (window.ProfileTabs && typeof window.ProfileTabs.invalidateTab === 'function') {
              window.ProfileTabs.invalidateTab('followers');
            }
            this.showToast(payload.message || rawData.message || '', 'success');
          } else {
            throw new Error(payload.error || payload.message || rawData.error || rawData.message || '');
          }
        } catch (err) {
          this.renderFollowState(btn, wasFollowing, prevCount);
          this.showToast(btn.dataset.errorText || '', 'error');
        } finally {
          btn.disabled = false;
        }
      });
    });
  }
}
