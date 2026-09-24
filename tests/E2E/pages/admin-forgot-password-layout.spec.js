import { test, expect } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';

const loginCssPath = path.resolve(process.cwd(), 'themes/default/assets/css/admin/login.css');
const loginCss = fs.readFileSync(loginCssPath, 'utf-8');

const forgotPasswordDocument = `<!doctype html>
<html lang="tr" class="mode-dark dark accent-crimson admin-ui" data-theme="dark" data-theme-accent="crimson" data-card-width="440" data-overlay-opacity="0.80" data-anim-speed="normal">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>${loginCss}</style>
</head>
<body class="admin-login-body maintenance-body mode-dark dark" data-admin-bg="moving_posters" data-admin-speed="normal">
    <div class="admin-login-wall-viewport" aria-hidden="true">
        <div class="anime-bg-wall admin-login-wall" id="anime-bg-wall"></div>
        <div class="anime-bg-overlay admin-login-overlay"></div>
        <div class="ambient-glow admin-login-spotlight"></div>
    </div>

    <div class="site-wrapper admin-login-site-wrapper">
        <header class="admin-login-header">
            <div class="header-actions">
                <div class="lang-switcher" role="group">
                    <a href="?lang=tr" class="lang-btn active">TR</a>
                    <a href="?lang=en" class="lang-btn">EN</a>
                    <a href="?lang=de" class="lang-btn">DE</a>
                </div>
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
                <p class="hero-subtitle">Yönetici Hesabı Şifre Sıfırlama</p>
            </section>

            <section class="letter-card glow-card admin-login-card admin-login-card--glass admin-login-card--rounded">
                <div class="border-beam" aria-hidden="true"></div>
                <div class="border-beam-glow" aria-hidden="true"></div>

                <div class="letter-card-header">
                    <div class="letter-badge"><span>Şifre Sıfırlama</span></div>
                    <div class="letter-date-chip"><span id="admin-login-server-clock">12:00:00 UTC</span></div>
                </div>

                <p class="admin-login-desc-text">
                    Kayıtlı yönetici e-posta adresinizi girin. Şifre sıfırlama bağlantısını e-posta adresinize göndereceğiz.
                </p>

                <form action="/admin/sifremi-unuttum" method="POST" class="admin-form">
                    <input type="hidden" name="_token" value="test_token">
                    <div class="admin-field-group">
                        <label class="admin-field-label" for="field_email">E-posta Adresi</label>
                        <div class="admin-field-with-icon">
                            <span class="admin-field-icon"><i class="fa-solid fa-envelope"></i></span>
                            <input type="email" name="email" id="field_email" value="" placeholder="ornek@alanadi.com" required autocomplete="email" class="admin-field admin-field--with-icon">
                        </div>
                    </div>
                    <div class="admin-form__actions">
                        <button type="submit" class="btn-m-action btn-m-primary admin-btn admin-btn--primary admin-login__submit">Sıfırlama Bağlantısı Gönder</button>
                    </div>
                </form>

                <div class="admin-login-forgot-wrap">
                    <a href="/admin/giris" class="admin-login-forgot-link">
                        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                        <span>Giriş Sayfasına Dön</span>
                    </a>
                </div>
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

test.describe('Admin forgot password FormBuilder layout and zero-overflow across viewports', () => {
    for (const vp of VIEWPORTS) {
        test(`has zero horizontal overflow at ${vp.name}`, async ({ page }) => {
            await page.setViewportSize({ width: vp.width, height: vp.height });
            await page.setContent(forgotPasswordDocument);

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

        test(`maintains correct input and link metrics at ${vp.name}`, async ({ page }) => {
            await page.setViewportSize({ width: vp.width, height: vp.height });
            await page.setContent(forgotPasswordDocument);

            const metrics = await page.evaluate(() => {
                const card = document.querySelector('.admin-login-card');
                const cardStyle = window.getComputedStyle(card);
                const paddingLeft = Number.parseFloat(cardStyle.paddingLeft);
                const paddingRight = Number.parseFloat(cardStyle.paddingRight);
                const contentWidth = card.clientWidth - paddingLeft - paddingRight;

                const emailInput = document.querySelector('#field_email');
                const emailBox = emailInput.getBoundingClientRect();
                const submitBtn = document.querySelector('.admin-login__submit');
                const btnBox = submitBtn.getBoundingClientRect();
                const backLink = document.querySelector('.admin-login-forgot-link');
                const backBox = backLink.getBoundingClientRect();

                return {
                    contentWidth,
                    emailInputWidth: emailBox.width,
                    emailInputHeight: emailBox.height,
                    btnWidth: btnBox.width,
                    btnHeight: btnBox.height,
                    backLinkWidth: backBox.width
                };
            });

            expect(Math.abs(metrics.emailInputWidth - metrics.contentWidth)).toBeLessThanOrEqual(1.5);
            expect(metrics.emailInputHeight).toBeGreaterThanOrEqual(48);
            expect(Math.abs(metrics.btnWidth - metrics.contentWidth)).toBeLessThanOrEqual(1.5);
            expect(metrics.btnHeight).toBeGreaterThanOrEqual(48);
            expect(metrics.backLinkWidth).toBeGreaterThan(0);
        });
    }
});
