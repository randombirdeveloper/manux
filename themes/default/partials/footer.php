<?php

declare(strict_types=1);

$builderRenderer = function_exists('app') && app()->has(\App\View\PageBuilder\PageBuilderRenderer::class)
    ? app(\App\View\PageBuilder\PageBuilderRenderer::class)
    : new \App\View\PageBuilder\PageBuilderRenderer();
$customFooterHtml = $builderRenderer->renderSavedSharedLayout('footer', get_defined_vars());
if ($customFooterHtml !== null && $customFooterHtml !== '') {
    echo $customFooterHtml;
    return;
}

$footerLogoIcon = function_exists('header_config') ? (header_config()->getLogoConfig()['icon'] ?? 'fa-fire-flame-curved') : 'fa-fire-flame-curved';
$footerRights = (string)__('theme.footer.rights_reserved');
$appName = (string)(defined('APP_NAME') ? APP_NAME : 'Manux');
$appFullName = (string)(defined('APP_NAME') ? APP_NAME : 'Manux Forum');

$customFooterText = (function_exists('app') && app()->has(\App\Settings\SettingsSchemaManager::class))
    ? trim((string)app(\App\Settings\SettingsSchemaManager::class)->getSetting('site_footer_text', ''))
    : '';
$footerDescription = $customFooterText !== '' ? $customFooterText : (string)__('theme.footer.tagline');
?>
<footer class="site-footer bg-dark-surface/60 backdrop-blur-md border-t border-white/10 shadow-xl py-12 mt-12" id="site-footer" role="contentinfo">
    <div class="site-container">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-8 lg:gap-12 pb-10 border-b border-white/5">
            <div class="md:col-span-4 space-y-4">
                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-xl bg-brand-600/10 border border-white/10 flex items-center justify-center text-brand-500 text-base shrink-0 shadow-xs">
                        <i class="fa-solid <?= htmlspecialchars((string)$footerLogoIcon) ?> text-brand-500"></i>
                    </span>
                    <span class="text-base font-bold text-white tracking-tight"><?= htmlspecialchars($appFullName) ?></span>
                </div>
                <p class="text-xs text-dark-muted leading-relaxed max-w-sm">
                    <?= htmlspecialchars($footerDescription) ?>
                </p>
            </div>

            <div class="md:col-span-4 space-y-6">
                <div>
                    <h3 class="text-xs font-semibold text-white uppercase tracking-wider mb-3">
                        <?= htmlspecialchars((string)__('theme.footer.quick_links')) ?>
                    </h3>
                    <ul class="space-y-2 text-xs">
                        <li>
                            <a href="<?= htmlspecialchars(route('forum.index')) ?>" class="text-dark-muted hover:text-white transition-colors inline-flex items-center gap-2">
                                <i class="fa-solid fa-angle-right text-[10px] text-brand-500/70"></i>
                                <span><?= htmlspecialchars((string)__('theme.breadcrumbs.home')) ?></span>
                            </a>
                        </li>
                        <li>
                            <a href="<?= htmlspecialchars(url('/threads')) ?>" class="text-dark-muted hover:text-white transition-colors inline-flex items-center gap-2">
                                <i class="fa-solid fa-angle-right text-[10px] text-brand-500/70"></i>
                                <span><?= htmlspecialchars((string)__('theme.breadcrumbs.prefix')) ?></span>
                            </a>
                        </li>
                        <li>
                            <a href="<?= htmlspecialchars(route('leaderboard.index')) ?>" class="text-dark-muted hover:text-white transition-colors inline-flex items-center gap-2">
                                <i class="fa-solid fa-angle-right text-[10px] text-brand-500/70"></i>
                                <span><?= htmlspecialchars((string)__('components.forum.leaderboard')) ?></span>
                            </a>
                        </li>
                    </ul>
                </div>
                <div>
                    <h3 class="text-xs font-semibold text-white uppercase tracking-wider mb-2">
                        <?= htmlspecialchars((string)__('theme.footer.follow_us')) ?>
                    </h3>
                    <?php if (class_exists('\App\View\Theme\ThemeHookEngine')): ?>
                        <?= \App\View\Theme\ThemeHookEngine::getInstance()->renderHook('footer_social') ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="md:col-span-4 space-y-6">
                <?php $isAuthPage = str_contains((string)($_SERVER['REQUEST_URI'] ?? ''), '/login') || str_contains((string)($_SERVER['REQUEST_URI'] ?? ''), '/register'); ?>
                <?php if (!$isAuthPage): ?>
                <div class="space-y-3">
                    <h3 class="text-xs font-semibold text-white uppercase tracking-wider">
                        <?= htmlspecialchars((string)__('plugins.newsletter.title')) ?>
                    </h3>
                    <p class="text-xs text-dark-muted leading-relaxed">
                        <?= htmlspecialchars((string)__('plugins.newsletter.tagline')) ?>
                    </p>
                    <form id="footer-newsletter-form" class="space-y-2" method="POST" action="<?= htmlspecialchars(url('/api/v1/newsletter/subscribe')) ?>"
                          data-swal-success="<?= htmlspecialchars((string)__('plugins.newsletter.subscribed_success')) ?>"
                          data-swal-error-fallback="<?= htmlspecialchars((string)__('plugins.newsletter.subscribe_failed')) ?>"
                          data-swal-network-fallback="<?= htmlspecialchars((string)__('plugins.newsletter.network_error')) ?>">
                        <?= csrf_field() ?>
                        <div class="flex items-center gap-2">
                            <div class="relative flex-1">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-dark-muted text-xs">
                                    <i class="fa-regular fa-envelope"></i>
                                </span>
                                <input type="email" name="email" id="footer-newsletter-email" required
                                       placeholder="<?= htmlspecialchars((string)__('plugins.newsletter.email_placeholder')) ?>"
                                       class="w-full bg-dark-bg/80 text-white placeholder-dark-muted text-xs rounded-xl border border-white/10 pl-9 pr-3 py-2.5 focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-colors" />
                            </div>
                            <button type="submit" id="footer-newsletter-submit" class="px-4 py-2.5 bg-brand-600 hover:bg-brand-500 text-white text-xs font-semibold rounded-xl transition-colors shrink-0 shadow-xs flex items-center gap-1.5 cursor-pointer">
                                <span><?= htmlspecialchars((string)__('plugins.newsletter.subscribe_btn')) ?></span>
                                <i class="fa-solid fa-arrow-right text-[10px]"></i>
                            </button>
                        </div>
                    </form>
                </div>
                <?php endif; ?>

                <div class="space-y-3">
                    <h3 class="text-xs font-semibold text-white uppercase tracking-wider">
                        <?= htmlspecialchars((string)__('theme.footer.language')) ?>
                    </h3>
                    <?php load_partial('language-switcher', get_defined_vars()); ?>
                </div>
            </div>
        </div>

        <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-dark-muted">
            <div>
                <span><?= '&copy; ' . date('Y') . ' ' . htmlspecialchars($appName) . '. ' . htmlspecialchars($footerRights) ?></span>
            </div>
            <div class="flex items-center gap-6">
                <button type="button" id="back-to-top" class="inline-flex items-center gap-1.5 text-dark-muted hover:text-white transition-colors cursor-pointer" aria-label="<?= htmlspecialchars((string)__('theme.footer.back_to_top')) ?>">
                    <span><?= htmlspecialchars((string)__('theme.footer.back_to_top')) ?></span>
                    <i class="fa-solid fa-chevron-up text-[10px]"></i>
                </button>
            </div>
        </div>
    </div>
</footer>

<?php load_partial('scripts', get_defined_vars()); ?>
</body>
</html>
