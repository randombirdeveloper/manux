<?php

declare(strict_types=1);

$status = (string)($status ?? 'invalid');

$isSuccess = $status === 'success';
$isAlready = $status === 'already_verified';
$isForbidden = $status === 'forbidden';
$isExpired = $status === 'expired';
$isInvalid = !$isSuccess && !$isAlready && !$isForbidden && !$isExpired;

if ($isSuccess) {
    $iconClass = 'fa-solid fa-circle-check';
    $badgeType = 'auth-card__icon-badge--success';
    $heading = (string)__('auth.verification_success_heading');
    $message = (string)__('auth.verification_success_message');
} elseif ($isAlready) {
    $iconClass = 'fa-solid fa-circle-info';
    $badgeType = 'auth-card__icon-badge--info';
    $heading = (string)__('auth.already_verified_heading');
    $message = (string)__('auth.already_verified_message');
} elseif ($isForbidden) {
    $iconClass = 'fa-solid fa-ban';
    $badgeType = 'auth-card__icon-badge--error';
    $heading = (string)__('auth.account_suspended_title');
    $message = (string)__('auth.account_suspended_message');
} else {
    $iconClass = 'fa-solid fa-triangle-exclamation';
    $badgeType = 'auth-card__icon-badge--warning';
    $heading = (string)__('auth.verification_link_expired_heading');
    $message = (string)__('auth.verification_link_expired_message');
}
?>
<div class="auth-card">
    <div class="auth-card__header">
        <div class="auth-card__icon-badge <?= $badgeType ?>" aria-hidden="true">
            <i class="<?= $iconClass ?>"></i>
        </div>
        <h1 class="auth-card__title"><?= sanitize($heading) ?></h1>
    </div>

    <div class="auth-card__body text-center">
        <p class="auth-card__message">
            <?= sanitize($message) ?>
        </p>
    </div>

    <div class="auth-actions auth-actions--stacked mt-6">
        <?php if ($isSuccess || $isAlready): ?>
            <a href="<?= sanitize(route('login')) ?>" class="auth-btn auth-btn--primary auth-btn--block">
                <i class="fa-solid fa-right-to-bracket mr-1.5" aria-hidden="true"></i>
                <?= sanitize((string)__('auth.login_title')) ?>
            </a>
        <?php else: ?>
            <a href="<?= sanitize(route('verification.notice')) ?>" class="auth-btn auth-btn--primary auth-btn--block">
                <i class="fa-solid fa-rotate-right mr-1.5" aria-hidden="true"></i>
                <?= sanitize((string)__('auth.request_new_verification_email')) ?>
            </a>
            <a href="<?= sanitize(route('forum.index')) ?>" class="auth-btn auth-btn--secondary auth-btn--block">
                <i class="fa-solid fa-house mr-1.5" aria-hidden="true"></i>
                <?= sanitize((string)__('auth.back_to_forum')) ?>
            </a>
        <?php endif; ?>
    </div>
</div>
