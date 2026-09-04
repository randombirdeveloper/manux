<?php

declare(strict_types=1);

use App\Plugins\ForumOverviewPlugin\Enums\OverviewBlock;

$templateEngine = $templateEngine ?? (function_exists('app') && app()->has(\App\View\TemplateEngine::class) ? app(\App\View\TemplateEngine::class) : new \App\View\TemplateEngine());

$visibleTabs = [];
foreach ($settings->enabledTabs as $tabKey) {
    if ($settings->hideEmptyBlocks) {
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
$overviewId = 'overview-' . substr(md5($tenantKey . ($snapshot->generatedAt ?? '')), 0, 8);
?>
<div class="overview-tabs-wrapper space-y-4" id="<?= htmlspecialchars($overviewId) ?>">
    <div class="overview-tabs-nav flex items-center gap-1.5 overflow-x-auto pb-2 border-b border-white/5 no-scrollbar scroll-smooth">
        <?php foreach ($visibleTabs as $tabKey): ?>
            <?php
            $blockEnum = OverviewBlock::tryFrom($tabKey);
            $iconClass = $blockEnum !== null ? $blockEnum->icon() : 'fa-list';
            $isActive = $tabKey === $activeTab;
            $btnClasses = $isActive
                ? 'bg-brand-600/20 text-brand-300 border-brand-500/40 shadow-sm font-semibold'
                : 'bg-dark-surface/40 text-dark-muted hover:text-white hover:bg-white/5 border-transparent';
            ?>
            <button type="button"
                    class="overview-tab-btn px-3.5 py-2 rounded-xl text-xs border transition-all duration-150 whitespace-nowrap flex items-center gap-2 cursor-pointer <?= $btnClasses ?>"
                    data-tab-target="<?= htmlspecialchars($overviewId . '-' . $tabKey) ?>"
                    onclick="(function(btn){
                        var wrap = btn.closest('.overview-tabs-wrapper');
                        wrap.querySelectorAll('.overview-tab-btn').forEach(function(b){
                            b.className = b.className.replace('bg-brand-600/20 text-brand-300 border-brand-500/40 shadow-sm font-semibold', 'bg-dark-surface/40 text-dark-muted hover:text-white hover:bg-white/5 border-transparent');
                        });
                        btn.className = btn.className.replace('bg-dark-surface/40 text-dark-muted hover:text-white hover:bg-white/5 border-transparent', 'bg-brand-600/20 text-brand-300 border-brand-500/40 shadow-sm font-semibold');
                        wrap.querySelectorAll('.overview-tab-pane').forEach(function(p){ p.classList.add('hidden'); });
                        var target = wrap.querySelector('#' + btn.getAttribute('data-tab-target'));
                        if (target) { target.classList.remove('hidden'); }
                    })(this)">
                <?php if (!empty($settings->showIcons)): ?>
                    <i class="fa-solid <?= $iconClass ?> text-[11px]"></i>
                <?php endif; ?>
                <?php $tabLabelKey = $blockEnum !== null ? $blockEnum->labelKey() : ('plugins.forum_overview.blocks.' . $tabKey); ?>
                <span><?= htmlspecialchars(__($tabLabelKey)) ?></span>
            </button>
        <?php endforeach; ?>
    </div>

    <div class="overview-tab-panes">
        <?php foreach ($visibleTabs as $tabKey): ?>
            <div id="<?= htmlspecialchars($overviewId . '-' . $tabKey) ?>"
                 class="overview-tab-pane <?= $tabKey === $activeTab ? '' : 'hidden' ?>"
                 data-tab-id="<?= htmlspecialchars($tabKey) ?>">
                <?= $templateEngine->render('plugin.forum_overview::public/tab_content', [
                    'blockKey' => $tabKey,
                    'settings' => $settings,
                    'snapshot' => $snapshot,
                    'avatarProvider' => $avatarProvider,
                    'templateEngine' => $templateEngine,
                    'showBlockHeader' => false,
                ]) ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>
