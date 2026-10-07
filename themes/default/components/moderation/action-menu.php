<?php

declare(strict_types=1);

$actions = (array)($actions ?? []);
if (empty($actions)) {
    return;
}
$menuId = sanitize((string)($menuId ?? uniqid('act_menu_', false)));
?>
<div class="action-menu relative inline-block text-left" data-component="action-menu" id="<?= $menuId ?>">
    <button type="button" class="btn btn-icon btn-sm px-2 py-1.5 rounded-xl border border-border bg-surface text-muted hover:text-text focus:outline-none" aria-haspopup="true" aria-expanded="false" data-dropdown-toggle="<?= $menuId ?>">
        <i class="fa-solid fa-ellipsis-vertical" aria-hidden="true"></i>
    </button>
    <div class="action-menu-dropdown hidden absolute right-0 mt-1.5 w-48 rounded-2xl border border-border bg-surface shadow-lg py-1.5 z-20" role="menu">
        <?php foreach ($actions as $act): ?>
            <?php
            $actUrl = sanitize((string)($act['url'] ?? '#'));
            $actLabel = sanitize((string)($act['label'] ?? ''));
            $actIcon = sanitize((string)($act['icon'] ?? ''));
            $actTone = sanitize((string)($act['tone'] ?? 'default'));
            $isDangerous = $actTone === 'danger';
            ?>
            <a href="<?= $actUrl ?>" class="action-menu-item flex items-center gap-2.5 px-3 py-2 text-xs font-medium <?= $isDangerous ? 'text-danger hover:bg-danger/10' : 'text-text hover:bg-surface-variant' ?> transition" role="menuitem">
                <?php if ($actIcon !== ''): ?>
                    <i class="fa-solid fa-<?= $actIcon ?> w-4 text-center" aria-hidden="true"></i>
                <?php endif; ?>
                <span><?= $actLabel ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</div>
