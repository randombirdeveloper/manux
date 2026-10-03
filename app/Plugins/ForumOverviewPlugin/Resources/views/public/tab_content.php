<?php

declare(strict_types=1);

$templateEngine = $templateEngine ?? (function_exists('app') && app()->has(\App\View\TemplateEngine::class) ? app(\App\View\TemplateEngine::class) : new \App\View\TemplateEngine());
$blockKey = (string)($blockKey ?? 'recent_topics');
$locale = $locale ?? (function_exists('current_locale') ? current_locale() : 'tr');
$data = $snapshot->get($blockKey);
$showBlockHeader = !empty($showBlockHeader);
?>
<div class="overview-block-container" data-overview-block="<?= htmlspecialchars($blockKey) ?>">
    <?php if ($showBlockHeader): ?>
        <?= $templateEngine->render('plugin.forum_overview::partials/block_header', [
            'blockKey' => $blockKey,
            'settings' => $settings,
            'locale' => $locale,
        ]) ?>
    <?php endif; ?>

    <?php if ($blockKey === 'forum_totals'): ?>
        <?= $templateEngine->render('plugin.forum_overview::partials/totals', [
            'totalsData' => $data,
            'settings' => $settings,
            'avatarProvider' => $avatarProvider,
            'locale' => $locale,
        ]) ?>
    <?php elseif (in_array($blockKey, ['recent_topics', 'active_topics', 'most_replied_topics', 'most_viewed_topics', 'unanswered_topics'], true)): ?>
        <?php $rows = is_array($data) ? $data : []; ?>
        <?php if (empty($rows)): ?>
            <?= $templateEngine->render('plugin.forum_overview::partials/empty_state', [
                'blockKey' => $blockKey,
                'settings' => $settings,
                'locale' => $locale,
            ]) ?>
        <?php else: ?>
            <div class="overview-list">
                <?php foreach ($rows as $row): ?>
                    <?= $templateEngine->render('plugin.forum_overview::partials/topic_row', [
                        'row' => $row,
                        'blockKey' => $blockKey,
                        'settings' => $settings,
                        'avatarProvider' => $avatarProvider,
                        'locale' => $locale,
                    ]) ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php elseif ($blockKey === 'recent_replies'): ?>
        <?php $rows = is_array($data) ? $data : []; ?>
        <?php if (empty($rows)): ?>
            <?= $templateEngine->render('plugin.forum_overview::partials/empty_state', [
                'blockKey' => $blockKey,
                'settings' => $settings,
                'locale' => $locale,
            ]) ?>
        <?php else: ?>
            <div class="overview-list">
                <?php foreach ($rows as $row): ?>
                    <?= $templateEngine->render('plugin.forum_overview::partials/reply_row', [
                        'row' => $row,
                        'blockKey' => $blockKey,
                        'settings' => $settings,
                        'avatarProvider' => $avatarProvider,
                        'locale' => $locale,
                    ]) ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <?php $rows = is_array($data) ? $data : []; ?>
        <?php if (empty($rows)): ?>
            <?= $templateEngine->render('plugin.forum_overview::partials/empty_state', [
                'blockKey' => $blockKey,
                'settings' => $settings,
                'locale' => $locale,
            ]) ?>
        <?php else: ?>
            <div class="overview-list">
                <?php foreach ($rows as $row): ?>
                    <?= $templateEngine->render('plugin.forum_overview::partials/member_row', [
                        'row' => $row,
                        'blockKey' => $blockKey,
                        'settings' => $settings,
                        'avatarProvider' => $avatarProvider,
                        'locale' => $locale,
                    ]) ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
