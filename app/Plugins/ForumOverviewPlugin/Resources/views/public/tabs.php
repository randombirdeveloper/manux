<?php

declare(strict_types=1);

use App\Plugins\ForumOverviewPlugin\Enums\OverviewBlock;

$templateEngine = $templateEngine ?? (function_exists('app') && app()->has(\App\View\TemplateEngine::class) ? app(\App\View\TemplateEngine::class) : new \App\View\TemplateEngine());

$locale = $locale ?? (function_exists('current_locale') ? current_locale() : 'tr');
if (!isset($visibleTabs) || !is_array($visibleTabs)) {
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
}

$activeTab = (isset($activeTab) && in_array($activeTab, $visibleTabs, true))
    ? $activeTab
    : (in_array($settings->defaultTab, $visibleTabs, true) ? $settings->defaultTab : ($visibleTabs[0] ?? 'recent_topics'));
$overviewId = (string)($overviewId ?? 'overview-primary');
?>
<div class="overview-tabs-wrapper" data-overview-tabs>
    <div class="overview-tabs-track" data-overview-track>
        <button type="button"
                class="overview-tabs-nav-btn overview-tabs-nav-btn--prev"
                data-overview-nav="prev"
                aria-label="<?= htmlspecialchars((string)__('plugins.forum_overview.prev_tabs', [], $locale)) ?>"
                disabled>
            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
        </button>
        <div class="overview-tabs-nav" role="tablist">
            <?php foreach ($visibleTabs as $tabKey): ?>
                <?php
                $blockEnum = OverviewBlock::tryFrom($tabKey);
                $iconClass = $blockEnum !== null ? $blockEnum->icon() : 'fa-list';
                $isActive = $tabKey === $activeTab;
                $tabId = $overviewId . '-tab-' . $tabKey;
                $panelId = $overviewId . '-panel-' . $tabKey;
                $tabLabelKey = $blockEnum !== null ? $blockEnum->labelKey() : ('plugins.forum_overview.blocks.' . $tabKey);
                $tabLabel = (string)__($tabLabelKey, [], $locale);
                ?>
                <button type="button"
                        id="<?= htmlspecialchars($tabId) ?>"
                        class="overview-tab-btn<?= $isActive ? ' overview-tab-btn--active' : '' ?>"
                        role="tab"
                        aria-selected="<?= $isActive ? 'true' : 'false' ?>"
                        aria-controls="<?= htmlspecialchars($panelId) ?>"
                        tabindex="<?= $isActive ? '0' : '-1' ?>"
                        data-tab-target="<?= htmlspecialchars($panelId) ?>"
                        data-tab-key="<?= htmlspecialchars($tabKey) ?>"
                        title="<?= htmlspecialchars($tabLabel) ?>"
                        aria-label="<?= htmlspecialchars($tabLabel) ?>">
                    <?php if (!empty($settings->showIcons)): ?>
                        <i class="fa-solid <?= htmlspecialchars($iconClass) ?>" aria-hidden="true"></i>
                    <?php endif; ?>
                    <span><?= htmlspecialchars($tabLabel) ?></span>
                </button>
            <?php endforeach; ?>
        </div>
        <button type="button"
                class="overview-tabs-nav-btn overview-tabs-nav-btn--next"
                data-overview-nav="next"
                aria-label="<?= htmlspecialchars((string)__('plugins.forum_overview.next_tabs', [], $locale)) ?>">
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
        </button>
    </div>

    <div class="overview-tab-panes">
        <?php foreach ($visibleTabs as $tabKey): ?>
            <?php $isActive = $tabKey === $activeTab; ?>
            <div id="<?= htmlspecialchars($overviewId . '-panel-' . $tabKey) ?>"
                 class="overview-tab-pane"
                 role="tabpanel"
                 aria-labelledby="<?= htmlspecialchars($overviewId . '-tab-' . $tabKey) ?>"
                 <?= $isActive ? '' : 'hidden' ?>
                 data-tab-id="<?= htmlspecialchars($tabKey) ?>">
                <?= $templateEngine->render('plugin.forum_overview::public/tab_content', [
                    'blockKey' => $tabKey,
                    'settings' => $settings,
                    'snapshot' => $snapshot,
                    'avatarProvider' => $avatarProvider,
                    'templateEngine' => $templateEngine,
                    'showBlockHeader' => false,
                    'locale' => $locale,
                ]) ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>
