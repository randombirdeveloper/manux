<div class="card">
    <h2>Forum Discussions</h2>
    <?php if (empty($threads)): ?>
        <p>No threads found.</p>
    <?php else: ?>
        <?php foreach ($threads as $thread): ?>
            <div style="border-bottom: 1px solid #334155; padding: 1rem 0;">
                <h3 style="margin: 0 0 0.5rem 0;">
                    <a href="<?= htmlspecialchars(url('/thread/' . $thread->id)) ?>" style="color: #38bdf8; text-decoration: none;">
                        <?= htmlspecialchars($thread->title) ?>
                    </a>
                </h3>
                <span class="badge">Views: <?= $thread->views ?></span>
                <span class="badge"><?= htmlspecialchars($thread->created_at) ?></span>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
