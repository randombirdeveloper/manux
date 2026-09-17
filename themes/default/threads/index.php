<?php

declare(strict_types=1);

if (has_content() || !empty($content)) {
    load_content();
    return;
}

$threadListComp = new \App\View\Components\Forum\ThreadListComponent();
$listHtml = $threadListComp->render([
    'presentation' => 'discussion-index',
    'limit' => (int)($pagination['perPage'] ?? 20),
    'show_filters' => true,
], get_defined_vars());

$isHtmx = !empty($is_htmx)
    || (isset($_SERVER['HTTP_HX_REQUEST']) && strtolower((string)$_SERVER['HTTP_HX_REQUEST']) === 'true' && empty($_SERVER['HTTP_HX_BOOSTED']));

if ($isHtmx) {
    echo $listHtml;
    return;
}
?>
<div class="site-container py-6">
    <?php \App\Core\FileLoader::include(\App\Core\Path::themePartial('default', 'breadcrumbs.php'), get_defined_vars()); ?>
    <?= $listHtml ?>
</div>
