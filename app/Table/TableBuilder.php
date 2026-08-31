<?php

declare(strict_types=1);

namespace App\Table;

use App\Form\FormBuilder;

class TableBuilder
{
    private array $columns = [];
    private array $rows = [];
    private string $emptyMessage = '';
    private bool $showWidgets = true;
    private bool $enableSearchWidget = true;
    private bool $enableSortWidget = true;
    private bool $enableViewToggle = true;

    private bool $enableBulk = false;
    private string $bulkUrl = '#';
    private array $bulkActions = [];
    private string $bulkIdKey = 'id';

    private bool $enablePagination = false;
    private int $perPage = 10;
    private int $currentPage = 1;
    private ?int $totalItems = null;
    private array $allowedPerPage = [5, 10, 20, 30, 40, 50];
    private array $perPageOptions = [5, 10, 20, 30, 40, 50];

    private array $statCards = [];
    private bool $enableStats = true;
    private bool $enableExport = true;

    public static function create(): self
    {
        return new self();
    }

    public function addStatCard(string $title, string|int $value, string $icon = 'fa-chart-simple', string $color = 'brand', ?string $subtitle = null): self
    {
        $this->statCards[] = [
            'title' => $title,
            'value' => $value,
            'icon' => $icon,
            'color' => $color,
            'subtitle' => $subtitle,
        ];
        return $this;
    }

    public function setEnableStats(bool $enable = true): self
    {
        $this->enableStats = $enable;
        return $this;
    }

    public function setEnableExport(bool $enable = true): self
    {
        $this->enableExport = $enable;
        return $this;
    }

    public function addColumn(string $key, string $label, ?callable $formatter = null, string $align = 'left', bool $sortable = true): self
    {
        $this->columns[$key] = [
            'key' => $key,
            'label' => $label,
            'formatter' => $formatter,
            'align' => $align,
            'sortable' => $sortable,
        ];
        return $this;
    }

    public function setRows(array $rows): self
    {
        $this->rows = $rows;
        return $this;
    }

    public function addRow(array $row): self
    {
        $this->rows[] = $row;
        return $this;
    }

    public function setEmptyMessage(string $msg): self
    {
        $this->emptyMessage = $msg;
        return $this;
    }

    public function setWidgets(bool $search = true, bool $sort = true, bool $viewToggle = true): self
    {
        $this->enableSearchWidget = $search;
        $this->enableSortWidget = $sort;
        $this->enableViewToggle = $viewToggle;
        $this->showWidgets = $search || $sort || $viewToggle;
        return $this;
    }

    public function enableBulkActions(string $bulkUrl, array $actions = [], string $idKey = 'id'): self
    {
        $this->enableBulk = true;
        $this->bulkUrl = $bulkUrl;
        $this->bulkIdKey = $idKey;

        if (empty($actions)) {
            $this->bulkActions = [
                'activate' => ['label' => __('admin.common.activate'), 'icon' => 'fa-circle-check', 'color' => 'emerald', 'confirm' => false],
                'deactivate' => ['label' => __('admin.common.deactivate'), 'icon' => 'fa-ban', 'color' => 'amber', 'confirm' => false],
                'trash' => ['label' => __('admin.common.trash'), 'icon' => 'fa-box-archive', 'color' => 'purple', 'confirm' => false],
                'delete' => ['label' => __('admin.common.delete'), 'icon' => 'fa-trash', 'color' => 'rose', 'confirm' => true],
                'ban' => ['label' => __('admin.common.ban'), 'icon' => 'fa-user-slash', 'color' => 'red', 'confirm' => true],
                'unban' => ['label' => __('admin.common.unban'), 'icon' => 'fa-user-check', 'color' => 'blue', 'confirm' => false],
            ];
        } else {
            $this->bulkActions = $actions;
        }

        return $this;
    }

    public function enablePagination(int $perPage = 10, int $currentPage = 1, ?int $totalItems = null): self
    {
        $this->enablePagination = true;

        if (!in_array($perPage, $this->allowedPerPage, true)) {
            $perPage = 10;
        }

        $this->perPage = $perPage;
        $this->currentPage = max(1, $currentPage);
        $this->totalItems = $totalItems;
        return $this;
    }

    public function setPerPageOptions(array $options): self
    {
        $validOptions = array_values(array_intersect($options, $this->allowedPerPage));
        if (!empty($validOptions)) {
            $this->perPageOptions = $validOptions;
        }
        return $this;
    }

    public function renderStatCards(): string
    {
        if (!$this->enableStats) {
            return '';
        }

        $cards = $this->statCards;
        if (empty($cards)) {
            $totalCount = $this->totalItems ?? count($this->rows);
            $activeCount = 0;
            foreach ($this->rows as $r) {
                if (!empty($r['is_active']) || !empty($r['status']) || !empty($r['active']) || !empty($r['is_default'])) {
                    $activeCount++;
                }
            }
            if ($activeCount === 0 && $totalCount > 0) {
                $activeCount = $totalCount;
            }

            $cards = [
                [
                    'title' => 'Toplam Kayıt',
                    'value' => $totalCount,
                    'icon' => 'fa-database',
                    'color' => 'brand',
                    'subtitle' => 'Sistem Veritabanı',
                ],
                [
                    'title' => 'Aktif Veriler',
                    'value' => $activeCount,
                    'icon' => 'fa-circle-check',
                    'color' => 'emerald',
                    'subtitle' => 'İşlenebilir Durumda',
                ],
                [
                    'title' => 'Gösterilen Liste',
                    'value' => count($this->rows),
                    'icon' => 'fa-list-check',
                    'color' => 'amber',
                    'subtitle' => 'Aktif Sayfa',
                ],
                [
                    'title' => 'Dışa Aktarma',
                    'value' => '4 Format',
                    'icon' => 'fa-file-export',
                    'color' => 'purple',
                    'subtitle' => 'Excel, Word, PDF, TXT',
                ],
            ];
        }

        $html = "<div class='grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6 select-none' data-table-stats-container>";
        foreach ($cards as $c) {
            $title = htmlspecialchars((string)$c['title'], ENT_QUOTES, 'UTF-8');
            $val = htmlspecialchars((string)$c['value'], ENT_QUOTES, 'UTF-8');
            $icon = htmlspecialchars((string)($c['icon'] ?? 'fa-chart-simple'), ENT_QUOTES, 'UTF-8');
            $subtitle = !empty($c['subtitle']) ? htmlspecialchars((string)$c['subtitle'], ENT_QUOTES, 'UTF-8') : null;

            $colorClasses = match($c['color'] ?? 'brand') {
                'emerald' => 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30',
                'amber' => 'bg-amber-500/15 text-amber-400 border-amber-500/30',
                'rose', 'red' => 'bg-rose-500/15 text-rose-400 border-rose-500/30',
                'purple' => 'bg-purple-500/15 text-purple-400 border-purple-500/30',
                'blue' => 'bg-blue-500/15 text-blue-400 border-blue-500/30',
                default => 'bg-brand-600/15 text-brand-400 border-brand-600/30',
            };

            $html .= "<div class='bg-dark-surface border border-dark-border rounded-2xl p-4 shadow-sm flex items-center justify-between hover:border-brand-600/40 transition-all group'>";
            $html .= "<div>";
            $html .= "<span class='text-[11px] font-bold text-dark-muted block uppercase tracking-wider'>{$title}</span>";
            $html .= "<div class='text-2xl font-extrabold text-white mt-1 group-hover:text-brand-400 transition-colors'>{$val}</div>";
            if ($subtitle !== null) {
                $html .= "<span class='text-[11px] text-emerald-400 font-semibold mt-1 flex items-center gap-1'>";
                $html .= "<i class='fa-solid fa-arrow-trend-up text-[10px]'></i><span>{$subtitle}</span>";
                $html .= "</span>";
            }
            $html .= "</div>";
            $html .= "<div class='w-11 h-11 rounded-2xl border flex items-center justify-center text-lg flex-shrink-0 transition-transform group-hover:scale-110 {$colorClasses}'>";
            $html .= "<i class='fa-solid {$icon}'></i>";
            $html .= "</div>";
            $html .= "</div>";
        }
        $html .= "</div>";

        return $html;
    }

    public function renderToolbarWidgets(): string
    {
        if (!$this->showWidgets) {
            return '';
        }

        $html = "<div class='p-4 bg-dark-bg/40 border-b border-dark-border flex flex-col md:flex-row md:items-center justify-between gap-3 select-none'>";

        $html .= "<div class='flex-1 max-w-md'>";
        if ($this->enableSearchWidget) {
            $html .= FormBuilder::create('#', 'GET')
                ->setWrapForm(false)
                ->text('table_search', [
                    'label' => '',
                    'placeholder' => __('admin.common.search'),
                    'icon' => 'fa-magnifying-glass',
                    'class' => 'py-2 rounded-xl text-sm data-table-search',
                ])
                ->renderFieldsOnly();
        }
        $html .= "</div>";

        $html .= "<div class='flex items-center gap-3 flex-wrap md:flex-nowrap justify-end'>";

        if ($this->enableSortWidget) {
            $sortOptions = ['' => __('admin.common.sort_by')];
            foreach ($this->columns as $col) {
                if ($col['sortable']) {
                    $sortOptions[$col['key'] . '_asc'] = $col['label'] . ' ' . __('admin.common.asc');
                    $sortOptions[$col['key'] . '_desc'] = $col['label'] . ' ' . __('admin.common.desc');
                }
            }

            $html .= "<div class='w-52'>";
            $html .= FormBuilder::create('#', 'GET')
                ->setWrapForm(false)
                ->select('table_sort', $sortOptions, [
                    'label' => '',
                    'icon' => 'fa-arrow-down-short-wide',
                    'class' => 'py-2 rounded-xl text-sm data-table-sort-select',
                ])
                ->renderFieldsOnly();
            $html .= "</div>";
        }

        if ($this->enableViewToggle) {
            $tableViewTitle = htmlspecialchars(__('admin.common.table_view'), ENT_QUOTES, 'UTF-8');
            $cardViewTitle = htmlspecialchars(__('admin.common.card_view'), ENT_QUOTES, 'UTF-8');
            $tableLabel = htmlspecialchars(__('admin.common.table'), ENT_QUOTES, 'UTF-8');
            $cardsLabel = htmlspecialchars(__('admin.common.cards'), ENT_QUOTES, 'UTF-8');

            $html .= "<div class='flex items-center bg-dark-bg border border-dark-border rounded-xl p-1 gap-1'>";
            $html .= "<button type='button' data-table-view-toggle='table' title='{$tableViewTitle}' class='px-3.5 py-2 rounded-lg text-xs font-semibold transition-all bg-brand-600 text-white shadow-sm flex items-center gap-1.5 cursor-pointer border-0'>";
            $html .= "<i class='fa-solid fa-table-cells-large text-xs'></i><span class='hidden sm:inline'>{$tableLabel}</span>";
            $html .= "</button>";
            $html .= "<button type='button' data-table-view-toggle='cards' title='{$cardViewTitle}' class='px-3.5 py-2 rounded-lg text-xs font-semibold transition-all text-dark-muted hover:text-white hover:bg-dark-hover flex items-center gap-1.5 cursor-pointer border-0'>";
            $html .= "<i class='fa-solid fa-border-all text-xs'></i><span class='hidden sm:inline'>{$cardsLabel}</span>";
            $html .= "</button>";
            $html .= "</div>";
        }

        if ($this->enableExport) {
            $exportLabel = __('admin.common.export') !== 'admin.common.export' ? __('admin.common.export') : 'Dışa Aktar';
            $exportCustomSelectHtml = FormBuilder::create('#', 'GET')
                ->setWrapForm(false)
                ->select('table_export', [
                    '' => $exportLabel,
                    'excel' => 'Excel / CSV (.csv)',
                    'docx' => 'Word Belgesi (.docx)',
                    'pdf' => 'PDF Raporu (.pdf)',
                    'txt' => 'Metin Belgesi (.txt)',
                ], [
                    'custom' => true,
                    'label' => '',
                    'icon' => 'fa-file-export',
                    'placeholder' => $exportLabel,
                    'class' => 'w-48 data-table-export-select-field',
                ])
                ->renderFieldsOnly();

            $html .= "<div class='w-48 data-table-export-container'>{$exportCustomSelectHtml}</div>";
        }

        $html .= "</div>";
        $html .= "</div>";

        return $html;
    }

    public function renderBulkBar(): string
    {
        if (!$this->enableBulk || empty($this->bulkActions)) {
            return '';
        }

        $bulkTitle = htmlspecialchars(__('admin.common.bulk_actions'));
        $applyLabel = htmlspecialchars(__('admin.common.apply_bulk'));

        $confirmActions = [];
        $bulkOptions = ['' => __('admin.common.select')];
        $bulkOptionAttributes = ['' => ['data-confirm' => 'false']];
        foreach ($this->bulkActions as $actKey => $act) {
            $label = is_array($act) ? ($act['label'] ?? $actKey) : (string)$act;
            $bulkOptions[$actKey] = $label;
            $requiresActionConfirmation = is_array($act) && !empty($act['confirm']);
            $bulkOptionAttributes[$actKey] = ['data-confirm' => $requiresActionConfirmation ? 'true' : 'false'];
            if ($requiresActionConfirmation) {
                $confirmActions[] = (string)$actKey;
            }
        }

        $encodedConfirms = json_encode($confirmActions);
        $confirmJson = htmlspecialchars(is_string($encodedConfirms) ? $encodedConfirms : '[]', ENT_QUOTES, 'UTF-8');

        $customSelectHtml = FormBuilder::create('#', 'GET')
            ->setWrapForm(false)
            ->select('bulk_action', $bulkOptions, [
                'custom' => true,
                'label' => '',
                'placeholder' => __('admin.common.select'),
                'class' => 'w-52 data-bulk-select-field',
                'option_attributes' => $bulkOptionAttributes,
            ])
            ->renderFieldsOnly();

        $requiresConfirmation = $confirmActions !== [] ? 'true' : 'false';
        $html = "<div class='table-bulk-bar p-4 border-b border-dark-border hidden flex-col sm:flex-row items-center justify-between gap-3' data-bulk-bar data-confirm='{$requiresConfirmation}' data-confirm-actions='{$confirmJson}'>";
        $html .= "<div class='flex items-center gap-3 text-xs font-bold text-white'>";
        $html .= "<i class='fa-solid fa-layer-group text-brand-500 text-sm'></i>";
        $html .= "<span>{$bulkTitle} (<span data-bulk-counter class='text-brand-400 font-extrabold'>0</span>)</span>";
        $html .= "</div>";

        $html .= "<div class='flex items-center gap-2 w-full sm:w-auto'>";
        $html .= "<div class='w-52'>{$customSelectHtml}</div>";

        $html .= "<button type='button' data-bulk-apply class='bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl transition-all shadow-md shadow-brand-600/30 cursor-pointer border-0 flex items-center gap-1.5 flex-shrink-0'>";
        $html .= "<i class='fa-solid fa-play text-[10px]'></i><span>{$applyLabel}</span>";
        $html .= "</button>";
        $html .= "</div>";
        $html .= "</div>";

        return $html;
    }

    public function renderPaginationFooter(int $totalItems, int $page, int $perPage): string
    {
        if (!$this->enablePagination) {
            return '';
        }

        $totalPages = (int)ceil($totalItems / $perPage);
        if ($totalPages <= 0) {
            $totalPages = 1;
        }

        $startIndex = ($page - 1) * $perPage + 1;
        $endIndex = min($page * $perPage, $totalItems);
        if ($totalItems === 0) {
            $startIndex = 0;
            $endIndex = 0;
        }

        $showingText = __('admin.common.showing_entries', [
            'from' => "<span data-pagination-from>{$startIndex}</span>",
            'to' => "<span data-pagination-to>{$endIndex}</span>",
            'total' => "<span data-pagination-total>{$totalItems}</span>",
        ]);

        $html = "<div class='px-6 py-4 bg-dark-bg/40 border-t border-dark-border flex flex-col md:flex-row md:items-center justify-between gap-4 select-none' data-pagination-container>";

        $html .= "<div class='flex items-center gap-4 text-xs text-dark-muted font-medium'>";
        $html .= "<div>{$showingText}</div>";

        $perPageSelectOptions = [];
        foreach ($this->perPageOptions as $opt) {
            $perPageSelectOptions[(string)$opt] = (string)$opt;
        }

        $perPageCustomSelectHtml = FormBuilder::create('#', 'GET')
            ->setWrapForm(false)
            ->select('per_page', $perPageSelectOptions, [
                'custom' => true,
                'label' => '',
                'value' => (string)$perPage,
                'class' => 'w-24 data-per-page-select-field',
            ])
            ->renderFieldsOnly();

        $html .= "<div class='flex items-center gap-2'>";
        $html .= "<span>" . htmlspecialchars(__('admin.common.per_page')) . ":</span>";
        $html .= "<div class='w-24'>{$perPageCustomSelectHtml}</div>";
        $html .= "</div>";
        $html .= "</div>";

        $html .= "<div class='flex items-center gap-1.5 flex-wrap justify-end'>";

        $firstLabel = htmlspecialchars(__('admin.common.first'));
        $prevLabel = htmlspecialchars(__('admin.common.previous'));
        $nextLabel = htmlspecialchars(__('admin.common.next'));
        $lastLabel = htmlspecialchars(__('admin.common.last'));

        $firstDisabled = ($page <= 1) ? ' opacity-40 cursor-not-allowed' : ' hover:bg-dark-hover hover:text-white';
        $prevDisabled = ($page <= 1) ? ' opacity-40 cursor-not-allowed' : ' hover:bg-dark-hover hover:text-white';
        $nextDisabled = ($page >= $totalPages) ? ' opacity-40 cursor-not-allowed' : ' hover:bg-dark-hover hover:text-white';
        $lastDisabled = ($page >= $totalPages) ? ' opacity-40 cursor-not-allowed' : ' hover:bg-dark-hover hover:text-white';

        $html .= "<button type='button' data-page-btn='1' class='px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-dark-bg border border-dark-border text-dark-muted transition-all table-pagination-btn{$firstDisabled}'>{$firstLabel}</button>";
        $prevPageNum = max(1, $page - 1);
        $html .= "<button type='button' data-page-btn='{$prevPageNum}' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-dark-bg border border-dark-border text-dark-muted transition-all table-pagination-btn{$prevDisabled}'>{$prevLabel}</button>";

        $startPage = max(1, $page - 2);
        $endPage = min($totalPages, $page + 2);
        for ($p = $startPage; $p <= $endPage; $p++) {
            $activeClass = ($p === $page) ? ' active bg-brand-600 text-white border-brand-600 shadow-md shadow-brand-600/30' : ' bg-dark-bg text-dark-muted hover:text-white hover:bg-dark-hover';
            $html .= "<button type='button' data-page-btn='{$p}' class='px-3 py-1.5 rounded-lg text-xs font-semibold border border-dark-border transition-all table-pagination-btn{$activeClass}'>{$p}</button>";
        }

        $nextPageNum = min($totalPages, $page + 1);
        $html .= "<button type='button' data-page-btn='{$nextPageNum}' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-dark-bg border border-dark-border text-dark-muted transition-all table-pagination-btn{$nextDisabled}'>{$nextLabel}</button>";
        $html .= "<button type='button' data-page-btn='{$totalPages}' class='px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-dark-bg border border-dark-border text-dark-muted transition-all table-pagination-btn{$lastDisabled}'>{$lastLabel}</button>";

        $html .= "</div>";
        $html .= "</div>";

        return $html;
    }

    public function render(): string
    {
        $assetLinks = '';

        if (empty($this->rows)) {
            $msg = $this->emptyMessage !== '' ? $this->emptyMessage : (string)__('admin.common.no_records');
            return $assetLinks . "<div class='bg-dark-surface border border-dark-border rounded-xl p-8 text-center text-dark-muted text-base shadow-md'>"
                . htmlspecialchars($msg) .
                "</div>";
        }

        $allRows = $this->rows;
        $totalItems = $this->totalItems ?? count($allRows);
        $displayRows = $allRows;

        if ($this->enablePagination && $this->totalItems === null) {
            $startIndex = ($this->currentPage - 1) * $this->perPage;
            $displayRows = array_slice($allRows, $startIndex, $this->perPage);
        }

        $bulkUrlAttr = htmlspecialchars($this->bulkUrl);
        $bulkTitleAttr = htmlspecialchars(__('admin.common.confirm_bulk_title'));
        $bulkTextAttr = htmlspecialchars(__('admin.common.confirm_bulk_text'));

        $html = $assetLinks;
        $html .= $this->renderStatCards();
        $html .= "<div class='bg-dark-surface border border-dark-border rounded-xl shadow-md data-table-container' data-table-container data-table-view-mode='table' data-bulk-url='{$bulkUrlAttr}' data-msg-bulk-title='{$bulkTitleAttr}' data-msg-bulk-text='{$bulkTextAttr}'>";

        $html .= $this->renderToolbarWidgets();
        $html .= $this->renderBulkBar();

        $html .= "<div class='overflow-x-auto transition-all' data-table-view='table'>";
        $html .= "<table class='w-full text-left text-sm'>";
        $html .= "<thead class='bg-dark-bg/80 text-dark-muted uppercase tracking-wider font-bold text-xs border-b border-dark-border'><tr>";

        if ($this->enableBulk) {
            $html .= "<th class='px-4 py-4 text-center select-none w-10'>";
            $html .= "<input type='checkbox' class='table-checkbox' data-bulk-master>";
            $html .= "</th>";
        }

        foreach ($this->columns as $col) {
            $alignClass = $col['align'] === 'right' ? 'text-right' : ($col['align'] === 'center' ? 'text-center' : 'text-left');
            $sortAttr = $col['sortable'] ? " data-sort-key='" . htmlspecialchars($col['key']) . "' data-sort-dir='none' class='px-6 py-4 {$alignClass} select-none cursor-pointer hover:text-white transition-colors'" : " class='px-6 py-4 {$alignClass}'";
            $sortIcon = $col['sortable'] ? " <i class='sort-icon fa-solid fa-sort text-dark-muted/40 ml-1 text-xs'></i>" : "";
            $html .= "<th{$sortAttr}>" . htmlspecialchars($col['label']) . "{$sortIcon}</th>";
        }
        $html .= "</tr></thead>";
        $html .= "<tbody class='divide-y divide-dark-border' data-table-body='table'>";

        foreach ($displayRows as $row) {
            $strValues = array_map(function($v) {
                if (is_array($v) || is_object($v)) {
                    $enc = json_encode($v);
                    return is_string($enc) ? $enc : '';
                }
                return (string)$v;
            }, $row);
            $searchData = htmlspecialchars(strtolower(implode(' ', array_map('strip_tags', $strValues))));
            $rowId = htmlspecialchars((string)($row[$this->bulkIdKey] ?? ($row['id'] ?? '')));

            $html .= "<tr class='hover:bg-dark-hover/50 transition-colors' data-table-row data-search-text='{$searchData}'>";

            if ($this->enableBulk) {
                $html .= "<td class='px-4 py-4 text-center select-none w-10'>";
                $html .= "<input type='checkbox' class='table-checkbox' data-bulk-row value='{$rowId}'>";
                $html .= "</td>";
            }

            foreach ($this->columns as $key => $col) {
                $alignClass = $col['align'] === 'right' ? 'text-right' : ($col['align'] === 'center' ? 'text-center' : 'text-left');
                $val = $row[$key] ?? '';
                if ($col['formatter'] !== null) {
                    $formattedVal = call_user_func($col['formatter'], $val, $row);
                } else {
                    $formattedVal = htmlspecialchars((string)$val);
                }
                $html .= "<td class='px-6 py-4 {$alignClass} text-sm'>{$formattedVal}</td>";
            }
            $html .= "</tr>";
        }
        $html .= "</tbody></table></div>";

        $html .= "<div class='hidden p-5 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5' data-table-view='cards' data-table-body='cards'>";
        foreach ($displayRows as $row) {
            $strValues = array_map(function($v) {
                if (is_array($v) || is_object($v)) {
                    $enc = json_encode($v);
                    return is_string($enc) ? $enc : '';
                }
                return (string)$v;
            }, $row);
            $searchData = htmlspecialchars(strtolower(implode(' ', array_map('strip_tags', $strValues))));
            $rowId = htmlspecialchars((string)($row[$this->bulkIdKey] ?? ($row['id'] ?? '')));

            $html .= "<div class='bg-dark-bg border border-dark-border rounded-xl p-5 space-y-3.5 hover:border-brand-600/50 transition-all flex flex-col justify-between shadow-sm' data-table-card data-search-text='{$searchData}'>";
            $html .= "<div class='space-y-3'>";

            if ($this->enableBulk) {
                $html .= "<div class='flex items-center justify-between pb-2 border-b border-dark-border/60'>";
                $html .= "<span class='text-xs font-bold text-dark-muted'>" . htmlspecialchars(__('admin.common.select')) . "</span>";
                $html .= "<input type='checkbox' class='table-checkbox' data-bulk-row value='{$rowId}'>";
                $html .= "</div>";
            }

            foreach ($this->columns as $key => $col) {
                if ($key === 'actions') continue;
                $label = htmlspecialchars($col['label']);
                $val = $row[$key] ?? '';
                if ($col['formatter'] !== null) {
                    $formattedVal = call_user_func($col['formatter'], $val, $row);
                } else {
                    $formattedVal = htmlspecialchars((string)$val);
                }
                $html .= "<div class='flex items-center justify-between text-sm'>
                    <span class='text-xs font-bold uppercase tracking-wider text-dark-muted'>{$label}</span>
                    <div class='font-medium text-white text-right'>{$formattedVal}</div>
                </div>";
            }
            $html .= "</div>";

            if (isset($this->columns['actions'])) {
                $val = $row['actions'] ?? '';
                $col = $this->columns['actions'];
                $formattedVal = $col['formatter'] !== null ? call_user_func($col['formatter'], $val, $row) : htmlspecialchars((string)$val);
                $html .= "<div class='pt-3.5 border-t border-dark-border/60 flex items-center justify-end'>{$formattedVal}</div>";
            }
            $html .= "</div>";
        }
        $html .= "</div>";

        if ($this->enablePagination) {
            $html .= $this->renderPaginationFooter($totalItems, $this->currentPage, $this->perPage);
        }

        $html .= "</div>";
        return $html;
    }

    public function toCsv(): string
    {
        $output = fopen('php://temp', 'r+');
        if ($output === false) {
            return '';
        }

        $headers = [];
        foreach ($this->columns as $key => $col) {
            if ($key === 'actions') {
                continue;
            }
            $headers[] = $col['label'];
        }
        fputcsv($output, $headers);

        foreach ($this->rows as $row) {
            $line = [];
            foreach ($this->columns as $key => $col) {
                if ($key === 'actions') {
                    continue;
                }
                $val = $row[$key] ?? '';
                if (is_array($val) || is_object($val)) {
                    $enc = json_encode($val);
                    $line[] = is_string($enc) ? $enc : '';
                } else {
                    $line[] = (string)$val;
                }
            }
            fputcsv($output, $line);
        }

        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        return is_string($csv) ? $csv : '';
    }

    public function toJson(): string
    {
        $cleanRows = [];
        foreach ($this->rows as $row) {
            $cleanRow = [];
            foreach ($this->columns as $key => $col) {
                if ($key === 'actions') {
                    continue;
                }
                $cleanRow[$key] = $row[$key] ?? null;
            }
            $cleanRows[] = $cleanRow;
        }

        $json = json_encode($cleanRows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        return is_string($json) ? $json : '[]';
    }
}
