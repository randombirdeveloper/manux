import { ProfileModApi } from './profile-moderation/ProfileModApi.js'
import { ProfileModInfoRenderer } from './profile-moderation/ProfileModInfoRenderer.js'
import { ProfileModActions } from './profile-moderation/ProfileModActions.js'

export function initProfileModeration(rootEl = null) {
  const root = rootEl || document.getElementById('profile-mod-root')
  if (!root || root.dataset.modBound === '1') return
  root.dataset.modBound = '1'

  const ds = root.dataset
  const userId = parseInt(ds.userId || '0', 10)
  if (userId <= 0) return

  const API = ds.apiUrl || (window.__appConfig?.api?.profileModeration ? window.__appConfig.api.profileModeration.replace(':id', String(userId)) : '');
  const csrfToken = ds.csrfToken || ''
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
  }

  const overlay = document.querySelector('#profile-mod-overlay')
  const trigger = document.querySelector('#profile-mod-trigger')
  const menu = document.querySelector('#profile-mod-menu')
  const modals = {
    warn: document.querySelector('#profile-mod-warn-modal'),
    ban: document.querySelector('#profile-mod-ban-modal'),
    'change-role': document.querySelector('#profile-mod-role-modal'),
    info: document.querySelector('#profile-mod-info-modal'),
  }

  function openModal(key) {
    if (menu) {
      menu.classList.remove('is-open')
      trigger?.setAttribute('aria-expanded', 'false')
    }
    if (overlay) overlay.classList.add('is-open')
    const modal = modals[key]
    if (modal) modal.classList.add('is-open')
    document.body.style.overflow = 'hidden'
  }

  function closeAllModals() {
    if (overlay) overlay.classList.remove('is-open')
    Object.values(modals).forEach((m) => {
      if (m) m.classList.remove('is-open')
    })
    document.body.style.overflow = ''
  }

  const api = new ProfileModApi(csrfToken, i18n)
  const infoRenderer = new ProfileModInfoRenderer(api, API, i18n)
  const actions = new ProfileModActions(api, API, i18n, closeAllModals)

  if (trigger && menu) {
    trigger.addEventListener('click', (e) => {
      e.stopPropagation()
      const open = menu.classList.toggle('is-open')
      trigger.setAttribute('aria-expanded', String(open))
    })
    document.addEventListener('click', (e) => {
      if (!menu.contains(e.target) && !trigger.contains(e.target)) {
        menu.classList.remove('is-open')
        trigger.setAttribute('aria-expanded', 'false')
      }
    })
  }

  document.querySelectorAll('[data-mod-close]').forEach((btn) => btn.addEventListener('click', closeAllModals))
  if (overlay) overlay.addEventListener('click', closeAllModals)
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeAllModals()
      if (menu && menu.classList.contains('is-open')) {
        menu.classList.remove('is-open')
        trigger?.setAttribute('aria-expanded', 'false')
      }
    }
  })

  document.querySelectorAll('[data-mod-action]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const action = btn.dataset.modAction
      if (action === 'revoke-ban') {
        actions.handleRevokeBan(menu, trigger)
        return
      }
      openModal(action)
      if (action === 'warn') actions.loadWarningReasons()
      if (action === 'ban') actions.loadBanCategories()
      if (action === 'change-role') actions.loadRoles()
      if (action === 'info') infoRenderer.loadModInfo()
    })
  })

  actions.setupWarnSubmit()
  actions.setupBanControls()
  actions.setupRoleSubmit()
}

if (typeof window !== 'undefined') {
  window.initProfileModeration = initProfileModeration
}

if (typeof document !== 'undefined') {
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initProfileModeration())
  } else {
    initProfileModeration()
  }
  document.addEventListener('app:pageReady', () => initProfileModeration())
  document.addEventListener('htmx:after:swap', () => initProfileModeration())
}
