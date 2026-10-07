<?php

declare(strict_types=1);

$list = $list ?? [];
$items = (array)($list['items'] ?? []);
$title = sanitize((string)($list['title'] ?? ''));
$emptyState = (array)($list['emptyState'] ?? []);
$pagination = (array)($list['pagination'] ?? []);
?>
<div class="collection-list-container flex flex-col gap-3 w-full" data-component="collection-list">
    <?php if ($title !== ''): ?>
        <h2 class="collection-list-title text-base font-bold text-text mb-1"><?= $title ?></h2>
    <?php endif; ?>

    <?php if (empty($items)): ?>
        <?php \App\Core\FileLoader::include(__DIR__ . '/empty-state.php', ['empty' => $emptyState]); ?>
    <?php else: ?>
        <div class="collection-list-items flex flex-col gap-2">
            <?php foreach ($items as $item): ?>
                <?php \App\Core\FileLoader::include(__DIR__ . '/resource-row.php', ['item' => $item]); ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($pagination)): ?>
        <?php \App\Core\FileLoader::include(__DIR__ . '/pagination.php', ['pagination' => $pagination]); ?>
    <?php endif; ?>
</div>
