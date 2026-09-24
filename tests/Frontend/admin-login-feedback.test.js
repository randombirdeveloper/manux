import { beforeAll, beforeEach, describe, it, expect, vi } from 'vitest';
import fs from 'node:fs';
import path from 'node:path';

describe('Admin Login SweetAlert Feedback & Localization', () => {
    let mockSwal;
    let storageStore;

    beforeAll(() => {
        storageStore = new Map();
        const mockStorage = {
            getItem: vi.fn((key) => (storageStore.has(key) ? storageStore.get(key) : null)),
            setItem: vi.fn((key, value) => { storageStore.set(key, String(value)); }),
            removeItem: vi.fn((key) => { storageStore.delete(key); }),
            clear: vi.fn(() => { storageStore.clear(); }),
        };
        Object.defineProperty(window, 'localStorage', { value: mockStorage, configurable: true, writable: true });
        Object.defineProperty(global, 'localStorage', { value: mockStorage, configurable: true, writable: true });

        delete window.location;
        window.location = {
            href: 'http://localhost/admin/login',
            origin: 'http://localhost',
            assign: vi.fn(),
            reload: vi.fn(),
        };

        HTMLCanvasElement.prototype.getContext = vi.fn(() => ({
            clearRect: vi.fn(),
            beginPath: vi.fn(),
            arc: vi.fn(),
            fill: vi.fn(),
            save: vi.fn(),
            translate: vi.fn(),
            rotate: vi.fn(),
            moveTo: vi.fn(),
            bezierCurveTo: vi.fn(),
            restore: vi.fn()
        }));
    });

    beforeEach(() => {
        vi.restoreAllMocks();
        storageStore.clear();

        mockSwal = {
            fire: vi.fn().mockImplementation(() => Promise.resolve({ isConfirmed: true })),
        };
        window.Swal = mockSwal;

        document.documentElement.innerHTML = `
            <head>
                <meta data-swal-config
                      data-swal-ok="Tamam"
                      data-swal-error="Hata"
                      data-swal-success="Başarılı"
                      data-swal-login-success="Giriş başarılı, yönlendiriliyorsunuz..."
                      data-swal-login-success-title="Başarılı"
                      data-swal-login-failed-title="Giriş Başarısız"
                      data-swal-login-processing="Giriş yapılıyor..."
                      data-swal-validation-required="Lütfen kullanıcı adı/e-posta ve şifre giriniz.">
            </head>
            <body>
                <section class="admin-login-card"
                         data-swal-login-success="Giriş başarılı, yönlendiriliyorsunuz..."
                         data-swal-login-success-title="Başarılı"
                         data-swal-login-failed-title="Giriş Başarısız"
                         data-swal-login-processing="Giriş yapılıyor..."
                         data-swal-validation-required="Lütfen kullanıcı adı/e-posta ve şifre giriniz."
                         data-redirect-url="/admin">
                    <form action="/admin/login" method="POST" class="admin-form">
                        <input type="text" name="username" value="" />
                        <input type="password" name="password" value="" />
                        <button type="submit" class="admin-btn">Giriş Yap</button>
                    </form>
                </section>
                <canvas id="particles-canvas"></canvas>
                <canvas id="sakura-canvas"></canvas>
            </body>
        `;

        const scriptContent = fs.readFileSync(
            path.resolve(__dirname, '../../resources/assets/js/admin-login.js'),
            'utf-8'
        );
        new Function(scriptContent)();
    });

    it('displays warning SweetAlert when submitting empty credentials', async () => {
        const form = document.querySelector('form.admin-form');
        form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));

        expect(mockSwal.fire).toHaveBeenCalled();
        const callArgs = mockSwal.fire.mock.calls[0][0];
        expect(callArgs.icon).toBe('warning');
        expect(callArgs.title).toBe('Giriş Başarısız');
        expect(callArgs.text).toBe('Lütfen kullanıcı adı/e-posta ve şifre giriniz.');
    });

    it('shows success SweetAlert and redirects on valid credentials via AJAX', async () => {
        const usernameInput = document.querySelector('input[name="username"]');
        const passwordInput = document.querySelector('input[name="password"]');
        usernameInput.value = 'admin';
        passwordInput.value = 'admin123';

        global.fetch = vi.fn().mockResolvedValue({
            ok: true,
            status: 200,
            json: async () => ({
                success: true,
                title: 'Başarılı',
                message: 'Giriş başarılı, yönlendiriliyorsunuz...',
                redirect: '/admin'
            })
        });

        const form = document.querySelector('form.admin-form');
        form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));

        await vi.waitFor(() => {
            expect(global.fetch).toHaveBeenCalledWith('/admin/login', expect.objectContaining({
                method: 'POST',
                headers: expect.objectContaining({
                    'X-Requested-With': 'XMLHttpRequest',
                })
            }));
            expect(mockSwal.fire).toHaveBeenCalled();
            const lastCall = mockSwal.fire.mock.calls[mockSwal.fire.mock.calls.length - 1][0];
            expect(lastCall.icon).toBe('success');
            expect(lastCall.title).toBe('Başarılı');
            expect(lastCall.text).toBe('Giriş başarılı, yönlendiriliyorsunuz...');
        });
    });

    it('shows error SweetAlert on failed login attempt via AJAX', async () => {
        const usernameInput = document.querySelector('input[name="username"]');
        const passwordInput = document.querySelector('input[name="password"]');
        usernameInput.value = 'admin';
        passwordInput.value = 'wrongpassword';

        global.fetch = vi.fn().mockResolvedValue({
            ok: false,
            status: 401,
            json: async () => ({
                success: false,
                title: 'Giriş Başarısız',
                error: 'Geçersiz e-posta veya şifre.'
            })
        });

        const form = document.querySelector('form.admin-form');
        form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));

        await vi.waitFor(() => {
            expect(mockSwal.fire).toHaveBeenCalled();
            const lastCall = mockSwal.fire.mock.calls[mockSwal.fire.mock.calls.length - 1][0];
            expect(lastCall.icon).toBe('error');
            expect(lastCall.title).toBe('Giriş Başarısız');
            expect(lastCall.text).toBe('Geçersiz e-posta veya şifre.');
            expect(passwordInput.value).toBe('');
        });
    });

    it('processes existing DOM [data-swal-type] elements on page load', () => {
        mockSwal.fire.mockClear();

        const errorDiv = document.createElement('div');
        errorDiv.setAttribute('data-swal-type', 'error');
        errorDiv.setAttribute('data-swal-title', 'Giriş Başarısız');
        errorDiv.setAttribute('data-swal-text', 'Geçersiz e-posta veya şifre.');
        document.body.appendChild(errorDiv);

        window.initAdminLoginNotifications();

        expect(mockSwal.fire).toHaveBeenCalledWith(expect.objectContaining({
            icon: 'error',
            title: 'Giriş Başarısız',
            text: 'Geçersiz e-posta veya şifre.',
        }));
    });
});
