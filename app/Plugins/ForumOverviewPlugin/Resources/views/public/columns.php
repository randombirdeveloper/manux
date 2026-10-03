<?php

declare(strict_types=1);

$templateEngine = $templateEngine ?? (function_exists('app') && app()->has(\App\View\TemplateEngine::class) ? app(\App\View\TemplateEngine::class) : new \App\View\TemplateEngine());
$locale = $locale ?? (function_exists('current_locale') ? current_locale() : 'tr');

[$leftColClass, $rightColClass] = match ($settings->columnRatio->value) {
    '60_40' => ['overview-column--span-7', 'overview-column--span-5'],
    '40_60' => ['overview-column--span-5', 'overview-column--span-7'],
    default => ['overview-column--span-6', 'overview-column--span-6'],
};

$leftOrder = $settings->mobileFirstColumn === 'right' ? 'overview-column--mobile-order-2' : 'overview-column--mobile-order-1';
$rightOrder = $settings->mobileFirstColumn === 'right' ? 'overview-column--mobile-order-1' : 'overview-column--mobile-order-2';

$filterBlocks = static function (array $blocks) use ($settings, $snapshot): array {
    if (!$settings->hideEmptyBlocks) {
        return $blocks;
    }
    $visible = [];
    foreach ($blocks as $b) {
        $data = $snapshot->get($b);
        if ($b === 'forum_totals') {
            $totalCount = (int)($data['total_topics'] ?? 0) + (int)($data['total_posts'] ?? 0) + (int)($data['total_members'] ?? 0);
            if ($totalCount > 0) {
                $visible[] = $b;
            }
        } elseif (!empty($data)) {
            $visible[] = $b;
        }
    }
    return $visible;
};

$leftBlocks = $filterBlocks($settings->leftBlocks);
$rightBlocks = $filterBlocks($settings->rightBlocks);

if (empty($leftBlocks) && !empty($settings->leftBlocks) && empty($rightBlocks) && !empty($settings->rightBlocks)) {
    $leftBlocks = $settings->leftBlocks;
    $rightBlocks = $settings->rightBlocks;
}
?>
<div class="overview-columns-grid">
    <div class="overview-column <?= $leftColClass ?> <?= $leftOrder ?> overview-column--desktop-order-1">
        <?php foreach ($leftBlocks as $blockKey): ?>
            <div class="overview-block-card">
                <?= $templateEngine->render('plugin.forum_overview::public/tab_content', [
                    'blockKey' => $blockKey,
                    'settings' => $settings,
                    'snapshot' => $snapshot,
                    'avatarProvider' => $avatarProvider,
                    'templateEngine' => $templateEngine,
                    'showBlockHeader' => true,
                    'locale' => $locale,
                ]) ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="overview-column <?= $rightColClass ?> <?= $rightOrder ?> overview-column--desktop-order-2">
        <?php foreach ($rightBlocks as $blockKey): ?>
            <div class="overview-block-card">
                <?= $templateEngine->render('plugin.forum_overview::public/tab_content', [
                    'blockKey' => $blockKey,
                    'settings' => $settings,
                    'snapshot' => $snapshot,
                    'avatarProvider' => $avatarProvider,
                    'templateEngine' => $templateEngine,
                    'showBlockHeader' => true,
                    'locale' => $locale,
                ]) ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>
