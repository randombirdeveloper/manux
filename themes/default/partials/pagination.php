<?php

declare(strict_types=1);

$curPage = (int)($curPage ?? ($pagination['page'] ?? 1));
$totalPages = (int)($totalPages ?? ($pagination['totalPages'] ?? 1));
$baseUrl = (string)($baseUrl ?? '');
$queryArgs = (array)($queryArgs ?? []);
$navLabel = (string)($navLabel ?? __('theme.pagination.page'));

if ($totalPages <= 1) {
    return;
}

$buildPageUrl = static function (int $pageNumber) use ($baseUrl, $queryArgs): string {
    $args = array_merge($queryArgs, ['page' => $pageNumber]);
    $query = http_build_query($args);
    if ($baseUrl === '') {
        return '?' . $query;
    }
    $separator = str_contains($baseUrl, '?') ? '&' : '?';
    return $baseUrl . $separator . $query;
};
?>
<nav class="pagination-nav" aria-label="<?= htmlspecialchars($navLabel) ?>">
    <ul class="pagination">
        <?php if ($curPage > 1): ?>
            <li class="page-item">
                <a href="<?= htmlspecialchars($buildPageUrl($curPage - 1)) ?>" class="page-link" rel="prev" aria-label="<?= htmlspecialchars((string)__('theme.pagination.previous')) ?>">
                    <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                </a>
            </li>
        <?php else: ?>
            <li class="page-item page-item--disabled" aria-disabled="true">
                <span class="page-link">
                    <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                </span>
            </li>
        <?php endif; ?>

        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
            <?php if ($p === 1 || $p === $totalPages || abs($p - $curPage) <= 2): ?>
                <li class="page-item <?= $p === $curPage ? 'page-item--active' : '' ?>"<?= $p === $curPage ? ' aria-current="page"' : '' ?>>
                    <a href="<?= htmlspecialchars($buildPageUrl($p)) ?>" class="page-link">
                        <?= $p ?>
                    </a>
                </li>
            <?php elseif (abs($p - $curPage) === 3): ?>
                <li class="page-item page-item--disabled" aria-disabled="true">
                    <span class="page-link">&hellip;</span>
                </li>
            <?php endif; ?>
        <?php endfor; ?>

        <?php if ($curPage < $totalPages): ?>
            <li class="page-item">
                <a href="<?= htmlspecialchars($buildPageUrl($curPage + 1)) ?>" class="page-link" rel="next" aria-label="<?= htmlspecialchars((string)__('theme.pagination.next')) ?>">
                    <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                </a>
            </li>
        <?php else: ?>
            <li class="page-item page-item--disabled" aria-disabled="true">
                <span class="page-link">
                    <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                </span>
            </li>
        <?php endif; ?>
    </ul>
</nav>
