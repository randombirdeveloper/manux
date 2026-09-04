<?php

declare(strict_types=1);

$templateEngine = $templateEngine ?? (function_exists('app') && app()->has(\App\View\TemplateEngine::class) ? app(\App\View\TemplateEngine::class) : new \App\View\TemplateEngine());

[$leftColClass, $rightColClass] = match ($settings->columnRatio->value) {
    '60_40' => ['lg:col-span-7', 'lg:col-span-5'],
    '40_60' => ['lg:col-span-5', 'lg:col-span-7'],
    default => ['lg:col-span-6', 'lg:col-span-6'],
};

$leftOrder = $settings->mobileFirstColumn === 'right' ? 'order-2 lg:order-1' : 'order-1';
$rightOrder = $settings->mobileFirstColumn === 'right' ? 'order-1 lg:order-2' : 'order-2';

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
<div class="overview-columns-grid grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="overview-column-left <?= $leftColClass ?> <?= $leftOrder ?> space-y-6">
        <?php foreach ($leftBlocks as $blockKey): ?>
            <div class="overview-block-card p-5 rounded-2xl bg-dark-surface/50 border border-white/5 shadow-md">
                <?= $templateEngine->render('plugin.forum_overview::public/tab_content', [
                    'blockKey' => $blockKey,
                    'settings' => $settings,
                    'snapshot' => $snapshot,
                    'avatarProvider' => $avatarProvider,
                    'templateEngine' => $templateEngine,
                    'showBlockHeader' => true,
                ]) ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="overview-column-right <?= $rightColClass ?> <?= $rightOrder ?> space-y-6">
        <?php foreach ($rightBlocks as $blockKey): ?>
            <div class="overview-block-card p-5 rounded-2xl bg-dark-surface/50 border border-white/5 shadow-md">
                <?= $templateEngine->render('plugin.forum_overview::public/tab_content', [
                    'blockKey' => $blockKey,
                    'settings' => $settings,
                    'snapshot' => $snapshot,
                    'avatarProvider' => $avatarProvider,
                    'templateEngine' => $templateEngine,
                    'showBlockHeader' => true,
                ]) ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>
