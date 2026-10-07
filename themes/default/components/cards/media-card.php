<?php

declare(strict_types=1);

$media = $media ?? [];
if (empty($media)) {
    return;
}

$id = sanitize((string)($media['id'] ?? ''));
$title = sanitize((string)($media['title'] ?? ''));
$type = sanitize((string)($media['type'] ?? 'image'));
$url = sanitize((string)($media['url'] ?? ''));
$thumbUrl = sanitize((string)($media['thumbUrl'] ?? $url));
$size = sanitize((string)($media['size'] ?? ''));
$mime = sanitize((string)($media['mime'] ?? ''));
?>
<div class="media-card flex flex-col rounded-2xl border border-border bg-surface overflow-hidden hover:border-primary/40 transition group" data-media-id="<?= $id ?>">
    <div class="media-card__preview aspect-square w-full bg-surface-variant relative overflow-hidden flex items-center justify-center">
        <?php if ($type === 'image' && $thumbUrl !== ''): ?>
            <img src="<?= $thumbUrl ?>" alt="<?= $title ?>" class="w-full h-full object-cover group-hover:scale-105 transition duration-300" loading="lazy" width="200" height="200">
        <?php else: ?>
            <i class="fa-solid fa-file-lines text-3xl text-muted" aria-hidden="true"></i>
        <?php endif; ?>
        <span class="media-card__badge absolute bottom-2 right-2 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-surface/90 text-text uppercase"><?= $type ?></span>
    </div>
    <div class="media-card__info p-3 flex flex-col gap-0.5">
        <span class="media-card__title text-xs font-semibold text-text truncate" title="<?= $title ?>"><?= $title ?></span>
        <?php if ($size !== ''): ?>
            <span class="media-card__size text-[11px] text-muted"><?= $size ?></span>
        <?php endif; ?>
    </div>
</div>
