<?php

declare(strict_types=1);

?>
<div class="flex flex-col gap-4">
    <div class="flex justify-between items-center">
        <h3 class="text-xl font-bold m-0"><?= sanitize(__('admin.modules.private_messages.title')) ?></h3>
    </div>
    <?= $tableHtml ?>
</div>
