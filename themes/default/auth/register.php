<?php

declare(strict_types=1);

?>
<div class="card extracted-style-d0666d703fcc">
    <h2><?= htmlspecialchars(__('messages.register'), ENT_QUOTES, 'UTF-8') ?></h2>
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger extracted-style-a75c96facf57">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>
    <form action="<?= function_exists('route') ? route('register') : '/register' ?>" method="POST">
        <div class="extracted-style-726cf47beb6f">
            <label class="extracted-style-d7beffc9a323"><?= htmlspecialchars(__('admin.modules.members.username'), ENT_QUOTES, 'UTF-8') ?></label>
            <input type="text" name="username" required class="extracted-style-9a40adacf846">
        </div>
        <div class="extracted-style-726cf47beb6f">
            <label class="extracted-style-d7beffc9a323"><?= htmlspecialchars(__('admin.modules.members.email'), ENT_QUOTES, 'UTF-8') ?></label>
            <input type="email" name="email" required class="extracted-style-9a40adacf846">
        </div>
        <div class="extracted-style-726cf47beb6f">
            <label class="extracted-style-d7beffc9a323"><?= htmlspecialchars(__('admin.login.password'), ENT_QUOTES, 'UTF-8') ?></label>
            <input type="password" name="password" required class="extracted-style-9a40adacf846">
        </div>
        <button type="submit" class="btn extracted-style-c827d7e9f26c"><?= htmlspecialchars(__('messages.submit'), ENT_QUOTES, 'UTF-8') ?></button>
    </form>
</div>
