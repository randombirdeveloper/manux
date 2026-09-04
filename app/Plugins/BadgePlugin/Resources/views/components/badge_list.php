<?php

declare(strict_types=1);
?>
<div class="flex items-center gap-2 flex-wrap my-2">
    <?php foreach ($badges as $badge): ?>
        <?php
        $name = htmlspecialchars((string)($badge['name'] ?? ''), ENT_QUOTES, 'UTF-8');
        $icon = htmlspecialchars((string)($badge['icon'] ?? 'fa-solid fa-award'), ENT_QUOTES, 'UTF-8');
        $color = htmlspecialchars((string)($badge['color'] ?? '#6366F1'), ENT_QUOTES, 'UTF-8');
        ?>
        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-dark-bg border border-dark-border text-white shadow-sm" data-badge-color="<?= $color ?>" title="<?= $name ?>">
            <i class="<?= $icon ?>"></i><span><?= $name ?></span>
        </span>
    <?php endforeach; ?>
</div>
