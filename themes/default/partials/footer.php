<?php

declare(strict_types=1);

static $isRenderingSharedFooter = false;

$builderRenderer = function_exists('app') && app()->has(\App\View\PageBuilder\PageBuilderRenderer::class)
    ? app(\App\View\PageBuilder\PageBuilderRenderer::class)
    : new \App\View\PageBuilder\PageBuilderRenderer();

$customFooterHtml = null;
if (!$isRenderingSharedFooter) {
    $isRenderingSharedFooter = true;
    try {
        $customFooterHtml = $builderRenderer->renderSavedSharedLayout('footer', get_defined_vars());
    } finally {
        $isRenderingSharedFooter = false;
    }
}

$showShellFooter = !isset($shellModel) || !$shellModel instanceof \App\View\ViewModels\ShellViewModel || $shellModel->isShellNodeVisible('shell-footer', 'footer');

if (!$showShellFooter) {
    $customFooterHtml = '';
} elseif ($customFooterHtml !== null && $customFooterHtml !== '') {
    echo $customFooterHtml;
} elseif ($showShellFooter) {
    load_partial('footer-content', get_defined_vars());
}

load_partial('scripts', get_defined_vars());
?>
</body>
</html>
