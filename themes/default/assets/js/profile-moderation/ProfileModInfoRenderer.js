export class ProfileModInfoRenderer {
  static escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = String(str || '');
    return div.innerHTML;
  }

  constructor(api, baseApiUrl, i18n) {
    this.api = api;
    this.baseApiUrl = baseApiUrl;
    this.i18n = i18n;
  }

  async loadModInfo() {
    const body = document.querySelector('#mod-info-body');
    if (!body) return;
    body.innerHTML = `<div class="profile-mod-loading-wrap"><span class="profile-mod-spinner"></span><p class="profile-mod-loading-text">${ProfileModInfoRenderer.escapeHtml(this.i18n.loading)}</p></div>`;
    try {
      const res = await this.api.fetch(`${this.baseApiUrl}/moderation-info`, 'GET');
      this.renderModInfo(body, res.data || {});
    } catch {
      body.innerHTML = `<p class="profile-mod-error-text">${ProfileModInfoRenderer.escapeHtml(this.i18n.error)}</p>`;
    }
  }

  renderModInfo(container, data) {
    const pts = data.warning_points || 0;
    const ptsClass = pts < 40 ? 'low' : (pts < 70 ? 'medium' : 'high');
    const ban = data.active_ban;
    const warnings = (data.warnings || []).slice(0, 10);

    let html = `<div class="profile-mod-info-section"><div class="profile-mod-info-section__title"><span>${ProfileModInfoRenderer.escapeHtml(this.i18n.warningPoints)}</span><span class="profile-mod-info-section__value">${pts}/100</span></div><div class="profile-mod-progress"><div class="profile-mod-progress__bar profile-mod-progress__bar--${ptsClass}" style="width:${Math.min(pts, 100)}%"></div></div></div>`;
    html += `<div class="profile-mod-info-section"><div class="profile-mod-info-section__title"><span>${ProfileModInfoRenderer.escapeHtml(this.i18n.activeBan)}</span></div>`;
    if (ban) {
      html += `<div class="profile-mod-ban-info"><div class="profile-mod-ban-header"><i class="fa-solid fa-ban profile-mod-icon--ban"></i><strong>${ban.scope === 'category' ? 'Category' : 'Site-wide'}</strong></div><p class="profile-mod-ban-reason">${ProfileModInfoRenderer.escapeHtml(ban.reason || '')}</p><p class="profile-mod-ban-meta">${ProfileModInfoRenderer.escapeHtml(ban.expires_at || this.i18n.permanent)} · ${ProfileModInfoRenderer.escapeHtml(ban.created_at || '')}</p></div>`;
    } else {
      html += `<p class="profile-mod-empty-text">${ProfileModInfoRenderer.escapeHtml(this.i18n.noBan)}</p>`;
    }
    html += `</div><div class="profile-mod-info-section"><div class="profile-mod-info-section__title"><span>${ProfileModInfoRenderer.escapeHtml(this.i18n.warnings)}</span><span class="profile-mod-info-section__value">${warnings.length}</span></div>`;
    if (warnings.length === 0) {
      html += `<p class="profile-mod-empty-text">${ProfileModInfoRenderer.escapeHtml(this.i18n.noRecords)}</p>`;
    } else {
      html += `<div class="profile-mod-list">`;
      warnings.forEach((w) => {
        const statusColor = w.status === 'active' ? '#4ade80' : '#71717a';
        html += `<div class="profile-mod-list__item"><div class="profile-mod-list__item-info"><span class="profile-mod-list__item-reason">${ProfileModInfoRenderer.escapeHtml(w.custom_reason || '#' + (w.reason_id || '?'))}</span><span class="profile-mod-list__item-meta">${w.points} ${ProfileModInfoRenderer.escapeHtml(this.i18n.pts)} · ${ProfileModInfoRenderer.escapeHtml(w.created_at || '')} · <span style="color:${statusColor}">${ProfileModInfoRenderer.escapeHtml(w.status)}</span></span></div><div class="profile-mod-list__item-action">${w.status === 'active' ? `<button class="profile-mod-list__revoke-btn" data-revoke-warning="${w.id}"><i class="fa-solid fa-xmark"></i> ${ProfileModInfoRenderer.escapeHtml(this.i18n.revoke)}</button>` : ''}</div></div>`;
      });
      html += `</div>`;
    }
    html += `</div>`;

    container.innerHTML = html;
    container.querySelectorAll('[data-revoke-warning]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        const confirmed = await this.api.confirmDialog(this.i18n.confirmRevoke);
        if (!confirmed) return;
        btn.disabled = true;
        try {
          await this.api.fetch(`${this.baseApiUrl}/revoke-warning/${btn.dataset.revokeWarning}`, 'POST', {});
          this.api.showNotification(this.i18n.revokeWarningSuccess, 'success');
          this.loadModInfo();
        } catch (e) {
          this.api.showNotification(e.message || this.i18n.error, 'error');
          btn.disabled = false;
        }
      });
    });
  }
}
