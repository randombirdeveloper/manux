<?php

declare(strict_types=1);

if (!class_exists(\App\Plugins\DataSaverPlugin\DataSaverPlugin::class) || !\App\Plugins\DataSaverPlugin\DataSaverPlugin::isAttached()) {
    return;
}
?>
<div class="card p-6 border rounded-xl space-y-4" id="profile-optimization-settings">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-lg font-bold text-color mb-1 flex items-center gap-2">
                <i class="fa-solid fa-gauge-high text-primary" aria-hidden="true"></i>
                <span><?= sanitize((string)__('theme.data_saver.title')) ?></span>
            </h2>
            <p class="text-xs text-muted mb-0"><?= sanitize((string)__('data_saver.description')) ?></p>
        </div>
    </div>

    <div class="pt-2">
        <?php \App\Core\FileLoader::include(\App\Core\Path::themePartial('default', 'data-saver-control.php'), ['controlId' => 'profile-ds']); ?>
    </div>
</div>
