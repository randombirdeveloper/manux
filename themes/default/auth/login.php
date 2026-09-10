<?php

declare(strict_types=1);
?>
<div class="site-container py-8">
    <div class="auth-card">
        <div class="auth-header">
            <h1 class="auth-title"><?= htmlspecialchars(__('theme.auth.login_title')) ?></h1>
            <p class="auth-subtitle"><?= htmlspecialchars(__('components.navbar.brand')) ?></p>
        </div>

        <form action="<?= htmlspecialchars(route('login.post')) ?>" method="POST" class="auth-form">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="login-email" class="form-label"><?= htmlspecialchars(__('theme.auth.email')) ?></label>
                <input type="email" id="login-email" name="email" required autocomplete="email" class="form-input" />
            </div>

            <div class="form-group">
                <div class="auth-form__row-header">
                    <label for="login-password" class="form-label"><?= htmlspecialchars(__('theme.auth.password')) ?></label>
                    <a href="<?= htmlspecialchars(url('/forgot-password')) ?>" class="auth-link">
                        <?= htmlspecialchars(__('theme.auth.forgot_password')) ?>
                    </a>
                </div>
                <input type="password" id="login-password" name="password" required autocomplete="current-password" class="form-input" />
            </div>

            <div class="form-checkbox-row">
                <label for="login-remember" class="form-checkbox-label">
                    <input type="checkbox" id="login-remember" name="remember" value="1" />
                    <span><?= htmlspecialchars(__('theme.auth.remember_me')) ?></span>
                </label>
            </div>

            <button type="submit" class="btn btn--primary btn--block">
                <i class="fa-solid fa-right-to-bracket mr-1.5"></i><?= htmlspecialchars(__('theme.auth.login_title')) ?>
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
            <span><?= htmlspecialchars(__('theme.auth.no_account')) ?></span>
            <a href="<?= htmlspecialchars(route('register')) ?>" class="auth-link font-semibold">
                <?= htmlspecialchars(__('theme.auth.register_title')) ?>
            </a>
        </div>
    </div>
</div>
