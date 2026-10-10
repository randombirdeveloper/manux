export class ProfileModActions {
  constructor(api, baseApiUrl, i18n, closeAllModalsCallback) {
    this.api = api;
    this.baseApiUrl = baseApiUrl;
    this.i18n = i18n;
    this.closeAllModals = closeAllModalsCallback;
    this.reasonsLoaded = false;
    this.categoriesLoaded = false;
    this.rolesLoaded = false;
  }

  async loadWarningReasons() {
    if (this.reasonsLoaded) return;
    try {
      const sel = document.querySelector('#mod-warn-reason');
      const reasonsEndpoint = sel?.dataset?.reasonsUrl || window.__appConfig?.api?.warningReasons || '';
      if (!reasonsEndpoint) return;
      const res = await this.api.fetch(reasonsEndpoint, 'GET');
      const data = res.data?.data || res.data || [];
      if (!sel) return;
      data.forEach((r) => {
        const opt = document.createElement('option');
        opt.value = r.id;
        opt.textContent = `${r.title} (${r.points} ${this.i18n.pts})`;
        sel.appendChild(opt);
      });
      this.reasonsLoaded = true;
      if (typeof window !== 'undefined' && typeof window.refreshCustomSelect === 'function') {
        window.refreshCustomSelect(sel);
      }
    } catch {}
  }

  async loadBanCategories() {
    if (this.categoriesLoaded) return;
    const sel = document.querySelector('#mod-ban-category');
    if (!sel) return;
    if (sel.options && sel.options.length > 1) {
      this.categoriesLoaded = true;
      return;
    }
    try {
      const categoriesEndpoint = sel.dataset.categoriesUrl || window.__appConfig?.api?.categories || '';
      if (!categoriesEndpoint) return;
      const res = await this.api.fetch(categoriesEndpoint, 'GET');
      const data = res.data?.data || res.data || res.categories || [];
      if (Array.isArray(data)) {
        data.forEach((c) => {
          const opt = document.createElement('option');
          opt.value = c.id;
          opt.textContent = typeof c.name === 'object' ? (c.name.tr || c.name.en || Object.values(c.name)[0] || '') : (c.name || '');
          sel.appendChild(opt);
        });
      }
      this.categoriesLoaded = true;
      if (typeof window !== 'undefined' && typeof window.refreshCustomSelect === 'function') {
        window.refreshCustomSelect(sel);
      }
    } catch {}
  }

  async loadRoles() {
    if (this.rolesLoaded) return;
    try {
      const sel = document.querySelector('#mod-role-select');
      const rolesEndpoint = sel?.dataset?.rolesUrl || window.__appConfig?.api?.profileRoles || '';
      if (!rolesEndpoint) return;
      const res = await this.api.fetch(rolesEndpoint, 'GET');
      const roles = res.data?.roles || [];
      if (!sel) return;
      roles.forEach((r) => {
        const opt = document.createElement('option');
        opt.value = r.id;
        opt.textContent = `${r.name} (${r.code})`;
        sel.appendChild(opt);
      });
      this.rolesLoaded = true;
      if (typeof window !== 'undefined' && typeof window.refreshCustomSelect === 'function') {
        window.refreshCustomSelect(sel);
      }
    } catch {}
  }

  setupWarnSubmit() {
    const warnSubmit = document.querySelector('#mod-warn-submit');
    if (!warnSubmit) return;
    warnSubmit.addEventListener('click', async () => {
      const reasonId = document.querySelector('#mod-warn-reason')?.value || '';
      const customReason = document.querySelector('#mod-warn-custom-reason')?.value?.trim() || '';
      const points = document.querySelector('#mod-warn-points')?.value || '';
      const duration = document.querySelector('#mod-warn-duration')?.value || '';
      if (!reasonId && !customReason) {
        this.api.showNotification(this.i18n.error, 'error');
        return;
      }
      warnSubmit.disabled = true;
      try {
        const body = {};
        if (reasonId) body.reason_id = parseInt(reasonId, 10);
        if (customReason) body.custom_reason = customReason;
        if (points) body.points = parseInt(points, 10);
        if (duration) body.duration_days = parseInt(duration, 10);
        await this.api.fetch(`${this.baseApiUrl}/warn`, 'POST', body);
        this.api.showNotification(this.i18n.warnSuccess, 'success');
        this.closeAllModals();
        setTimeout(() => location.reload(), 1200);
      } catch (e) {
        this.api.showNotification(e.message || this.i18n.error, 'error');
      } finally {
        warnSubmit.disabled = false;
      }
    });
  }

  setupBanControls() {
    document.querySelectorAll('.profile-mod-scope-toggle__btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        document.querySelectorAll('.profile-mod-scope-toggle__btn').forEach((b) => b.classList.remove('is-active'));
        btn.classList.add('is-active');
        const catField = document.querySelector('#mod-ban-category-field');
        if (catField) {
          const isCat = btn.dataset.scope === 'category';
          catField.classList.toggle('hidden', !isCat);
          if (isCat) this.loadBanCategories();
        }
      });
    });

    const permCheck = document.querySelector('#mod-ban-permanent');
    const daysInput = document.querySelector('#mod-ban-days');
    if (permCheck && daysInput) {
      permCheck.addEventListener('change', () => {
        daysInput.disabled = permCheck.checked;
        if (permCheck.checked) daysInput.value = '';
      });
    }

    const banSubmit = document.querySelector('#mod-ban-submit');
    if (banSubmit) {
      banSubmit.addEventListener('click', async () => {
        const reason = document.querySelector('#mod-ban-reason')?.value?.trim() || '';
        if (!reason) {
          this.api.showNotification(this.i18n.error, 'error');
          return;
        }
        const scope = document.querySelector('.profile-mod-scope-toggle__btn.is-active')?.dataset?.scope || 'site';
        const catId = document.querySelector('#mod-ban-category')?.value;
        if (scope === 'category' && !catId) {
          this.api.showNotification(this.i18n.error, 'error');
          return;
        }
        const confirmed = await this.api.confirmDialog(this.i18n.confirmBan);
        if (!confirmed) return;
        banSubmit.disabled = true;
        try {
          const body = { scope, reason };
          if (scope === 'category' && catId) {
            body.category_id = parseInt(catId, 10);
          }
          if (!document.querySelector('#mod-ban-permanent')?.checked) {
            const days = document.querySelector('#mod-ban-days')?.value;
            if (days) body.duration_days = parseInt(days, 10);
          }
          await this.api.fetch(`${this.baseApiUrl}/ban`, 'POST', body);
          this.api.showNotification(this.i18n.banSuccess, 'success');
          this.closeAllModals();
          setTimeout(() => location.reload(), 1200);
        } catch (e) {
          this.api.showNotification(e.message || this.i18n.error, 'error');
        } finally {
          banSubmit.disabled = false;
        }
      });
    }
  }

  async handleRevokeBan(menu, trigger) {
    if (menu) {
      menu.classList.remove('is-open');
      trigger?.setAttribute('aria-expanded', 'false');
    }
    const confirmed = await this.api.confirmDialog(this.i18n.confirmRevoke);
    if (!confirmed) return;
    try {
      const info = await this.api.fetch(`${this.baseApiUrl}/moderation-info`, 'GET');
      const activeBan = info.data?.active_ban;
      if (!activeBan || !activeBan.id) {
        this.api.showNotification(this.i18n.noBan, 'error');
        return;
      }
      await this.api.fetch(`${this.baseApiUrl}/revoke-ban/${activeBan.id}`, 'POST', {});
      this.api.showNotification(this.i18n.revokeBanSuccess, 'success');
      setTimeout(() => location.reload(), 1200);
    } catch (e) {
      this.api.showNotification(e.message || this.i18n.error, 'error');
    }
  }

  setupRoleSubmit() {
    const roleSubmit = document.querySelector('#mod-role-submit');
    if (!roleSubmit) return;
    roleSubmit.addEventListener('click', async () => {
      const roleId = document.querySelector('#mod-role-select')?.value;
      if (!roleId) {
        this.api.showNotification(this.i18n.error, 'error');
        return;
      }
      const confirmed = await this.api.confirmDialog(this.i18n.confirmRole);
      if (!confirmed) return;
      roleSubmit.disabled = true;
      try {
        await this.api.fetch(`${this.baseApiUrl}/change-role`, 'POST', { role_id: parseInt(roleId, 10) });
        this.api.showNotification(this.i18n.roleChanged, 'success');
        this.closeAllModals();
        setTimeout(() => location.reload(), 1200);
      } catch (e) {
        this.api.showNotification(e.message || this.i18n.error, 'error');
      } finally {
        roleSubmit.disabled = false;
      }
    });
  }
}
