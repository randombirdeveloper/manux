<?php

declare(strict_types=1);

$token = (string)($token ?? '');
$targetEmail = (string)($targetEmail ?? '');
$valid = (bool)($valid ?? false);
$expired = (bool)($expired ?? false);
$error = $error ?? null;
$csrfToken = (string)($csrfToken ?? \App\Http\Middlewares\CsrfMiddleware::getToken());
?>
<div class="site-container py-12 flex justify-center">
    <div class="card p-8 border rounded-2xl max-w-md w-full text-center space-y-6">
        <?php if ($valid): ?>
            <div class="w-16 h-16 rounded-full bg-primary/10 text-primary flex items-center justify-center text-2xl mx-auto">
                <i class="fa-solid fa-envelope-circle-check"></i>
            </div>

            <div class="space-y-2">
                <h1 class="text-2xl font-bold text-color"><?= sanitize(__('members.confirm_email_change')) ?></h1>
                <p class="text-sm text-muted">
                    <?= sanitize(str_replace(':email', $targetEmail, (string)__('members.confirm_email_desc'))) ?>
                </p>
            </div>

            <form method="POST" action="<?= sanitize(route('user.email_change.confirm.post', ['token' => $token])) ?>" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?= sanitize($csrfToken) ?>" />
                <input type="hidden" name="token" value="<?= sanitize($token) ?>" />

                <button type="submit" class="btn btn--primary w-full py-3">
                    <i class="fa-solid fa-check mr-2"></i><?= sanitize(__('members.confirm_button')) ?>
                </button>
            </form>
        <?php else: ?>
            <div class="w-16 h-16 rounded-full bg-danger/10 text-danger flex items-center justify-center text-2xl mx-auto">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>

            <div class="space-y-2">
                <h1 class="text-2xl font-bold text-color"><?= sanitize(__('messages.error.title')) ?></h1>
                <p class="text-sm text-muted">
                    <?= sanitize((string)($error ?? ($expired ? __('members.token_expired') : __('members.invalid_token')))) ?>
                </p>
            </div>

            <div class="pt-2">
                <a href="<?= sanitize(route('user.settings.security')) ?>" class="btn btn--outline w-full">
                    <i class="fa-solid fa-arrow-left mr-2"></i><?= sanitize(__('theme.profile_nav.security')) ?>
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>
