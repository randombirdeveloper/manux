<?php

declare(strict_types=1);

?>
<div class="card extracted-style-a3f511e7cf26">
    <h2><?= htmlspecialchars(__('admin.login.title'), ENT_QUOTES, 'UTF-8') ?></h2>
    <form action="<?= function_exists('route') ? route('login') : site_url('/login') ?>" method="POST">
        <div class="extracted-style-726cf47beb6f">
            <label class="extracted-style-d7beffc9a323"><?= htmlspecialchars(__('admin.modules.members.email'), ENT_QUOTES, 'UTF-8') ?></label>
            <input type="email" name="email" required class="extracted-style-9a40adacf846">
        </div>
        <div class="extracted-style-726cf47beb6f">
            <label class="extracted-style-d7beffc9a323"><?= htmlspecialchars(__('admin.login.password'), ENT_QUOTES, 'UTF-8') ?></label>
            <input type="password" name="password" required class="extracted-style-9a40adacf846">
        </div>
        <button type="submit" class="btn extracted-style-37ab52c9d67a"><?= htmlspecialchars(__('admin.login.submit'), ENT_QUOTES, 'UTF-8') ?></button>
    </form>
</div>
