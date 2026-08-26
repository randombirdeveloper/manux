<div class="card">
    <h1><?= htmlspecialchars($thread->title) ?></h1>
    <p><?= htmlspecialchars($thread->content) ?></p>
    <div style="margin-top: 1rem;">
        <span class="badge"><?= __('messages.created') ?>: <?= htmlspecialchars($thread->created_at) ?></span>
    </div>
</div>

<div class="card">
    <h3><?= __('messages.replies') ?> (<?= count($posts) ?>)</h3>
    <?php foreach ($posts as $post): ?>
        <div style="border-bottom: 1px solid #334155; padding: 1rem 0;">
            <p style="margin: 0;"><?= htmlspecialchars($post->content) ?></p>
            <small style="color: #94a3b8;"><?= htmlspecialchars($post->created_at) ?></small>
        </div>
    <?php endforeach; ?>
</div>
