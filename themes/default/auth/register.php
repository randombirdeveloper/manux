<?php

declare(strict_types=1);
?>
<div class="site-container py-8">
    <div class="auth-card">
        <div class="auth-header">
            <h1 class="auth-title"><?= htmlspecialchars(__('theme.auth.register_title')) ?></h1>
            <p class="auth-subtitle"><?= htmlspecialchars(__('components.navbar.brand')) ?></p>
        </div>

        <form action="<?= htmlspecialchars(route('register.post')) ?>" method="POST" class="auth-form">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="register-username" class="form-label"><?= htmlspecialchars(__('theme.auth.username')) ?></label>
                <input type="text" id="register-username" name="username" required autocomplete="username" class="form-input" />
            </div>

            <div class="form-group">
                <label for="register-email" class="form-label"><?= htmlspecialchars(__('theme.auth.email')) ?></label>
                <input type="email" id="register-email" name="email" required autocomplete="email" class="form-input" />
            </div>

            <div class="form-group">
                <label for="register-password" class="form-label"><?= htmlspecialchars(__('theme.auth.password')) ?></label>
                <input type="password" id="register-password" name="password" required autocomplete="new-password" class="form-input" />
            </div>

            <div class="form-group">
                <label for="register-password-confirm" class="form-label"><?= htmlspecialchars(__('theme.auth.password_confirmation')) ?></label>
                <input type="password" id="register-password-confirm" name="password_confirmation" required autocomplete="new-password" class="form-input" />
            </div>

            <button type="submit" class="btn btn--primary btn--block">
                <i class="fa-solid fa-user-plus mr-1.5"></i><?= htmlspecialchars(__('theme.auth.register_title')) ?>
            </button>
        </form>

        <?php if (function_exists('render_plugin_hook')): ?>
            <?php $socialButtons = render_plugin_hook('auth_social_buttons'); ?>
            <?php if (!empty($socialButtons)): ?>
                <div class="auth-divider">
                    <span><?= htmlspecialchars(__('components.navbar.brand')) ?></span>
                </div>
                <div class="social-auth-buttons">
                    <?= $socialButtons ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <div class="auth-card__footer">
            <span><?= htmlspecialchars(__('theme.auth.already_account')) ?></span>
            <a href="<?= htmlspecialchars(route('login')) ?>" class="auth-link font-semibold">
                <?= htmlspecialchars(__('theme.auth.login_title')) ?>
            </a>
        </div>
    </div>
</div>
