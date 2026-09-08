<?php

declare(strict_types=1);

$templateEngine = $templateEngine ?? (function_exists('app') && app()->has(\App\View\TemplateEngine::class) ? app(\App\View\TemplateEngine::class) : new \App\View\TemplateEngine());

$isMember = !empty($_SESSION['user']);
$isGuest = !$isMember;
if ($isGuest && !in_array('guest', $settings->visitorVisibility, true)) {
    return;
}
if ($isMember && !in_array('member', $settings->visitorVisibility, true)) {
    return;
}

$autoRefreshAttrs = '';
if ($settings->autoRefreshEnabled && $settings->autoRefreshIntervalSeconds >= 30) {
    $interval = $settings->autoRefreshIntervalSeconds;
    $fragmentUrl = function_exists('route') ? route('plugins_forum_overview_fragment') : '/overview/fragment';
    $autoRefreshAttrs = ' hx-get="' . htmlspecialchars($fragmentUrl) . '" hx-trigger="every ' . $interval . 's" hx-swap="outerHTML"';
}
?>
<section class="overview-shell bg-dark-surface/60 backdrop-blur-md rounded-2xl border border-dark-border p-6 shadow-xl space-y-5" data-overview-density="<?= htmlspecialchars($settings->density->value) ?>"<?= $autoRefreshAttrs ?>>
    <?php if ($settings->showTitle): ?>
        <div class="overview-header flex items-center justify-between gap-4 pb-4 border-b border-white/5">
            <h2 class="text-lg font-bold text-white tracking-tight flex items-center gap-2.5 m-0">
                <span class="w-8 h-8 rounded-lg bg-brand-600/10 border border-white/10 flex items-center justify-center text-brand-500 text-sm">
                    <i class="fa-solid fa-table-columns text-brand-500"></i>
                </span>
                <span><?= htmlspecialchars($settings->getTitle($locale ?? 'en')) ?></span>
            </h2>
            <button type="button" class="p-1.5 text-dark-muted hover:text-white rounded-lg hover:bg-white/5 transition-colors cursor-pointer" data-collapse-target="#overview-section-body" data-collapse-storage="collapse_section_overview" aria-expanded="true" aria-label="<?= htmlspecialchars($settings->getTitle($locale ?? 'en')) ?>">
                <i class="fa-solid fa-chevron-up text-xs transition-transform duration-200"></i>
            </button>
        </div>
    <?php endif; ?>

    <div class="overview-body transition-all duration-200" id="overview-section-body">
        <?php if ($settings->mode->value === 'columns'): ?>
            <?= $templateEngine->render('plugin.forum_overview::public/columns', [
                'settings' => $settings,
                'snapshot' => $snapshot,
                'avatarProvider' => $avatarProvider,
                'tenantKey' => $tenantKey,
                'locale' => $locale ?? 'en',
                'templateEngine' => $templateEngine,
            ]) ?>
        <?php else: ?>
            <?= $templateEngine->render('plugin.forum_overview::public/tabs', [
                'settings' => $settings,
                'snapshot' => $snapshot,
                'avatarProvider' => $avatarProvider,
                'tenantKey' => $tenantKey,
                'locale' => $locale ?? 'en',
                'templateEngine' => $templateEngine,
            ]) ?>
        <?php endif; ?>
    </div>
</section>
