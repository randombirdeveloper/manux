import { test, expect } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';

const loginCssPath = path.resolve(process.cwd(), 'themes/default/assets/css/admin/login.css');
const loginCss = fs.readFileSync(loginCssPath, 'utf-8');

const loginDocument = `<!doctype html>
<html lang="tr" class="mode-dark dark accent-crimson admin-ui" data-theme="dark" data-theme-accent="crimson" data-card-width="440" data-overlay-opacity="0.80" data-anim-speed="normal">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>${loginCss}</style>
</head>
<body class="admin-login-body maintenance-body mode-dark dark" data-admin-bg="moving_posters" data-admin-speed="normal">
    <div class="admin-login-wall-viewport" aria-hidden="true">
        <div class="anime-bg-wall admin-login-wall" id="anime-bg-wall">
            <div class="anime-row">
                <div class="anime-row-track poster-track scroll-left-1 admin-login-scroll-left-1">
                    <img src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='170' height='250'%3E%3Crect width='100%25' height='100%25' fill='%2312141a'/%3E%3C/svg%3E" alt="" class="anime-poster-img admin-login-poster-img poster-lazy" width="170" height="250">
                </div>
            </div>
        </div>
        <div class="anime-bg-overlay admin-login-overlay"></div>
        <div class="ambient-glow admin-login-spotlight"></div>
        <canvas id="particles-canvas" class="admin-login-particles-canvas is-hidden"></canvas>
        <canvas id="sakura-canvas" class="admin-login-sakura-canvas"></canvas>
    </div>

    <div class="site-wrapper admin-login-site-wrapper">
        <header class="admin-login-header">
            <div class="header-actions">
                <div class="lang-switcher" role="group">
                    <a href="?lang=tr" class="lang-btn active">TR</a>
                    <a href="?lang=en" class="lang-btn">EN</a>
                    <a href="?lang=de" class="lang-btn">DE</a>
                </div>
                <button type="button" id="btn-sakura-toggle" class="sakura-toggle-btn active">
                    <span class="sakura-icon-wrap">🌸</span>
                    <span class="sakura-label-text btn-text">Sakura</span>
                </button>
                <button type="button" id="admin-login-appearance-toggle" class="sakura-toggle-btn admin-login-appearance-btn">
                    <span class="btn-text">Görünüm</span>
                </button>
            </div>
        </header>

        <main id="main-content" class="admin-login-main-content" role="main">
            <section class="hero-section admin-login-hero">
                <div class="hero-logo-box">
                    <div class="hero-brand-badge">
                        <span class="hero-brand-name">Manux<span class="hero-brand-dot">.</span></span>
                    </div>
                </div>
                <h1 class="hero-title">YÖNETİM PANELİ</h1>
                <p class="hero-subtitle">Giriş Yap</p>
            </section>

            <section class="letter-card glow-card admin-login-card admin-login-card--glass admin-login-card--rounded">
                <div class="border-beam" aria-hidden="true"></div>
                <div class="border-beam-glow" aria-hidden="true"></div>

                <div class="letter-card-header">
                    <div class="letter-badge"><span>Yönetim Girişi</span></div>
                    <div class="letter-date-chip"><span id="admin-login-server-clock">12:00:00 UTC</span></div>
                </div>

                <form action="/admin/giris" method="POST" class="admin-form">
                    <input type="hidden" name="_token" value="test_token">
                    <div class="admin-field-group">
                        <label class="admin-field-label" for="field_username">Kullanıcı Adı veya E-posta</label>
                        <div class="admin-field-with-icon">
                            <span class="admin-field-icon"><i class="fa-solid fa-user"></i></span>
                            <input type="text" name="username" id="field_username" value="" placeholder="Kullanıcı adı veya e-posta girin" required autocomplete="username" class="admin-field admin-field--with-icon">
                        </div>
                    </div>
                    <div class="admin-field-group">
                        <label class="admin-field-label" for="field_password">Şifre</label>
                        <div class="admin-field-with-icon">
                            <span class="admin-field-icon"><i class="fa-solid fa-lock"></i></span>
                            <input type="password" name="password" id="field_password" value="" placeholder="Şifrenizi girin" required autocomplete="current-password" class="admin-field admin-field--with-icon">
                        </div>
                    </div>
                    <label class="admin-check-row checkbox-wrapper" for="field_remember">
                        <input type="checkbox" name="remember" id="field_remember" value="1" class="custom-checkbox">
                        <span class="admin-check-row__label">Beni hatırla</span>
                    </label>
                    <div class="admin-form__actions">
                        <button type="submit" class="btn-m-action btn-m-primary admin-btn admin-btn--primary admin-login__submit">Giriş Yap</button>
                    </div>
                </form>
            </section>
        </main>

        <footer class="site-footer admin-login-footer">
            <p class="footer-copy">&copy; 2026 Manux &mdash; Yönetim Paneli</p>
        </footer>
    </div>
</body>
</html>`;

const VIEWPORTS = [
    { name: 'iPhone SE (320x568)', width: 320, height: 568 },
    { name: 'iPhone 14 (390x844)', width: 390, height: 844 },
    { name: 'iPhone 14 Landscape (844x390)', width: 844, height: 390 },
    { name: 'iPad Portrait (768x1024)', width: 768, height: 1024 },
    { name: 'iPad Landscape (1024x768)', width: 1024, height: 768 },
    { name: 'Desktop (1440x900)', width: 1440, height: 900 }
];

test.describe('Admin login FormBuilder layout and zero-overflow across viewports', () => {
    for (const vp of VIEWPORTS) {
        test(`has zero horizontal overflow at ${vp.name}`, async ({ page }) => {
            await page.setViewportSize({ width: vp.width, height: vp.height });
            await page.setContent(loginDocument);

            const dimensions = await page.evaluate(() => ({
                windowWidth: window.innerWidth,
                docScrollWidth: document.documentElement.scrollWidth,
                bodyScrollWidth: document.body.scrollWidth,
                siteWrapperWidth: document.querySelector('.site-wrapper').getBoundingClientRect().width,
                cardWidth: document.querySelector('.admin-login-card').getBoundingClientRect().width
            }));

            expect(dimensions.docScrollWidth).toBeLessThanOrEqual(dimensions.windowWidth);
            expect(dimensions.bodyScrollWidth).toBeLessThanOrEqual(dimensions.windowWidth);
            expect(dimensions.siteWrapperWidth).toBeLessThanOrEqual(dimensions.windowWidth);
            expect(dimensions.cardWidth).toBeLessThanOrEqual(dimensions.windowWidth);
        });

        test(`maintains correct form metrics and alignment at ${vp.name}`, async ({ page }) => {
            await page.setViewportSize({ width: vp.width, height: vp.height });
            await page.setContent(loginDocument);

            const metrics = await page.evaluate(() => {
                const card = document.querySelector('.admin-login-card');
                const cardStyle = window.getComputedStyle(card);
                const paddingLeft = Number.parseFloat(cardStyle.paddingLeft);
                const paddingRight = Number.parseFloat(cardStyle.paddingRight);
                const contentWidth = card.clientWidth - paddingLeft - paddingRight;

                const userInput = document.querySelector('#field_username');
                const userBox = userInput.getBoundingClientRect();
                const userStyle = window.getComputedStyle(userInput);

                const icon = document.querySelector('.admin-field-icon');
                const iconBox = icon.getBoundingClientRect();

                const submitBtn = document.querySelector('.admin-login__submit');
                const btnBox = submitBtn.getBoundingClientRect();

                const checkbox = document.querySelector('.custom-checkbox');
                const checkLabel = document.querySelector('.admin-check-row__label');
                const checkRow = document.querySelector('.admin-check-row');
                const checkRowBox = checkRow.getBoundingClientRect();

                return {
                    contentWidth,
                    userInputWidth: userBox.width,
                    userInputHeight: userBox.height,
                    userInputFontSize: Number.parseFloat(userStyle.fontSize),
                    iconLeft: iconBox.left,
                    iconRight: iconBox.right,
                    inputLeft: userBox.left,
                    inputRight: userBox.right,
                    btnWidth: btnBox.width,
                    btnHeight: btnBox.height,
                    checkRowWidth: checkRowBox.width,
                    checkRowLeft: checkRowBox.left,
                    checkRowRight: checkRowBox.right
                };
            });

            expect(Math.abs(metrics.userInputWidth - metrics.contentWidth)).toBeLessThanOrEqual(1.5);
            expect(metrics.userInputHeight).toBeGreaterThanOrEqual(48);
            expect(metrics.userInputFontSize).toBeGreaterThanOrEqual(16);
            expect(metrics.iconLeft).toBeGreaterThanOrEqual(metrics.inputLeft);
            expect(metrics.iconRight).toBeLessThan(metrics.inputRight);
            expect(Math.abs(metrics.btnWidth - metrics.contentWidth)).toBeLessThanOrEqual(1.5);
            expect(metrics.btnHeight).toBeGreaterThanOrEqual(48);
            expect(metrics.checkRowRight).toBeLessThanOrEqual(metrics.inputRight + 2);
        });
    }
});

const alreadyLoggedInDocument = `<!doctype html>
<html lang="tr" class="mode-dark dark accent-crimson admin-ui" data-theme="dark" data-theme-accent="crimson" data-card-width="440" data-overlay-opacity="0.80" data-anim-speed="normal">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>${loginCss}</style>
</head>
<body class="admin-login-body maintenance-body mode-dark dark" data-admin-bg="moving_posters" data-admin-speed="normal">
    <div class="site-wrapper admin-login-site-wrapper">
        <main id="main-content" class="admin-login-main-content" role="main">
            <section class="hero-section admin-login-hero">
                <h1 class="hero-title">YÖNETİM PANELİ</h1>
                <p class="hero-subtitle">Giriş Yap</p>
            </section>
            <section class="letter-card glow-card admin-login-card admin-login-card--glass admin-login-card--rounded">
                <div class="letter-card-header">
                    <div class="letter-badge"><span>Yönetici</span></div>
                    <div class="letter-date-chip"><span>12:00:00 UTC</span></div>
                </div>
                <div class="admin-login-status-group">
                    <h2 class="admin-login-status-title">Oturum Zaten Açık</h2>
                    <p class="admin-login-status-desc">Yönetim paneline zaten giriş yapmış durumdasınız. Birkaç saniye içinde yönlendirileceksiniz.</p>
                </div>
                <div class="system-pulse-box">
                    <i class="fa-solid fa-spinner fa-spin system-pulse-icon" aria-hidden="true"></i>
                    <span id="countdown-text" class="system-pulse-text">5 saniye içinde yönlendiriliyorsunuz...</span>
                </div>
                <div class="admin-login-actions">
                    <a href="/admin" class="btn-m-action btn-m-primary admin-login-btn-full">
                        <span>Hemen Yönlendir</span>
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
            </section>
        </main>
    </div>
</body>
</html>`;

test.describe('Admin already logged in page zero-overflow and alignment across viewports', () => {
    for (const vp of VIEWPORTS) {
        test(`renders aligned full-width button with zero overflow at ${vp.name}`, async ({ page }) => {
            await page.setViewportSize({ width: vp.width, height: vp.height });
            await page.setContent(alreadyLoggedInDocument);

            const metrics = await page.evaluate(() => {
                const card = document.querySelector('.admin-login-card');
                const btn = document.querySelector('.admin-login-btn-full');
                const pulse = document.querySelector('.system-pulse-box');
                const cardStyle = window.getComputedStyle(card);
                const paddingLeft = Number.parseFloat(cardStyle.paddingLeft);
                const paddingRight = Number.parseFloat(cardStyle.paddingRight);
                const contentWidth = card.clientWidth - paddingLeft - paddingRight;

                return {
                    windowWidth: window.innerWidth,
                    docScrollWidth: document.documentElement.scrollWidth,
                    bodyScrollWidth: document.body.scrollWidth,
                    cardWidth: card.getBoundingClientRect().width,
                    btnWidth: btn.getBoundingClientRect().width,
                    pulseWidth: pulse.getBoundingClientRect().width,
                    contentWidth
                };
            });

            expect(metrics.docScrollWidth).toBeLessThanOrEqual(metrics.windowWidth);
            expect(metrics.bodyScrollWidth).toBeLessThanOrEqual(metrics.windowWidth);
            expect(Math.abs(metrics.btnWidth - metrics.contentWidth)).toBeLessThanOrEqual(1.5);
            expect(Math.abs(metrics.pulseWidth - metrics.contentWidth)).toBeLessThanOrEqual(1.5);
        });
    }
});

test.describe('Admin login theme and field state styles', () => {
    test('renders light theme field styling correctly', async ({ page }) => {
        await page.setContent(loginDocument.replace('class="mode-dark dark accent-crimson admin-ui"', 'class="mode-light light accent-crimson admin-ui"').replace('data-theme="dark"', 'data-theme="light"'));

        const fieldBg = await page.evaluate(() => {
            const input = document.querySelector('#field_username');
            return window.getComputedStyle(input).backgroundColor;
        });

        expect(fieldBg).toBe('rgb(255, 255, 255)');
    });

    test('renders amber accent styling correctly', async ({ page }) => {
        await page.setContent(loginDocument.replace('accent-crimson', 'accent-amber').replace('data-theme-accent="crimson"', 'data-theme-accent="amber"'));

        const primaryColor = await page.evaluate(() => {
            const btn = document.querySelector('.admin-login__submit');
            return window.getComputedStyle(btn).backgroundColor;
        });

        expect(primaryColor).toBe('rgb(245, 158, 11)');
    });
});


