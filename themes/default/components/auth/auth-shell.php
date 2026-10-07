<?php

declare(strict_types=1);

$auth = $auth ?? [];
$title = sanitize((string)($auth['title'] ?? __('auth.login_title')));
$subtitle = sanitize((string)($auth['subtitle'] ?? ''));
$action = sanitize((string)($auth['action'] ?? ''));
$csrfToken = sanitize((string)($auth['csrfToken'] ?? ''));
$fields = (array)($auth['fields'] ?? []);
$submitLabel = sanitize((string)($auth['submitLabel'] ?? __('auth.login_submit')));
$footerLinks = (array)($auth['footerLinks'] ?? []);
?>
<section class="auth-shell flex items-center justify-center min-h-[70vh] py-12 px-4" aria-labelledby="auth-title">
    <div class="auth-card max-w-md w-full p-8 rounded-3xl border border-border bg-surface shadow-xl flex flex-col">
        <header class="auth-header text-center mb-6">
            <h1 id="auth-title" class="auth-title text-2xl font-bold text-text mb-1"><?= $title ?></h1>
            <?php if ($subtitle !== ''): ?>
                <p class="auth-subtitle text-xs text-muted"><?= $subtitle ?></p>
            <?php endif; ?>
        </header>

        <form action="<?= $action ?>" method="POST" class="auth-form flex flex-col gap-4">
            <?php if ($csrfToken !== ''): ?>
                <input type="hidden" name="_csrf_token" value="<?= $csrfToken ?>">
            <?php endif; ?>

            <?php foreach ($fields as $field): ?>
                <?php \App\Core\FileLoader::include(dirname(__DIR__) . '/forms/field-group.php', ['field' => $field]); ?>
            <?php endforeach; ?>

            <button type="submit" class="btn btn-primary w-full py-2.5 text-sm font-semibold text-white bg-primary hover:bg-primary-hover rounded-xl shadow-md transition mt-2">
                <?= $submitLabel ?>
            </button>
        </form>

        <?php if (!empty($footerLinks)): ?>
            <footer class="auth-footer flex flex-col items-center gap-2 pt-6 mt-6 border-t border-border text-xs text-muted">
                <?php foreach ($footerLinks as $link): ?>
                    <a href="<?= sanitize((string)($link['url'] ?? '#')) ?>" class="hover:text-primary transition">
                        <?= sanitize((string)($link['label'] ?? '')) ?>
                    </a>
                <?php endforeach; ?>
            </footer>
        <?php endif; ?>
    </div>
</section>
