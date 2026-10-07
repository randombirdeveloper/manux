<?php

declare(strict_types=1);

$form = $form ?? [];
if (empty($form)) {
    return;
}

$title = sanitize((string)($form['title'] ?? ''));
$subtitle = sanitize((string)($form['subtitle'] ?? ''));
$action = sanitize((string)($form['action'] ?? ''));
$method = strtoupper((string)($form['method'] ?? 'POST'));
$csrfToken = sanitize((string)($form['csrfToken'] ?? ''));
$submitLabel = sanitize((string)($form['submitLabel'] ?? 'Submit'));
$cancelUrl = sanitize((string)($form['cancelUrl'] ?? ''));
$cancelLabel = sanitize((string)($form['cancelLabel'] ?? 'Cancel'));
$fields = (array)($form['fields'] ?? []);
?>
<section class="form-page-container max-w-3xl mx-auto py-6 px-4" aria-label="<?= $title ?>">
    <div class="panel form-panel bg-surface border border-border rounded-2xl shadow-sm p-6">
        <?php if ($title !== ''): ?>
            <header class="form-page-header border-b border-border pb-4 mb-6">
                <h1 class="text-xl font-bold text-text"><?= $title ?></h1>
                <?php if ($subtitle !== ''): ?>
                    <p class="text-sm text-muted mt-1"><?= $subtitle ?></p>
                <?php endif; ?>
            </header>
        <?php endif; ?>

        <form action="<?= $action ?>" method="<?= $method === 'GET' ? 'GET' : 'POST' ?>" class="form-page-form flex flex-col gap-4">
            <?php if ($csrfToken !== '' && $method !== 'GET'): ?>
                <input type="hidden" name="_csrf_token" value="<?= $csrfToken ?>">
            <?php endif; ?>

            <?php if ($method !== 'GET' && $method !== 'POST'): ?>
                <input type="hidden" name="_method" value="<?= $method ?>">
            <?php endif; ?>

            <?php foreach ($fields as $field): ?>
                <?php \App\Core\FileLoader::include(__DIR__ . '/field-group.php', ['field' => $field]); ?>
            <?php endforeach; ?>

            <footer class="form-page-footer flex items-center justify-end gap-3 pt-4 border-t border-border mt-2">
                <?php if ($cancelUrl !== ''): ?>
                    <a href="<?= $cancelUrl ?>" class="btn btn-secondary px-4 py-2 text-sm font-medium text-muted hover:text-text rounded-xl border border-border">
                        <?= $cancelLabel ?>
                    </a>
                <?php endif; ?>
                <button type="submit" class="btn btn-primary px-5 py-2 text-sm font-semibold text-white bg-primary hover:bg-primary-hover rounded-xl shadow-sm transition">
                    <?= $submitLabel ?>
                </button>
            </footer>
        </form>
    </div>
</section>
