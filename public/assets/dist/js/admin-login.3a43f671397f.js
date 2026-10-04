import { AdminLoginCanvases } from './admin-login/AdminLoginCanvases.js'
import { AdminLoginAppearance } from './admin-login/AdminLoginAppearance.js'
import { AdminLoginForm } from './admin-login/AdminLoginForm.js'

export { AdminLoginCanvases, AdminLoginAppearance, AdminLoginForm }

export function initAdminLoginNotifications() {
    AdminLoginForm.initNotifications()
}

export function initAdminLoginForm() {
    AdminLoginForm.initForm()
}

export function initAdminLogin() {
    new AdminLoginCanvases()
    const appearance = new AdminLoginAppearance()
    appearance.init()
    AdminLoginForm.initClock()
    AdminLoginForm.initCountdown()
    AdminLoginForm.initGlowCards()
    AdminLoginForm.initNotifications()
    AdminLoginForm.initForm()
}

if (typeof window !== 'undefined') {
    window.initAdminLoginNotifications = initAdminLoginNotifications
    window.initAdminLoginForm = initAdminLoginForm
}

initAdminLogin()

if (typeof document !== 'undefined' && document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        initAdminLoginNotifications()
        initAdminLoginForm()
    })
}
