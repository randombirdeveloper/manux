import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { JSDOM, VirtualConsole } from 'jsdom';
import fs from 'fs';
import path from 'path';

describe('Profile Moderation UI Tests', () => {
    let dom;
    let window;
    let document;

    const setupDom = () => {
        const html = `
            <!doctype html>
            <html>
            <body>
                <div class="profile-header__actions">
                    <div class="profile-mod-dropdown" id="profile-mod-dropdown">
                        <button type="button" class="profile-mod-dropdown__trigger" id="profile-mod-trigger" aria-expanded="false" aria-haspopup="true">
                            <span>Moderasyon İşlemleri</span>
                        </button>
                        <div class="profile-mod-dropdown__menu" id="profile-mod-menu" role="menu">
                            <button type="button" data-mod-action="warn">Uyarı Ver</button>
                            <button type="button" data-mod-action="ban">Yasakla</button>
                            <button type="button" data-mod-action="change-role">Rol Değiştir</button>
                            <button type="button" data-mod-action="info">Moderasyon Bilgisi</button>
                        </div>
                    </div>
                </div>

                <div class="profile-mod-overlay" id="profile-mod-overlay"></div>
                <div class="profile-mod-modal" id="profile-mod-warn-modal">
                    <button type="button" data-mod-close>Kapat</button>
                    <select id="mod-warn-reason"></select>
                    <textarea id="mod-warn-custom-reason"></textarea>
                    <input type="number" id="mod-warn-points" value="20" />
                    <input type="number" id="mod-warn-duration" value="30" />
                    <button type="button" id="mod-warn-submit">Gönder</button>
                </div>
                <div class="profile-mod-modal" id="profile-mod-ban-modal">
                    <button type="button" data-mod-close>Kapat</button>
                    <button type="button" class="profile-mod-scope-toggle__btn is-active" data-scope="site">Site</button>
                    <button type="button" class="profile-mod-scope-toggle__btn" data-scope="category">Kategori</button>
                    <div id="mod-ban-category-field" class="hidden">
                        <select id="mod-ban-category">
                            <option value="">Kategori Seçin</option>
                            <option value="1">Genel</option>
                        </select>
                    </div>
                    <textarea id="mod-ban-reason"></textarea>
                    <input type="checkbox" id="mod-ban-permanent" checked />
                    <input type="number" id="mod-ban-days" disabled />
                    <button type="button" id="mod-ban-submit">Yasakla</button>
                </div>
                <div class="profile-mod-modal" id="profile-mod-role-modal">
                    <button type="button" data-mod-close>Kapat</button>
                    <select id="mod-role-select"></select>
                    <button type="button" id="mod-role-submit">Kaydet</button>
                </div>
                <div class="profile-mod-modal" id="profile-mod-info-modal">
                    <button type="button" data-mod-close>Kapat</button>
                    <div id="mod-info-body"></div>
                </div>

                <div id="profile-mod-root"
                    data-user-id="42"
                    data-csrf-token="test_token"
                    data-warn-success="Uyarı verildi"
                    data-ban-success="Yasaklandı"
                    data-revoke-ban-success="Yasak kaldırıldı"
                    data-revoke-warning-success="Uyarı silindi"
                    data-role-changed="Rol güncellendi"
                    data-confirm-ban="Emin misiniz?"
                    data-confirm-warn="Uyarılsın mı?"
                    data-confirm-role="Rol değiştirilsin mi?"
                    data-confirm-revoke="Geri alınsın mı?"
                    data-error="Hata oluştu"
                    data-loading="Yükleniyor..."
                    data-warning-points="Ceza Puanı"
                    data-active-ban="Aktif Yasak"
                    data-no-ban="Yasak Yok"
                    data-warnings="Uyarılar"
                    data-revoke="Geri Al"
                    data-pts="Puan"
                    data-permanent="Süresiz"
                    data-no-records="Kayıt bulunamadı"></div>
            </body>
            </html>
        `;

        const virtualConsole = new VirtualConsole();
        virtualConsole.sendTo(console, { omitJSDOMErrors: true });

        dom = new JSDOM(html, {
            url: 'https://forum.example.test/u/test_user',
            runScripts: 'dangerously',
            virtualConsole,
        });

        window = dom.window;
        document = window.document;
        globalThis.document = document;
        globalThis.window = window;

        const scriptContent = fs.readFileSync(
            path.resolve(__dirname, '../../themes/default/assets/js/profile-moderation.js'),
            'utf-8'
        );

        window.eval(scriptContent);
    };

    beforeEach(() => {
        setupDom();
    });

    afterEach(() => {
        vi.restoreAllMocks();
    });

    it('toggles moderation dropdown menu on trigger click', () => {
        const trigger = document.getElementById('profile-mod-trigger');
        const menu = document.getElementById('profile-mod-menu');

        expect(menu.classList.contains('is-open')).toBe(false);
        expect(trigger.getAttribute('aria-expanded')).toBe('false');

        trigger.click();
        expect(menu.classList.contains('is-open')).toBe(true);
        expect(trigger.getAttribute('aria-expanded')).toBe('true');

        trigger.click();
        expect(menu.classList.contains('is-open')).toBe(false);
        expect(trigger.getAttribute('aria-expanded')).toBe('false');
    });

    it('closes dropdown when clicking outside', () => {
        const trigger = document.getElementById('profile-mod-trigger');
        const menu = document.getElementById('profile-mod-menu');

        trigger.click();
        expect(menu.classList.contains('is-open')).toBe(true);

        document.dispatchEvent(new window.MouseEvent('click', { bubbles: true }));
        expect(menu.classList.contains('is-open')).toBe(false);
    });

    it('opens warn modal and overlay when warn action clicked', () => {
        const warnBtn = document.querySelector('[data-mod-action="warn"]');
        const warnModal = document.getElementById('profile-mod-warn-modal');
        const overlay = document.getElementById('profile-mod-overlay');

        expect(warnModal.classList.contains('is-open')).toBe(false);
        expect(overlay.classList.contains('is-open')).toBe(false);

        warnBtn.click();
        expect(warnModal.classList.contains('is-open')).toBe(true);
        expect(overlay.classList.contains('is-open')).toBe(true);
    });

    it('closes all modals when close button or overlay is clicked', () => {
        const banBtn = document.querySelector('[data-mod-action="ban"]');
        const banModal = document.getElementById('profile-mod-ban-modal');
        const overlay = document.getElementById('profile-mod-overlay');

        banBtn.click();
        expect(banModal.classList.contains('is-open')).toBe(true);
        expect(overlay.classList.contains('is-open')).toBe(true);

        const closeBtn = banModal.querySelector('[data-mod-close]');
        closeBtn.click();
        expect(banModal.classList.contains('is-open')).toBe(false);
        expect(overlay.classList.contains('is-open')).toBe(false);
    });

    it('toggles scope category field when switching scope buttons', () => {
        const catBtn = document.querySelector('.profile-mod-scope-toggle__btn[data-scope="category"]');
        const catField = document.getElementById('mod-ban-category-field');

        expect(catField.classList.contains('hidden')).toBe(true);

        catBtn.click();
        expect(catField.classList.contains('hidden')).toBe(false);
        expect(catBtn.classList.contains('is-active')).toBe(true);
    });

    it('toggles permanent ban duration input state', () => {
        const permCheck = document.getElementById('mod-ban-permanent');
        const daysInput = document.getElementById('mod-ban-days');

        expect(permCheck.checked).toBe(true);
        expect(daysInput.disabled).toBe(true);

        permCheck.checked = false;
        permCheck.dispatchEvent(new window.Event('change'));
        expect(daysInput.disabled).toBe(false);
    });
});
