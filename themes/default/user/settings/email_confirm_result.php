<?php

declare(strict_types=1);

$success = (bool)($success ?? false);
$message = (string)($message ?? '');
?>
<div class="site-container py-12 flex justify-center">
    <div class="card p-8 border rounded-2xl max-w-md w-full text-center space-y-6">
        <?php if ($success): ?>
            <div class="w-16 h-16 rounded-full bg-success/10 text-success flex items-center justify-center text-2xl mx-auto">
                <i class="fa-solid fa-circle-check"></i>
            </div>

            <div class="space-y-2">
                <h1 class="text-2xl font-bold text-color"><?= sanitize(__('members.email_change_confirmed')) ?></h1>
                <p class="text-sm text-muted"><?= sanitize($message) ?></p>
            </div>

            <div class="pt-2">
                <a href="<?= sanitize(route('user.settings.security')) ?>" class="btn btn--primary w-full">
                    <i class="fa-solid fa-shield-halved mr-2"></i><?= sanitize(__('theme.profile_nav.security')) ?>
                </a>
            </div>
        <?php else: ?>
            <div class="w-16 h-16 rounded-full bg-danger/10 text-danger flex items-center justify-center text-2xl mx-auto">
                <i class="fa-solid fa-circle-xmark"></i>
            </div>

            <div class="space-y-2">
                <h1 class="text-2xl font-bold text-color"><?= sanitize(__('messages.error.title')) ?></h1>
                <p class="text-sm text-muted"><?= sanitize($message) ?></p>
            </div>

            <div class="pt-2">
                <a href="<?= sanitize(route('user.settings.security')) ?>" class="btn btn--outline w-full">
                    <i class="fa-solid fa-arrow-left mr-2"></i><?= sanitize(__('theme.profile_nav.security')) ?>
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>
