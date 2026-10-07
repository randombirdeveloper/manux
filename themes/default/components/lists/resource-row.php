<?php

declare(strict_types=1);

$item = $item ?? [];
if (empty($item)) {
    return;
}

$id = sanitize((string)($item['id'] ?? ''));
$title = sanitize((string)($item['title'] ?? ''));
$subtitle = sanitize((string)($item['subtitle'] ?? ''));
$href = sanitize((string)($item['href'] ?? ''));
$icon = sanitize((string)($item['icon'] ?? ''));
$badge = sanitize((string)($item['badge'] ?? ''));
$badgeTone = sanitize((string)($item['badgeTone'] ?? 'neutral'));
$actions = (array)($item['actions'] ?? []);
?>
<div class="resource-row flex items-center justify-between p-3.5 rounded-xl border border-border bg-surface hover:border-primary/40 transition gap-3" data-resource-id="<?= $id ?>">
    <div class="resource-row__main flex items-center gap-3 min-w-0 flex-1">
        <?php if ($icon !== ''): ?>
            <div class="resource-row__icon w-9 h-9 rounded-xl bg-surface-variant flex items-center justify-center text-primary shrink-0 text-sm">
                <i class="fa-solid fa-<?= $icon ?>" aria-hidden="true"></i>
            </div>
        <?php endif; ?>
        <div class="resource-row__details min-w-0 flex-1">
            <div class="flex items-center gap-2">
                <?php if ($href !== ''): ?>
                    <a href="<?= $href ?>" class="resource-row__title text-sm font-semibold text-text hover:text-primary transition truncate block"><?= $title ?></a>
                <?php else: ?>
                    <span class="resource-row__title text-sm font-semibold text-text truncate block"><?= $title ?></span>
                <?php endif; ?>

                <?php if ($badge !== ''): ?>
                    <span class="resource-row__badge badge badge--<?= $badgeTone ?> px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase shrink-0"><?= $badge ?></span>
                <?php endif; ?>
            </div>
            <?php if ($subtitle !== ''): ?>
                <p class="resource-row__subtitle text-xs text-muted truncate mt-0.5"><?= $subtitle ?></p>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($actions)): ?>
        <div class="resource-row__actions flex items-center gap-1.5 shrink-0">
            <?php foreach ($actions as $action): ?>
                <?php
                $aUrl = sanitize((string)($action['url'] ?? '#'));
                $aLabel = sanitize((string)($action['label'] ?? ''));
                $aIcon = sanitize((string)($action['icon'] ?? ''));
                $aTone = sanitize((string)($action['tone'] ?? 'default'));
                ?>
                <a href="<?= $aUrl ?>" class="btn btn-icon btn-sm px-2 py-1 rounded-lg text-xs font-medium border border-border text-muted hover:text-text" aria-label="<?= $aLabel ?>" title="<?= $aLabel ?>">
                    <?php if ($aIcon !== ''): ?>
                        <i class="fa-solid fa-<?= $aIcon ?>" aria-hidden="true"></i>
                    <?php else: ?>
                        <span><?= $aLabel ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
