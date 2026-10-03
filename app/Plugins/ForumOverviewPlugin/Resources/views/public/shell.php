<?php

declare(strict_types=1);

$templateEngine = $templateEngine ?? (function_exists('app') && app()->has(\App\View\TemplateEngine::class) ? app(\App\View\TemplateEngine::class) : new \App\View\TemplateEngine());
$locale = $locale ?? (function_exists('current_locale') ? current_locale() : 'tr');

$isMember = !empty($_SESSION['user']);
$isGuest = !$isMember;
if ($isGuest && !in_array('guest', $settings->visitorVisibility, true)) {
    return;
}
if ($isMember && !in_array('member', $settings->visitorVisibility, true)) {
    return;
}

$safeInstanceKey = preg_replace('/[^a-zA-Z0-9_-]/', '-', (string)($instanceKey ?? 'primary')) ?: 'primary';
$overviewId = 'overview-' . substr(hash('sha256', $tenantKey . ':' . $safeInstanceKey), 0, 12);

$visibleTabs = [];
foreach ($settings->enabledTabs as $tabKey) {
    $isTopicBlock = in_array($tabKey, ['recent_topics', 'active_topics', 'recent_replies', 'most_replied_topics', 'most_viewed_topics', 'unanswered_topics'], true);
    if ($settings->hideEmptyBlocks && !$isTopicBlock) {
        $blockData = $snapshot->get($tabKey);
        if ($tabKey === 'forum_totals') {
            $totalCount = (int)($blockData['total_topics'] ?? 0) + (int)($blockData['total_posts'] ?? 0) + (int)($blockData['total_members'] ?? 0);
            if ($totalCount === 0) {
                continue;
            }
        } elseif (empty($blockData)) {
            continue;
        }
    }
    $visibleTabs[] = $tabKey;
}

if (empty($visibleTabs) && !empty($settings->enabledTabs)) {
    $visibleTabs = $settings->enabledTabs;
}

$activeTab = in_array($settings->defaultTab, $visibleTabs, true) ? $settings->defaultTab : ($visibleTabs[0] ?? 'recent_topics');
$activePaneId = $overviewId . '-panel-' . $activeTab;
$collapseStorageKey = 'overview:' . $tenantKey . ':' . $safeInstanceKey . ':collapsed';
$autoRefreshAttrs = '';
if ($settings->autoRefreshEnabled && $settings->autoRefreshIntervalSeconds >= 30) {
    $interval = $settings->autoRefreshIntervalSeconds;
    $fragmentUrl = route('forum_overview.fragment', [], $locale);
    $autoRefreshAttrs = ' hx-get="' . htmlspecialchars($fragmentUrl . '?tab=' . rawurlencode($activeTab)) . '" hx-trigger="every ' . $interval . 's" hx-target="#' . htmlspecialchars($activePaneId) . '" hx-swap="innerHTML"';
}
?>
<section class="overview-shell" id="<?= htmlspecialchars($overviewId) ?>" data-overview-root data-overview-density="<?= htmlspecialchars($settings->density->value) ?>">
    <div class="overview-poller hidden" aria-hidden="true"<?= $autoRefreshAttrs ?>></div>
    <?php if ($settings->showTitle): ?>
        <div class="overview-header">
            <h2 class="overview-header__title">
                <span class="overview-header__icon">
                    <i class="fa-solid fa-comments"></i>
                </span>
                <span><?= htmlspecialchars($settings->getTitle($locale)) ?></span>
            </h2>
            <div class="overview-header__actions">
                <?php
                $createTopicUrl = route('threads.create', [], $locale);
                $newTopicUrl = $isMember
                    ? $createTopicUrl
                    : route('login', [], $locale) . '?return_to=' . urlencode($createTopicUrl);
                ?>
                <a href="<?= htmlspecialchars($newTopicUrl) ?>" class="btn btn--primary btn--sm overview-new-topic-btn">
                    <i class="fa-solid fa-plus"></i>
                    <span><?= htmlspecialchars(ltrim((string)__('plugins.forum_overview.new_topic', [], $locale), '+ ')) ?></span>
                </a>
                <button type="button" class="overview-collapse" data-overview-collapse aria-expanded="true" aria-controls="<?= htmlspecialchars($overviewId . '-body') ?>" data-collapse-storage="<?= htmlspecialchars($collapseStorageKey) ?>" aria-label="<?= htmlspecialchars($settings->getTitle($locale)) ?>">
                    <i class="fa-solid fa-chevron-up"></i>
                </button>
            </div>
        </div>
    <?php endif; ?>

    <div class="overview-body" id="<?= htmlspecialchars($overviewId . '-body') ?>">
        <?php if ($settings->mode->value === 'columns'): ?>
            <?= $templateEngine->render('plugin.forum_overview::public/columns', [
                'settings' => $settings,
                'snapshot' => $snapshot,
                'avatarProvider' => $avatarProvider,
                'tenantKey' => $tenantKey,
                'locale' => $locale,
                'templateEngine' => $templateEngine,
                'overviewId' => $overviewId,
                'visibleTabs' => $visibleTabs,
                'activeTab' => $activeTab,
            ]) ?>
        <?php else: ?>
            <?= $templateEngine->render('plugin.forum_overview::public/tabs', [
                'settings' => $settings,
                'snapshot' => $snapshot,
                'avatarProvider' => $avatarProvider,
                'tenantKey' => $tenantKey,
                'locale' => $locale,
                'templateEngine' => $templateEngine,
                'overviewId' => $overviewId,
                'visibleTabs' => $visibleTabs,
                'activeTab' => $activeTab,
            ]) ?>
        <?php endif; ?>
    </div>
</section>
