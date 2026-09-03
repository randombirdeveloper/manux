<?php

declare(strict_types=1);

?>
<div class="space-y-6">
    <div class="flex items-center justify-between gap-4">
        <div><h1 class="text-2xl font-bold text-white m-0"><?= htmlspecialchars(__('admin.modules.queue.details'), ENT_QUOTES, 'UTF-8') ?></h1><p class="text-sm text-dark-muted mt-1">#<?= (int)$job->id ?> · <?= htmlspecialchars($job->queue, ENT_QUOTES, 'UTF-8') ?></p></div>
        <a href="<?= htmlspecialchars(route('admin.queue'), ENT_QUOTES, 'UTF-8') ?>" class="btn btn--ghost"><?= htmlspecialchars(__('admin.common.back'), ENT_QUOTES, 'UTF-8') ?></a>
    </div>
    <section class="card p-6 space-y-3"><h2 class="text-lg font-bold text-white"><?= htmlspecialchars(__('admin.modules.queue.payload'), ENT_QUOTES, 'UTF-8') ?></h2><pre class="overflow-auto rounded-xl bg-dark-bg p-4 text-xs text-dark-muted"><code><?= htmlspecialchars((string)$formattedPayload, ENT_QUOTES, 'UTF-8') ?></code></pre></section>
    <section class="card p-6 space-y-3"><h2 class="text-lg font-bold text-white"><?= htmlspecialchars(__('admin.modules.queue.exception'), ENT_QUOTES, 'UTF-8') ?></h2><pre class="overflow-auto rounded-xl bg-dark-bg p-4 text-xs text-rose-300"><code><?= htmlspecialchars($job->exception, ENT_QUOTES, 'UTF-8') ?></code></pre></section>
</div>
