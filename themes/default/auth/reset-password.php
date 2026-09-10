<?php

declare(strict_types=1);
?>
<div class="site-container py-8">
    <div class="auth-card">
        <div class="auth-header">
            <h1 class="auth-title"><?= htmlspecialchars(__('auth.password_reset_title')) ?></h1>
            <p class="auth-subtitle"><?= htmlspecialchars(__('auth.password_reset_subtitle')) ?></p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger" role="alert" data-swal-type="error" data-swal-text="<?= htmlspecialchars($error) ?>">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success" role="status" data-swal-type="success" data-swal-text="<?= htmlspecialchars($success) ?>">
                <i class="fa-solid fa-circle-check"></i>
                <span><?= htmlspecialchars($success) ?></span>
            </div>
        <?php endif; ?>

        <form action="<?= htmlspecialchars(url('/reset-password')) ?>" method="POST" class="auth-form">
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= htmlspecialchars($token ?? '') ?>" />

            <div class="form-group">
                <label for="reset-password" class="form-label"><?= htmlspecialchars(__('theme.auth.password')) ?></label>
                <input type="password" id="reset-password" name="password" required autocomplete="new-password" class="form-input" />
            </div>

            <div class="form-group">
                <label for="reset-password-confirm" class="form-label"><?= htmlspecialchars(__('theme.auth.password_confirmation')) ?></label>
                <input type="password" id="reset-password-confirm" name="password_confirmation" required autocomplete="new-password" class="form-input" />
            </div>

            <button type="submit" class="btn btn--primary btn--block">
                <i class="fa-solid fa-key mr-1.5"></i><?= htmlspecialchars(__('auth.password_reset_title')) ?>
            </button>
        </form>

        <div class="auth-card__footer">
            <a href="<?= htmlspecialchars(route('login')) ?>" class="auth-link font-semibold">
                <i class="fa-solid fa-arrow-left mr-1"></i><?= htmlspecialchars(__('theme.auth.login_title')) ?>
            </a>
        </div>
    </div>
</div>
