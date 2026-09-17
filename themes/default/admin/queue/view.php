<?php

declare(strict_types=1);

?>
<div class="space-y-6">
    <div class="flex items-center justify-between gap-4">
        <div><h1 class="text-2xl font-bold text-white m-0"><?= sanitize(__('admin.modules.queue.details')) ?></h1><p class="text-sm text-dark-muted mt-1">#<?= (int)$job->id ?> · <?= sanitize($job->queue) ?></p></div>
        <a href="<?= sanitize(route('admin.queue')) ?>" class="btn btn--ghost"><?= sanitize(__('admin.common.back')) ?></a>
    </div>
    <section class="card p-6 space-y-3"><h2 class="text-lg font-bold text-white"><?= sanitize(__('admin.modules.queue.payload')) ?></h2><pre class="overflow-auto rounded-xl bg-dark-bg p-4 text-xs text-dark-muted"><code><?= sanitize((string)$formattedPayload) ?></code></pre></section>
    <section class="card p-6 space-y-3"><h2 class="text-lg font-bold text-white"><?= sanitize(__('admin.modules.queue.exception')) ?></h2><pre class="overflow-auto rounded-xl bg-dark-bg p-4 text-xs text-rose-300"><code><?= sanitize($job->exception) ?></code></pre></section>
</div>
