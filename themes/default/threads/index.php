<?php

declare(strict_types=1);

if (!empty($content)) {
    echo $content;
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
<?php require dirname(__DIR__) . '/partials/breadcrumbs.php'; ?>

<div class="site-container py-6">
    <?= $listHtml ?>
</div>
