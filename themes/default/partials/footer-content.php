<?php

declare(strict_types=1);

$footerLogoIcon = function_exists('header_config') ? (header_config()->getLogoConfig()['icon'] ?? 'fa-fire-flame-curved') : 'fa-fire-flame-curved';
$footerRights = (string)__('theme.footer.rights_reserved');
$appName = (string)(defined('APP_NAME') ? APP_NAME : 'Manux');
$appFullName = (string)(defined('APP_NAME') ? APP_NAME : 'Manux Forum');

$customFooterText = (function_exists('app') && app()->has(\App\Settings\SettingsSchemaManager::class))
    ? trim((string)app(\App\Settings\SettingsSchemaManager::class)->getSetting('site_footer_text', ''))
    : '';
$footerDescription = $customFooterText !== '' ? $customFooterText : (string)__('theme.footer.tagline');

$footerBgSetting = (function_exists('app') && app()->has(\App\Settings\SettingsSchemaManager::class))
    ? trim((string)app(\App\Settings\SettingsSchemaManager::class)->getSetting('footer_background_image', ''))
    : '';
$footerBgUrl = $footerBgSetting !== '' ? \App\Core\UploadPathConfig::getFooterUrl($footerBgSetting) : null;
$hasFooterBg = $footerBgUrl !== null && $footerBgUrl !== '';

$showSocial = !isset($show_social) || (bool)$show_social;
$showQuickLinks = !isset($show_quick_links) || (bool)$show_quick_links;
?>
<footer class="site-footer<?= $hasFooterBg ? ' site-footer--has-bg' : '' ?>" id="site-footer" data-shell-section="shell-footer" role="contentinfo"<?= $hasFooterBg ? ' data-footer-bg="' . sanitize($footerBgUrl) . '"' : '' ?>>
    <?php if ($hasFooterBg): ?>
        <div class="site-footer__bg-layer" aria-hidden="true">
            <img src="<?= sanitize($footerBgUrl) ?>" alt="" class="site-footer__bg-img" />
        </div>
    <?php endif; ?>
    <div class="site-container">
        <div class="site-footer__grid" data-shell-container="footer-columns">
            <div class="site-footer__col" data-shell-col="brand">
                <div class="footer-brand">
                    <span class="footer-brand__icon">
                        <i class="<?= sanitize(normalize_fa_icon((string)$footerLogoIcon, 'fa-comments')) ?>"></i>
                    </span>
                    <span class="footer-brand__name"><?= sanitize($appFullName) ?></span>
                </div>
                <p class="footer-desc">
                    <?= sanitize($footerDescription) ?>
                </p>
            </div>

            <?php if ($showQuickLinks || $showSocial): ?>
            <div class="site-footer__col" data-shell-col="links">
                <?php if ($showQuickLinks): ?>
                <div>
                    <h3 class="site-footer__title">
                        <?= sanitize((string)__('theme.footer.quick_links')) ?>
                    </h3>
                    <ul class="footer-nav-list">
                        <li>
                            <a href="<?= sanitize(route('forum.index')) ?>" class="inline-flex items-center gap-2">
                                <i class="fa-solid fa-angle-right text-[10px] text-primary"></i>
                                <span><?= sanitize((string)__('theme.breadcrumbs.home')) ?></span>
                            </a>
                        </li>
                        <li>
                            <a href="<?= sanitize(route('threads.index')) ?>" class="inline-flex items-center gap-2">
                                <i class="fa-solid fa-angle-right text-[10px] text-primary"></i>
                                <span><?= sanitize((string)__('theme.breadcrumbs.prefix')) ?></span>
                            </a>
                        </li>
                        <li>
                            <a href="<?= sanitize(route('leaderboard.index')) ?>" class="inline-flex items-center gap-2">
                                <i class="fa-solid fa-angle-right text-[10px] text-primary"></i>
                                <span><?= sanitize((string)__('components.forum.leaderboard')) ?></span>
                            </a>
                        </li>
                    </ul>
                </div>
                <?php endif; ?>

                <?php if ($showSocial): ?>
                <div>
                    <h3 class="site-footer__title">
                        <?= sanitize((string)__('theme.footer.follow_us')) ?>
                    </h3>
                    <?php if (class_exists('\App\View\Theme\ThemeHookEngine')): ?>
                        <?= \App\View\Theme\ThemeHookEngine::getInstance()->renderHook('footer_social') ?>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <div class="site-footer__col" data-shell-col="newsletter">
                <?php $isAuthPage = in_array($currentRouteName ?? '', ['login', 'login.post', 'register', 'register.post'], true) || (function_exists('route') && (str_contains((string)($_SERVER['REQUEST_URI'] ?? ''), route('login')) || str_contains((string)($_SERVER['REQUEST_URI'] ?? ''), route('register')))); ?>
                <?php if (!$isAuthPage): ?>
                <div>
                    <h3 class="site-footer__title">
                        <?= sanitize((string)__('plugins.newsletter.title')) ?>
                    </h3>
                    <p class="footer-desc mb-2">
                        <?= sanitize((string)__('plugins.newsletter.tagline')) ?>
                    </p>
                    <form id="footer-newsletter-form" class="footer-newsletter" method="POST" action="<?= sanitize(endpoint_url('api.v1.newsletter.subscribe')) ?>"
                          data-swal-success="<?= sanitize((string)__('plugins.newsletter.subscribed_success')) ?>"
                          data-swal-error-fallback="<?= sanitize((string)__('plugins.newsletter.subscribe_failed')) ?>"
                          data-swal-network-fallback="<?= sanitize((string)__('plugins.newsletter.network_error')) ?>">
                        <?= csrf_field() ?>
                        <div class="footer-newsletter__input-wrap">
                            <span class="footer-newsletter__icon">
                                <i class="fa-regular fa-envelope"></i>
                            </span>
                            <input type="email" name="email" id="footer-newsletter-email" required
                                   placeholder="<?= sanitize((string)__('plugins.newsletter.email_placeholder')) ?>"
                                   class="footer-newsletter__input" />
                        </div>
                        <button type="submit" id="footer-newsletter-submit" class="btn btn--primary btn--sm">
                            <span><?= sanitize((string)__('plugins.newsletter.subscribe_btn')) ?></span>
                            <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </button>
                    </form>
                </div>
                <?php endif; ?>

                <div>
                    <h3 class="site-footer__title">
                        <?= sanitize((string)__('theme.footer.language')) ?>
                    </h3>
                    <?php load_partial('language-switcher', get_defined_vars()); ?>
                </div>
            </div>
        </div>

        <div class="site-footer__bottom">
            <div>
                <span><?= '&copy; ' . date('Y') . ' ' . sanitize($appName) . '. ' . sanitize($footerRights) ?></span>
            </div>
            <div>
                <button type="button" id="back-to-top" class="back-to-top" aria-label="<?= sanitize((string)__('theme.footer.back_to_top')) ?>">
                    <span><?= sanitize((string)__('theme.footer.back_to_top')) ?></span>
                    <i class="fa-solid fa-chevron-up text-[10px]"></i>
                </button>
            </div>
        </div>
    </div>
</footer>
