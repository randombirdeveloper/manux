(function () {
    'use strict';

    const root = document.getElementById('profile-mod-root');
    if (!root) return;

    const ds = root.dataset;
    const userId = parseInt(ds.userId || '0', 10);
    if (userId <= 0) return;

    const API = `/api/v1/profile/${userId}`;
    const csrfToken = ds.csrfToken || '';
    const i18n = {
        warnSuccess: ds.warnSuccess || '',
        banSuccess: ds.banSuccess || '',
        revokeBanSuccess: ds.revokeBanSuccess || '',
        revokeWarningSuccess: ds.revokeWarningSuccess || '',
        roleChanged: ds.roleChanged || '',
        confirmBan: ds.confirmBan || '',
        confirmWarn: ds.confirmWarn || '',
        confirmRole: ds.confirmRole || '',
        confirmRevoke: ds.confirmRevoke || '',
        error: ds.error || '',
        loading: ds.loading || '',
        warningPoints: ds.warningPoints || '',
        activeBan: ds.activeBan || '',
        noBan: ds.noBan || '',
        warnings: ds.warnings || '',
        revoke: ds.revoke || '',
        pts: ds.pts || '',
        permanent: ds.permanent || '',
        noRecords: ds.noRecords || '',
        confirmYes: ds.confirmYes || 'OK',
        cancel: ds.cancel || 'Cancel',
    };

    const $ = (sel, ctx) => (ctx || document).querySelector(sel);
    const $$ = (sel, ctx) => [...(ctx || document).querySelectorAll(sel)];

    function showNotification(msg, type) {
        if (typeof window.Swal !== 'undefined' && typeof window.Swal.fire === 'function') {
            window.Swal.fire({
                toast: true,
                position: 'top-end',
                icon: type === 'error' ? 'error' : 'success',
                title: msg,
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
                background: 'var(--color-surface, #141722)',
                color: 'var(--color-text, #f1f5f9)'
            });
            return;
        }
        if (typeof window.ManuxToast !== 'undefined' && typeof window.ManuxToast.show === 'function') {
            window.ManuxToast.show(msg, type);
        }
    }

    async function confirmDialog(title) {
        if (typeof window.Swal !== 'undefined' && typeof window.Swal.fire === 'function') {
            const res = await window.Swal.fire({
                title: title,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: i18n.confirmYes,
                cancelButtonText: i18n.cancel,
                background: 'var(--color-surface, #141722)',
                color: 'var(--color-text, #f1f5f9)'
            });
            return Boolean(res.isConfirmed);
        }
        return true;
    }

    async function apiFetch(url, method, body) {
        const headers = { 'Accept': 'application/json', 'Content-Type': 'application/json' };
        if (csrfToken) headers['X-CSRF-Token'] = csrfToken;
        const opts = { method, headers, credentials: 'same-origin' };
        if (body) opts.body = JSON.stringify(body);
        const res = await fetch(url, opts);
        const json = await res.json();
        if (!res.ok) throw new Error(json.message || json.error || i18n.error);
        return json;
    }

    const trigger = $('#profile-mod-trigger');
    const menu = $('#profile-mod-menu');
    if (trigger && menu) {
        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            const open = menu.classList.toggle('is-open');
            trigger.setAttribute('aria-expanded', String(open));
        });
        document.addEventListener('click', (e) => {
            if (!menu.contains(e.target) && !trigger.contains(e.target)) {
                menu.classList.remove('is-open');
                trigger.setAttribute('aria-expanded', 'false');
            }
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && menu.classList.contains('is-open')) {
                menu.classList.remove('is-open');
                trigger.setAttribute('aria-expanded', 'false');
            }
        });
    }

    const overlay = $('#profile-mod-overlay');
    const modals = {
        warn: $('#profile-mod-warn-modal'),
        ban: $('#profile-mod-ban-modal'),
        'change-role': $('#profile-mod-role-modal'),
        info: $('#profile-mod-info-modal'),
    };

    function openModal(key) {
        if (menu) { menu.classList.remove('is-open'); trigger?.setAttribute('aria-expanded', 'false'); }
        if (overlay) overlay.classList.add('is-open');
        const modal = modals[key];
        if (modal) modal.classList.add('is-open');
        document.body.style.overflow = 'hidden';
    }

    function closeAllModals() {
        if (overlay) overlay.classList.remove('is-open');
        Object.values(modals).forEach(m => { if (m) m.classList.remove('is-open'); });
        document.body.style.overflow = '';
    }

    $$('[data-mod-close]').forEach(btn => btn.addEventListener('click', closeAllModals));
    if (overlay) overlay.addEventListener('click', closeAllModals);
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeAllModals(); });

    $$('[data-mod-action]').forEach(btn => {
        btn.addEventListener('click', () => {
            const action = btn.dataset.modAction;
            if (action === 'revoke-ban') {
                handleRevokeBan();
                return;
            }
            openModal(action);
            if (action === 'warn') loadWarningReasons();
            if (action === 'ban') loadBanCategories();
            if (action === 'change-role') loadRoles();
            if (action === 'info') loadModInfo();
        });
    });

    let reasonsLoaded = false;
    async function loadWarningReasons() {
        if (reasonsLoaded) return;
        try {
            const res = await apiFetch('/api/v1/warnings/reasons', 'GET');
            const data = res.data?.data || res.data || [];
            const sel = $('#mod-warn-reason');
            if (!sel) return;
            data.forEach(r => {
                const opt = document.createElement('option');
                opt.value = r.id;
                opt.textContent = `${r.title} (${r.points} ${i18n.pts})`;
                sel.appendChild(opt);
            });
            reasonsLoaded = true;
        } catch {}
    }

    let categoriesLoaded = false;
    async function loadBanCategories() {
        if (categoriesLoaded) return;
        const sel = $('#mod-ban-category');
        if (!sel) return;
        if (sel.options && sel.options.length > 1) {
            categoriesLoaded = true;
            return;
        }
        try {
            const res = await apiFetch('/api/v1/categories', 'GET');
            const data = res.data?.data || res.data || res.categories || [];
            if (Array.isArray(data)) {
                data.forEach(c => {
                    const opt = document.createElement('option');
                    opt.value = c.id;
                    opt.textContent = typeof c.name === 'object' ? (c.name.tr || c.name.en || Object.values(c.name)[0] || '') : (c.name || '');
                    sel.appendChild(opt);
                });
            }
            categoriesLoaded = true;
        } catch {}
    }

    const warnSubmit = $('#mod-warn-submit');
    if (warnSubmit) {
        warnSubmit.addEventListener('click', async () => {
            const reasonId = $('#mod-warn-reason')?.value || '';
            const customReason = $('#mod-warn-custom-reason')?.value?.trim() || '';
            const points = $('#mod-warn-points')?.value || '';
            const duration = $('#mod-warn-duration')?.value || '';
            if (!reasonId && !customReason) { showNotification(i18n.error, 'error'); return; }
            warnSubmit.disabled = true;
            try {
                const body = {};
                if (reasonId) body.reason_id = parseInt(reasonId, 10);
                if (customReason) body.custom_reason = customReason;
                if (points) body.points = parseInt(points, 10);
                if (duration) body.duration_days = parseInt(duration, 10);
                await apiFetch(`${API}/warn`, 'POST', body);
                showNotification(i18n.warnSuccess, 'success');
                closeAllModals();
                setTimeout(() => location.reload(), 1200);
            } catch (e) {
                showNotification(e.message || i18n.error, 'error');
            } finally {
                warnSubmit.disabled = false;
            }
        });
    }

    $$('.profile-mod-scope-toggle__btn').forEach(btn => {
        btn.addEventListener('click', () => {
            $$('.profile-mod-scope-toggle__btn').forEach(b => b.classList.remove('is-active'));
            btn.classList.add('is-active');
            const catField = $('#mod-ban-category-field');
            if (catField) {
                const isCat = btn.dataset.scope === 'category';
                catField.classList.toggle('hidden', !isCat);
                if (isCat) loadBanCategories();
            }
        });
    });

    const permCheck = $('#mod-ban-permanent');
    const daysInput = $('#mod-ban-days');
    if (permCheck && daysInput) {
        permCheck.addEventListener('change', () => {
            daysInput.disabled = permCheck.checked;
            if (permCheck.checked) daysInput.value = '';
        });
    }

    const banSubmit = $('#mod-ban-submit');
    if (banSubmit) {
        banSubmit.addEventListener('click', async () => {
            const reason = $('#mod-ban-reason')?.value?.trim() || '';
            if (!reason) { showNotification(i18n.error, 'error'); return; }
            const scope = $('.profile-mod-scope-toggle__btn.is-active')?.dataset?.scope || 'site';
            const catId = $('#mod-ban-category')?.value;
            if (scope === 'category' && !catId) { showNotification(i18n.error, 'error'); return; }
            const confirmed = await confirmDialog(i18n.confirmBan);
            if (!confirmed) return;
            banSubmit.disabled = true;
            try {
                const body = { scope, reason };
                if (scope === 'category' && catId) {
                    body.category_id = parseInt(catId, 10);
                }
                if (!$('#mod-ban-permanent')?.checked) {
                    const days = $('#mod-ban-days')?.value;
                    if (days) body.duration_days = parseInt(days, 10);
                }
                await apiFetch(`${API}/ban`, 'POST', body);
                showNotification(i18n.banSuccess, 'success');
                closeAllModals();
                setTimeout(() => location.reload(), 1200);
            } catch (e) {
                showNotification(e.message || i18n.error, 'error');
            } finally {
                banSubmit.disabled = false;
            }
        });
    }

    async function handleRevokeBan() {
        if (menu) { menu.classList.remove('is-open'); trigger?.setAttribute('aria-expanded', 'false'); }
        const confirmed = await confirmDialog(i18n.confirmRevoke);
        if (!confirmed) return;
        try {
            const info = await apiFetch(`${API}/moderation-info`, 'GET');
            const activeBan = info.data?.active_ban;
            if (!activeBan || !activeBan.id) { showNotification(i18n.noBan, 'error'); return; }
            await apiFetch(`${API}/revoke-ban/${activeBan.id}`, 'POST', {});
            showNotification(i18n.revokeBanSuccess, 'success');
            setTimeout(() => location.reload(), 1200);
        } catch (e) {
            showNotification(e.message || i18n.error, 'error');
        }
    }

    let rolesLoaded = false;
    async function loadRoles() {
        if (rolesLoaded) return;
        try {
            const res = await apiFetch('/api/v1/profile/roles', 'GET');
            const roles = res.data?.roles || [];
            const sel = $('#mod-role-select');
            if (!sel) return;
            roles.forEach(r => {
                const opt = document.createElement('option');
                opt.value = r.id;
                opt.textContent = `${r.name} (${r.code})`;
                sel.appendChild(opt);
            });
            rolesLoaded = true;
        } catch {}
    }

    const roleSubmit = $('#mod-role-submit');
    if (roleSubmit) {
        roleSubmit.addEventListener('click', async () => {
            const roleId = $('#mod-role-select')?.value;
            if (!roleId) { showNotification(i18n.error, 'error'); return; }
            const confirmed = await confirmDialog(i18n.confirmRole);
            if (!confirmed) return;
            roleSubmit.disabled = true;
            try {
                await apiFetch(`${API}/change-role`, 'POST', { role_id: parseInt(roleId, 10) });
                showNotification(i18n.roleChanged, 'success');
                closeAllModals();
                setTimeout(() => location.reload(), 1200);
            } catch (e) {
                showNotification(e.message || i18n.error, 'error');
            } finally {
                roleSubmit.disabled = false;
            }
        });
    }

    async function loadModInfo() {
        const body = $('#mod-info-body');
        if (!body) return;
        body.innerHTML = `<div class="profile-mod-loading-wrap"><span class="profile-mod-spinner"></span><p class="profile-mod-loading-text">${escapeHtml(i18n.loading)}</p></div>`;
        try {
            const res = await apiFetch(`${API}/moderation-info`, 'GET');
            renderModInfo(body, res.data || {});
        } catch {
            body.innerHTML = `<p class="profile-mod-error-text">${escapeHtml(i18n.error)}</p>`;
        }
    }

    function renderModInfo(container, data) {
        const pts = data.warning_points || 0;
        const ptsClass = pts < 40 ? 'low' : (pts < 70 ? 'medium' : 'high');
        const ban = data.active_ban;
        const warnings = (data.warnings || []).slice(0, 10);

        let html = `<div class="profile-mod-info-section"><div class="profile-mod-info-section__title"><span>${escapeHtml(i18n.warningPoints)}</span><span class="profile-mod-info-section__value">${pts}/100</span></div><div class="profile-mod-progress"><div class="profile-mod-progress__bar profile-mod-progress__bar--${ptsClass}" style="width:${Math.min(pts, 100)}%"></div></div></div>`;
        html += `<div class="profile-mod-info-section"><div class="profile-mod-info-section__title"><span>${escapeHtml(i18n.activeBan)}</span></div>`;
        if (ban) {
            html += `<div class="profile-mod-ban-info"><div class="profile-mod-ban-header"><i class="fa-solid fa-ban profile-mod-icon--ban"></i><strong>${ban.scope === 'category' ? 'Category' : 'Site-wide'}</strong></div><p class="profile-mod-ban-reason">${escapeHtml(ban.reason || '')}</p><p class="profile-mod-ban-meta">${escapeHtml(ban.expires_at || i18n.permanent)} · ${escapeHtml(ban.created_at || '')}</p></div>`;
        } else {
            html += `<p class="profile-mod-empty-text">${escapeHtml(i18n.noBan)}</p>`;
        }
        html += `</div><div class="profile-mod-info-section"><div class="profile-mod-info-section__title"><span>${escapeHtml(i18n.warnings)}</span><span class="profile-mod-info-section__value">${warnings.length}</span></div>`;
        if (warnings.length === 0) {
            html += `<p class="profile-mod-empty-text">${escapeHtml(i18n.noRecords)}</p>`;
        } else {
            html += `<div class="profile-mod-list">`;
            warnings.forEach(w => {
                const statusColor = w.status === 'active' ? '#4ade80' : '#71717a';
                html += `<div class="profile-mod-list__item"><div class="profile-mod-list__item-info"><span class="profile-mod-list__item-reason">${escapeHtml(w.custom_reason || '#' + (w.reason_id || '?'))}</span><span class="profile-mod-list__item-meta">${w.points} ${escapeHtml(i18n.pts)} · ${escapeHtml(w.created_at || '')} · <span style="color:${statusColor}">${escapeHtml(w.status)}</span></span></div><div class="profile-mod-list__item-action">${w.status === 'active' ? `<button class="profile-mod-list__revoke-btn" data-revoke-warning="${w.id}"><i class="fa-solid fa-xmark"></i> ${escapeHtml(i18n.revoke)}</button>` : ''}</div></div>`;
            });
            html += `</div>`;
        }
        html += `</div>`;

        container.innerHTML = html;
        container.querySelectorAll('[data-revoke-warning]').forEach(btn => {
            btn.addEventListener('click', async () => {
                const confirmed = await confirmDialog(i18n.confirmRevoke);
                if (!confirmed) return;
                btn.disabled = true;
                try {
                    await apiFetch(`${API}/revoke-warning/${btn.dataset.revokeWarning}`, 'POST', {});
                    showNotification(i18n.revokeWarningSuccess, 'success');
                    loadModInfo();
                } catch (e) {
                    showNotification(e.message || i18n.error, 'error');
                    btn.disabled = false;
                }
            });
        });
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = String(str || '');
        return div.innerHTML;
    }
})();
