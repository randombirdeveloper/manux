<?php

declare(strict_types=1);

$error = $error ?? [];
$code = (int)($error['code'] ?? 500);
$title = sanitize((string)($error['title'] ?? ''));
$message = sanitize((string)($error['message'] ?? ''));
$actions = (array)($error['actions'] ?? []);
$correlationId = sanitize((string)($error['correlationId'] ?? ''));
$correlationLabel = sanitize((string)($error['correlationLabel'] ?? ''));
$homeLabel = sanitize((string)($error['homeLabel'] ?? ''));
?>
<section class="error-shell flex items-center justify-center min-h-[60vh] py-12 px-4" aria-labelledby="error-title">
    <div class="error-card glow-card max-w-lg w-full p-8 rounded-3xl border border-border bg-surface shadow-xl text-center flex flex-col items-center">
        <div class="error-code text-5xl font-black text-primary mb-2 font-mono"><?= $code ?></div>
        <?php if ($title !== ''): ?>
            <h1 id="error-title" class="error-title text-xl font-bold text-text mb-2"><?= $title ?></h1>
        <?php endif; ?>
        <?php if ($message !== ''): ?>
            <p class="error-message text-sm text-muted mb-6"><?= $message ?></p>
        <?php endif; ?>

        <?php if ($correlationId !== ''): ?>
            <div class="error-correlation text-xs text-dim font-mono mb-6 bg-surface-variant px-3 py-1.5 rounded-lg">
                <?php if ($correlationLabel !== ''): ?>
                    <span><?= $correlationLabel ?>:</span>
                <?php endif; ?>
                <code><?= $correlationId ?></code>
            </div>
        <?php endif; ?>

        <div class="error-actions flex items-center justify-center gap-3 flex-wrap">
            <?php if (!empty($actions)): ?>
                <?php foreach ($actions as $act): ?>
                    <?php
                    $actUrl = sanitize((string)($act['url'] ?? '/'));
                    $actLabel = sanitize((string)($act['label'] ?? ''));
                    $actPrimary = !empty($act['primary']);
                    ?>
                    <a href="<?= $actUrl ?>" class="btn <?= $actPrimary ? 'btn-primary px-5 py-2 text-white bg-primary hover:bg-primary-hover shadow-sm' : 'btn-secondary px-4 py-2 border border-border text-muted hover:text-text' ?> text-xs font-semibold rounded-xl transition">
                        <?= $actLabel ?>
                    </a>
                <?php endforeach; ?>
            <?php elseif ($homeLabel !== ''): ?>
                <a href="/" class="btn btn-primary px-5 py-2 text-xs font-semibold text-white bg-primary hover:bg-primary-hover rounded-xl shadow-sm transition">
                    <?= $homeLabel ?>
                </a>
            <?php endif; ?>
        </div>
    </div>
</section>
