<?php

declare(strict_types=1);

?>
<div class="max-w-md mx-auto my-12">
    <div class="card p-8">
        <div class="text-center mb-6">
            <h1 class="text-2xl font-bold text-white mb-2"><?= htmlspecialchars(__('messages.register')) ?></h1>
            <p class="text-xs text-muted mb-0"><?= htmlspecialchars(__('components.navbar.brand')) ?></p>
        </div>

        <form action="<?= htmlspecialchars(route('register.post')) ?>" method="POST" class="flex flex-col gap-4">
            <?= csrf_field() ?>
            <div>
                <label class="block text-xs font-semibold text-muted mb-1"><?= htmlspecialchars(__('admin.modules.members.username')) ?></label>
                <input type="text" name="username" required autocomplete="username" class="form-input" />
            </div>

            <div>
                <label class="block text-xs font-semibold text-muted mb-1"><?= htmlspecialchars(__('admin.modules.members.email')) ?></label>
                <input type="email" name="email" required autocomplete="email" class="form-input" />
            </div>

            <div>
                <label class="block text-xs font-semibold text-muted mb-1"><?= htmlspecialchars(__('admin.login.password')) ?></label>
                <input type="password" name="password" required autocomplete="new-password" class="form-input" />
            </div>

            <button type="submit" class="btn btn--primary w-full mt-2">
                <i class="fa-solid fa-user-plus mr-1"></i><?= htmlspecialchars(__('messages.submit')) ?>
            </button>
        </form>

        <div class="text-center mt-6 pt-6 border-t border-subtle text-xs text-muted">
            <a href="<?= htmlspecialchars(route('login')) ?>" class="text-primary font-semibold hover:underline">
                <?= htmlspecialchars(__('admin.login.title')) ?>
            </a>
        </div>
    </div>
</div>
