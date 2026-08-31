<?php

declare(strict_types=1);

?>
<div class="flex flex-col gap-4">
    <div class="flex justify-between items-center">
        <h3 class="text-xl font-bold m-0"><?= htmlspecialchars(__('admin.modules.private_messages.title'), ENT_QUOTES, 'UTF-8') ?></h3>
    </div>
    <?= $tableHtml ?>
</div>
