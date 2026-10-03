import { describe, it, expect, beforeEach, vi } from 'vitest';

const AdminSpaNavigation = require('../../resources/assets/js/admin-spa-navigation.js');

describe('Admin SPA Navigation engine', () => {
    beforeEach(() => {
        document.head.innerHTML = `
            <meta data-swal-config
                  data-swal-unsaved-title="Unsaved Changes"
                  data-swal-unsaved-text="You have unsaved changes. Leave?"
                  data-swal-unsaved-leave="Leave"
                  data-swal-unsaved-stay="Stay">
        `;
        document.body.innerHTML = `
            <div id="admin-layout-container">
                <aside id="sidebar">
                    <button type="button" class="sidebar-link sidebar-link--dropdown" data-sidebar-dropdown="dropdown-settings">
                        <span class="sidebar-link__icon"></span>
                        <i class="sidebar-link__chevron" data-sidebar-chevron></i>
                    </button>
                    <ul id="dropdown-settings" class="sidebar-subnav hidden">
                        <li>
                            <a href="/admin/settings" data-admin-route="settings" class="sidebar-sublink">
                                <span class="sidebar-sublink__icon"></span>
                            </a>
                        </li>
                    </ul>
                    <a href="/admin/dashboard" data-admin-route="dashboard" class="sidebar-link">
                        <span class="sidebar-link__icon"></span>
                    </a>
                </aside>
                <div class="mybb-dropdown-item" data-admin-route="dashboard"></div>
                <div class="mybb-dropdown-item" data-admin-route="settings"></div>
                <div id="sidebar-overlay" class="hidden"></div>
                <main id="main-content" data-admin-route="dashboard" tabindex="-1"></main>
            </div>
        `;
    });

    it('identifies qualifying and non-qualifying URLs', () => {
        expect(AdminSpaNavigation.isQualifyingUrl('/admin/categories')).toBe(true);
        expect(AdminSpaNavigation.isQualifyingUrl('/admin/members?page=2')).toBe(true);
        expect(AdminSpaNavigation.isQualifyingUrl('/admin/plugins/spa-navigation')).toBe(true);

        expect(AdminSpaNavigation.isQualifyingUrl('')).toBe(false);
        expect(AdminSpaNavigation.isQualifyingUrl('#section')).toBe(false);
        expect(AdminSpaNavigation.isQualifyingUrl('javascript:void(0)')).toBe(false);
        expect(AdminSpaNavigation.isQualifyingUrl('mailto:admin@example.com')).toBe(false);
        expect(AdminSpaNavigation.isQualifyingUrl('tel:123456')).toBe(false);
        expect(AdminSpaNavigation.isQualifyingUrl('https://otherdomain.com/admin/dashboard')).toBe(false);
        expect(AdminSpaNavigation.isQualifyingUrl('/forum/index')).toBe(false);
        expect(AdminSpaNavigation.isQualifyingUrl('/admin/login')).toBe(false);
        expect(AdminSpaNavigation.isQualifyingUrl('/admin/logout')).toBe(false);
        expect(AdminSpaNavigation.isQualifyingUrl('/admin/export/users.csv')).toBe(false);
        expect(AdminSpaNavigation.isQualifyingUrl('/admin/backup/database.zip')).toBe(false);
        expect(AdminSpaNavigation.isQualifyingUrl('/admin/logs/download')).toBe(false);
    });

    it('respects dynamic localized admin base URL from meta tags', () => {
        const meta = document.createElement('meta');
        meta.name = 'admin-base-url';
        meta.content = 'https://localhost/tr/yonetim';
        document.head.appendChild(meta);

        expect(AdminSpaNavigation.getAdminBasePath()).toBe('/tr/yonetim');
        expect(AdminSpaNavigation.isQualifyingUrl('/tr/yonetim/categories')).toBe(true);
        expect(AdminSpaNavigation.isQualifyingUrl('/tr/yonetim/settings')).toBe(true);
        expect(AdminSpaNavigation.isQualifyingUrl('/tr/yonetim/login')).toBe(false);
        meta.remove();
    });

    it('identifies qualifying and non-qualifying link elements', () => {
        const link1 = document.createElement('a');
        link1.href = '/admin/roles';
        expect(AdminSpaNavigation.isQualifyingLink(link1)).toBe(true);

        const link2 = document.createElement('a');
        link2.href = '/admin/roles';
        link2.target = '_blank';
        expect(AdminSpaNavigation.isQualifyingLink(link2)).toBe(false);

        const link3 = document.createElement('a');
        link3.href = '/admin/roles';
        link3.setAttribute('download', 'true');
        expect(AdminSpaNavigation.isQualifyingLink(link3)).toBe(false);

        const link4 = document.createElement('a');
        link4.href = '/admin/roles';
        link4.setAttribute('data-no-spa', 'true');
        expect(AdminSpaNavigation.isQualifyingLink(link4)).toBe(false);

        const link5 = document.createElement('a');
        link5.href = '/admin/roles';
        link5.setAttribute('data-admin-spa', 'off');
        expect(AdminSpaNavigation.isQualifyingLink(link5)).toBe(false);

        const link6 = document.createElement('a');
        link6.href = '/admin/roles';
        link6.dataset.method = 'POST';
        expect(AdminSpaNavigation.isQualifyingLink(link6)).toBe(false);
    });

    it('enhances qualifying links with required HTMX attributes', () => {
        const link = document.createElement('a');
        link.href = '/admin/topics';
        document.body.appendChild(link);

        AdminSpaNavigation.enhanceLink(link);

        expect(link.getAttribute('hx-boost')).toBe('true');
        expect(link.getAttribute('hx-target')).toBe('#main-content');
        expect(link.getAttribute('hx-select')).toBe('#main-content');
        expect(link.getAttribute('hx-swap')).toBe('outerHTML transition:true show:window:top');
        expect(link.getAttribute('hx-push-url')).toBe('true');
        expect(link.getAttribute('hx-sync')).toBe('#main-content:replace');
        expect(link.getAttribute('data-admin-spa-boosted')).toBe('true');
    });

    it('syncs active sidebar, parent dropdown, and MyBB header state', () => {
        AdminSpaNavigation.syncActiveNavigation('settings');

        const sublink = document.querySelector('.sidebar-sublink[data-admin-route="settings"]');
        const parentBtn = document.querySelector('.sidebar-link--dropdown');
        const subnav = document.getElementById('dropdown-settings');
        const chevron = parentBtn.querySelector('[data-sidebar-chevron]');
        const dashLink = document.querySelector('.sidebar-link[data-admin-route="dashboard"]');

        expect(sublink.classList.contains('sidebar-sublink--active')).toBe(true);
        expect(parentBtn.classList.contains('sidebar-link--parent-active')).toBe(true);
        expect(subnav.classList.contains('hidden')).toBe(false);
        expect(chevron.classList.contains('rotate-180')).toBe(true);
        expect(dashLink.classList.contains('sidebar-link--active')).toBe(false);

        const mybbActive = document.querySelector('.mybb-dropdown-item[data-admin-route="settings"]');
        expect(mybbActive.classList.contains('bg-brand-600')).toBe(true);
    });

    it('detects dirty form states and prompts confirmation', async () => {
        const form = document.createElement('form');
        const input = document.createElement('input');
        input.type = 'text';
        input.defaultValue = 'original';
        input.value = 'original';
        form.appendChild(input);
        document.body.appendChild(form);

        expect(AdminSpaNavigation.isDirty()).toBe(false);

        input.value = 'modified';
        expect(AdminSpaNavigation.isDirty()).toBe(true);

        window.Swal = {
            fire: vi.fn().mockResolvedValue({ isConfirmed: true })
        };
        const allowed = await AdminSpaNavigation.promptDirty();
        expect(allowed).toBe(true);
        expect(window.Swal.fire).toHaveBeenCalled();
    });
});
