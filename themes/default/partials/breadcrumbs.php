<?php

declare(strict_types=1);

$breadcrumbs = $breadcrumbs ?? [];
if (empty($breadcrumbs)) {
    $breadcrumbs = [
        ['label' => (string)__('theme.breadcrumbs.home'), 'url' => function_exists('route') ? route('forum.index') : url('/')]
    ];
    if (isset($category) && is_object($category)) {
        $cSlug = (string)($category->slug ?? $category->id);
        $catUrl = function_exists('route') ? route('categories.show', ['slug' => $cSlug, 'id' => (string)$category->id]) : url('/category/' . $cSlug);
        $isCatActive = !isset($thread);
        $breadcrumbs[] = ['label' => (string)$category->name, 'url' => $catUrl, 'active' => $isCatActive];
    } elseif (isset($category) && is_array($category)) {
        $catSlug = (string)($category['slug'] ?? ($category['id'] ?? ''));
        $catId = (string)($category['id'] ?? $catSlug);
        $catUrl = function_exists('route') ? route('categories.show', ['slug' => $catSlug, 'id' => $catId]) : url('/category/' . $catSlug);
        $isCatActive = !isset($thread);
        $breadcrumbs[] = ['label' => (string)($category['name'] ?? ''), 'url' => $catUrl, 'active' => $isCatActive];
    }

    if (isset($thread) && is_object($thread)) {
        $threadUrl = function_exists('route') ? route('threads.show', ['id' => $thread->id]) : url('/threads/' . $thread->id);
        $breadcrumbs[] = ['label' => (string)$thread->title, 'url' => $threadUrl, 'active' => true];
    }

    if (!isset($category) && !isset($thread)) {
        $isDiscussion = isset($threads) || (isset($title) && !empty($title));
        if ($isDiscussion) {
            $discLabel = !empty($title) ? (string)$title : (string)__('theme.discussions.title');
            $breadcrumbs[] = [
                'label' => $discLabel,
                'url' => function_exists('route') ? route('threads.index') : url('/threads'),
                'active' => true,
            ];
        }
    }
}
?>
<nav class="breadcrumb-bar forum-card" aria-label="<?= htmlspecialchars((string)__('theme.breadcrumbs.nav')) ?>">
    <ol class="breadcrumb-list" itemscope itemtype="https://schema.org/BreadcrumbList">
        <?php foreach ($breadcrumbs as $i => $item): ?>
            <?php $isLast = ($i === count($breadcrumbs) - 1) || !empty($item['active']); ?>
            <li class="breadcrumb-item <?= $isLast ? 'breadcrumb-item--active' : '' ?>"<?= $isLast ? ' aria-current="page"' : '' ?> itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
                <?php if ($i === 0): ?>
                    <i class="fa-solid fa-house breadcrumb-item__icon mr-1" aria-hidden="true"></i>
                <?php endif; ?>
                <?php if (!$isLast && !empty($item['url'])): ?>
                    <a itemprop="item" href="<?= htmlspecialchars((string)$item['url']) ?>"><span itemprop="name"><?= htmlspecialchars((string)$item['label']) ?></span></a>
                <?php else: ?>
                    <span itemprop="name"><?= htmlspecialchars((string)$item['label']) ?></span>
                <?php endif; ?>
                <meta itemprop="position" content="<?= $i + 1 ?>" />
            </li>
            <?php if (!$isLast): ?>
                <li class="breadcrumb-separator" aria-hidden="true">
                    <i class="fa-solid fa-chevron-right"></i>
                </li>
            <?php endif; ?>
        <?php endforeach; ?>
    </ol>
</nav>
