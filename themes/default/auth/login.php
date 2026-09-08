<?php

declare(strict_types=1);

?>
<div class="max-w-md mx-auto my-12">
    <div class="card p-8">
        <div class="text-center mb-6">
            <h1 class="text-2xl font-bold text-white mb-2"><?= htmlspecialchars(__('admin.login.title')) ?></h1>
            <p class="text-xs text-muted mb-0"><?= htmlspecialchars(__('components.navbar.brand')) ?></p>
        </div>

        <form action="<?= htmlspecialchars(route('login.post')) ?>" method="POST" class="flex flex-col gap-4">
            <?= csrf_field() ?>
            <div>
                <label class="block text-xs font-semibold text-muted mb-1"><?= htmlspecialchars(__('admin.modules.members.email')) ?></label>
                <input type="email" name="email" required autocomplete="email" class="form-input" />
            </div>

            <div>
                <label class="block text-xs font-semibold text-muted mb-1"><?= htmlspecialchars(__('admin.login.password')) ?></label>
                <input type="password" name="password" required autocomplete="current-password" class="form-input" />
            </div>

            <div class="flex items-center justify-between text-xs">
                <label class="flex items-center gap-2 cursor-pointer text-muted">
                    <input type="checkbox" name="remember" value="1" />
                    <span><?= htmlspecialchars(__('admin.login.remember')) ?></span>
                </label>
            </div>

            <button type="submit" class="btn btn--primary w-full mt-2">
                <i class="fa-solid fa-right-to-bracket mr-1"></i><?= htmlspecialchars(__('admin.login.submit')) ?>
            </button>
        </form>

        <div class="text-center mt-6 pt-6 border-t border-subtle text-xs text-muted">
            <a href="<?= htmlspecialchars(route('register')) ?>" class="text-primary font-semibold hover:underline">
                <?= htmlspecialchars(__('components.navbar.register')) ?>
            </a>
        </div>
    </div>
</div>
