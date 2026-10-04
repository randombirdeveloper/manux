<?php

declare(strict_types=1);

$totalPages = (int)($totalPages ?? ($total_pages ?? 0));
$page = (int)($page ?? 1);
$buildSearchUrl = isset($buildSearchUrl) && is_callable($buildSearchUrl) ? $buildSearchUrl : static fn (array $overrides = []): string => '';
?>
<?php if ($totalPages > 1): ?>
    <nav class="search-pagination" aria-label="<?= sanitize((string)__('admin.nav.topics')) ?>">
        <?php if ($page > 1): ?>
            <a href="<?= sanitize($buildSearchUrl(['page' => $page - 1])) ?>" class="btn btn--sm btn--outline">
                <i class="fa-solid fa-chevron-left mr-1" aria-hidden="true"></i>
                <span><?= sanitize((string)__('messages.previous')) ?></span>
            </a>
        <?php endif; ?>

        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
            <?php if ($p === 1 || $p === $totalPages || abs($p - $page) <= 2): ?>
                <a href="<?= sanitize($buildSearchUrl(['page' => $p])) ?>"
                   class="btn btn--sm <?= $p === $page ? 'btn--primary' : 'btn--outline' ?>"
                   <?= $p === $page ? 'aria-current="page"' : '' ?>>
                    <?= $p ?>
                </a>
            <?php elseif (abs($p - $page) === 3): ?>
                <span class="text-xs text-dark-muted px-1">&hellip;</span>
            <?php endif; ?>
        <?php endfor; ?>

        <?php if ($page < $totalPages): ?>
            <a href="<?= sanitize($buildSearchUrl(['page' => $page + 1])) ?>" class="btn btn--sm btn--outline">
                <span><?= sanitize((string)__('messages.next')) ?></span>
                <i class="fa-solid fa-chevron-right ml-1" aria-hidden="true"></i>
            </a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
