<?php

declare(strict_types=1);

$pagination = $pagination ?? [];
$currentPage = (int)($pagination['currentPage'] ?? 1);
$totalPages = (int)($pagination['totalPages'] ?? 1);
$baseUrl = (string)($pagination['baseUrl'] ?? '?page=');
$ariaLabel = sanitize((string)($pagination['ariaLabel'] ?? ($pagination['aria_label'] ?? '')));
$prevLabel = sanitize((string)($pagination['prevLabel'] ?? ($pagination['prev_label'] ?? '')));
$nextLabel = sanitize((string)($pagination['nextLabel'] ?? ($pagination['next_label'] ?? '')));

if ($totalPages <= 1) {
    return;
}
?>
<nav class="pagination-nav flex items-center justify-center gap-1.5 py-4"<?= $ariaLabel !== '' ? ' aria-label="' . $ariaLabel . '"' : '' ?>>
    <?php if ($currentPage > 1): ?>
        <a href="<?= sanitize($baseUrl . ($currentPage - 1)) ?>" class="pagination-btn pagination-prev px-3 py-1.5 rounded-lg border border-border bg-surface text-xs font-medium text-text hover:border-primary transition"<?= $prevLabel !== '' ? ' aria-label="' . $prevLabel . '"' : '' ?>>
            <i class="fa-solid fa-chevron-left text-[10px]" aria-hidden="true"></i>
        </a>
    <?php endif; ?>

    <?php for ($p = max(1, $currentPage - 2); $p <= min($totalPages, $currentPage + 2); $p++): ?>
        <?php if ($p === $currentPage): ?>
            <span class="pagination-btn pagination-current px-3 py-1.5 rounded-lg bg-primary text-white text-xs font-semibold shadow-sm" aria-current="page"><?= $p ?></span>
        <?php else: ?>
            <a href="<?= sanitize($baseUrl . $p) ?>" class="pagination-btn px-3 py-1.5 rounded-lg border border-border bg-surface text-xs font-medium text-text hover:border-primary transition"><?= $p ?></a>
        <?php endif; ?>
    <?php endfor; ?>

    <?php if ($currentPage < $totalPages): ?>
        <a href="<?= sanitize($baseUrl . ($currentPage + 1)) ?>" class="pagination-btn pagination-next px-3 py-1.5 rounded-lg border border-border bg-surface text-xs font-medium text-text hover:border-primary transition"<?= $nextLabel !== '' ? ' aria-label="' . $nextLabel . '"' : '' ?>>
            <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
        </a>
    <?php endif; ?>
</nav>
