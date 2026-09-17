<?php

declare(strict_types=1);
?>
<div class="zenith-threads-container">
    <h1 class="text-2xl font-semibold mb-4"><?= e(__('components.forum.thread_list')) ?></h1>
    <div class="zenith-thread-list">
        <?= \App\View\Components\ComponentRegistry::getInstance()->get('thread-list')?->render() ?? '' ?>
    </div>
</div>
