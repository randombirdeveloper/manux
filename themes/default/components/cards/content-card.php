<?php

declare(strict_types=1);

$card = $card ?? [];
if (empty($card)) {
    return;
}

$id = sanitize((string)($card['id'] ?? ''));
$title = sanitize((string)($card['title'] ?? ''));
$summary = sanitize((string)($card['summary'] ?? ''));
$href = sanitize((string)($card['href'] ?? ''));
$imageUrl = sanitize((string)($card['imageUrl'] ?? ''));
$authorName = sanitize((string)($card['authorName'] ?? ''));
$authorAvatar = sanitize((string)($card['authorAvatar'] ?? ''));
$publishedAt = sanitize((string)($card['publishedAt'] ?? ''));
$category = sanitize((string)($card['category'] ?? ''));
?>
<article class="content-card flex flex-col rounded-2xl border border-border bg-surface overflow-hidden hover:border-primary/40 transition group" data-card-id="<?= $id ?>">
    <?php if ($imageUrl !== ''): ?>
        <a href="<?= $href ?>" class="content-card__image-wrap aspect-video w-full overflow-hidden bg-surface-variant block relative">
            <img src="<?= $imageUrl ?>" alt="<?= $title ?>" class="w-full h-full object-cover group-hover:scale-105 transition duration-300" loading="lazy" width="400" height="225">
            <?php if ($category !== ''): ?>
                <span class="absolute top-2.5 left-2.5 px-2 py-0.5 rounded-lg text-[10px] font-semibold bg-surface/90 backdrop-blur-sm text-text"><?= $category ?></span>
            <?php endif; ?>
        </a>
    <?php endif; ?>

    <div class="content-card__body p-4 flex flex-col flex-1">
        <?php if ($imageUrl === '' && $category !== ''): ?>
            <span class="text-[10px] font-semibold text-primary uppercase tracking-wider mb-1 block"><?= $category ?></span>
        <?php endif; ?>

        <h3 class="content-card__title text-sm font-bold text-text group-hover:text-primary transition line-clamp-2 mb-1.5">
            <a href="<?= $href ?>"><?= $title ?></a>
        </h3>

        <?php if ($summary !== ''): ?>
            <p class="content-card__summary text-xs text-muted line-clamp-3 mb-4 flex-1"><?= $summary ?></p>
        <?php endif; ?>

        <footer class="content-card__footer flex items-center justify-between pt-3 border-t border-border mt-auto text-xs text-muted">
            <div class="flex items-center gap-2">
                <?php if ($authorAvatar !== ''): ?>
                    <img src="<?= $authorAvatar ?>" alt="<?= $authorName ?>" class="w-5 h-5 rounded-full object-cover" width="20" height="20" loading="lazy">
                <?php endif; ?>
                <span><?= $authorName ?></span>
            </div>
            <?php if ($publishedAt !== ''): ?>
                <time datetime="<?= $publishedAt ?>"><?= $publishedAt ?></time>
            <?php endif; ?>
        </footer>
    </div>
</article>
