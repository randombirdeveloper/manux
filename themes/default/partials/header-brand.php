<?php

declare(strict_types=1);

$headerConfig = $headerConfig ?? header_config();
$logoConfig = $logoConfig ?? $headerConfig->getLogoConfig();
$logoText = !empty($logoConfig['text_key']) ? __((string)$logoConfig['text_key']) : ($siteTitle ?? 'Manux');
$logoIcon = (string)($logoConfig['icon'] ?? 'fa-fire-flame-curved');
$logoSrc = (string)($logoConfig['src'] ?? '');
$brandProps = isset($shellModel) && $shellModel instanceof \App\View\ViewModels\ShellViewModel
    ? $shellModel->getShellNodeProps('hdr-brand', 'header-brand', 'header-logo')
    : [];
if (($brandProps['visible'] ?? true) === false) {
    return;
}
$logoText = (string)($brandProps['logo_text'] ?? ($brandProps['title'] ?? $logoText));
$logoSrc = (string)($brandProps['logo_url'] ?? ($brandProps['image_url'] ?? $logoSrc));
?>
<div class="site-header__brand">
    <a href="<?= sanitize(route('forum.index')) ?>" class="site-header__brand no-underline" aria-label="<?= sanitize($logoText) ?>">
        <?php if (!empty($logoSrc)): ?>
            <img src="<?= sanitize(url($logoSrc)) ?>" alt="<?= sanitize($logoText) ?>" class="site-header__brand-logo" width="36" height="36" decoding="async" fetchpriority="high" />
        <?php else: ?>
            <div class="site-header__brand-mark" aria-hidden="true">
                <i class="<?= sanitize(normalize_fa_icon($logoIcon, 'fa-comments')) ?>"></i>
            </div>
        <?php endif; ?>
        <span class="site-header__brand-title">
            <?= sanitize($logoText) ?><span class="text-primary">.</span>
        </span>
    </a>
</div>
