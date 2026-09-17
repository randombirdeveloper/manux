<?php

declare(strict_types=1);

$message = (string)($message ?? __('auth.registration_closed_default_message'));
?>
<div class="auth-card">
    <div class="auth-card__header">
        <div class="auth-card__icon-badge auth-card__icon-badge--warning" aria-hidden="true">
            <i class="fa-solid fa-lock"></i>
        </div>
        <h1 class="auth-card__title"><?= sanitize((string)__('auth.registration_closed_title')) ?></h1>
    </div>

    <div class="auth-card__body text-center">
        <p class="auth-card__message">
            <?= sanitize($message) ?>
        </p>
    </div>

    <div class="auth-actions auth-actions--stacked mt-6">
        <a href="<?= sanitize(route('forum.index')) ?>" class="auth-btn auth-btn--primary auth-btn--block">
            <i class="fa-solid fa-house mr-1.5" aria-hidden="true"></i>
            <?= sanitize((string)__('auth.back_to_forum')) ?>
        </a>
        <a href="<?= sanitize(route('login')) ?>" class="auth-btn auth-btn--secondary auth-btn--block">
            <i class="fa-solid fa-right-to-bracket mr-1.5" aria-hidden="true"></i>
            <?= sanitize((string)__('auth.login_title')) ?>
        </a>
    </div>
</div>
