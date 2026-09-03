<?php

declare(strict_types=1);

namespace App\Table;

use App\Form\FormBuilder;
use App\Table\BulkAction\BulkActionRegistry;
use App\Table\Contracts\TableDefinitionInterface;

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
        return $this->addColumnDefinition(new TableColumn($key, $label, $formatter, $align, $sortable));
    }

    public function addColumnDefinition(TableColumn $column): self
    {
        $this->columns[$column->key] = $column;
        return $this;
    }

    public function setDefinition(TableDefinitionInterface $definition): self
    {
        $this->columns = [];
        foreach ($definition->getColumns() as $column) {
            if ($column instanceof TableColumn) {
                $this->addColumnDefinition($column);
            }
        }
        $this->rows = $definition->getRows();
        $this->emptyMessage = $definition->getEmptyMessage();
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

    public function enableBulkActions(string $bulkUrl, array|BulkActionRegistry $actions = [], string $idKey = 'id'): self
    {
        $this->enableBulk = true;
        $this->bulkUrl = $bulkUrl;
        $this->bulkIdKey = $idKey;

        if ($actions instanceof BulkActionRegistry) {
            $registeredActions = [];
            foreach ($actions->all() as $action) {
                $registeredActions[(string)$action['key']] = $action;
            }
            $actions = $registeredActions;
        }

        if ($actions === []) {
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
                    'title' => __('admin.common.total_records'),
                    'value' => $totalCount,
                    'icon' => 'fa-database',
                    'color' => 'brand',
                    'subtitle' => __('admin.common.database_records'),
                ],
                [
                    'title' => __('admin.common.active_records'),
                    'value' => $activeCount,
                    'icon' => 'fa-circle-check',
                    'color' => 'emerald',
                    'subtitle' => __('admin.common.processable_records'),
                ],
                [
                    'title' => __('admin.common.visible_records'),
                    'value' => count($this->rows),
                    'icon' => 'fa-list-check',
                    'color' => 'amber',
                    'subtitle' => __('admin.common.active_page'),
                ],
                [
                    'title' => __('admin.common.export_formats'),
                    'value' => __('admin.common.four_formats'),
                    'icon' => 'fa-file-export',
                    'color' => 'purple',
                    'subtitle' => __('admin.common.export_formats_help'),
                ],
            ];
        }

        $html = "<div class='grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6 select-none' data-table-stats-container>";
        foreach ($cards as $c) {
            $title = htmlspecialchars((string)$c['title'], ENT_QUOTES, 'UTF-8');
            $val = htmlspecialchars((string)$c['value'], ENT_QUOTES, 'UTF-8');
            $icon = htmlspecialchars((string)($c['icon'] ?? 'fa-chart-simple'), ENT_QUOTES, 'UTF-8');
            $subtitle = !empty($c['subtitle']) ? htmlspecialchars((string)$c['subtitle'], ENT_QUOTES, 'UTF-8') : null;

            $color = $c['color'] ?? 'brand';
            $iconBgClass = match($color) {
                'emerald' => 'bg-emerald-500/15 text-emerald-400',
                'amber' => 'bg-amber-500/15 text-amber-400',
                'rose', 'red' => 'bg-rose-500/15 text-rose-400',
                'purple' => 'bg-purple-500/15 text-purple-400',
                'blue' => 'bg-blue-500/15 text-blue-400',
                default => 'bg-brand-600/15 text-brand-400',
            };

            $hoverBorderClass = match($color) {
                'emerald' => 'hover:border-emerald-500/40',
                'amber' => 'hover:border-amber-500/40',
                'rose', 'red' => 'hover:border-rose-500/40',
                'purple' => 'hover:border-purple-500/40',
                'blue' => 'hover:border-blue-500/40',
                default => 'hover:border-brand-600/40',
            };

            $hoverTextClass = match($color) {
                'emerald' => 'group-hover:text-emerald-400',
                'amber' => 'group-hover:text-amber-400',
                'rose', 'red' => 'group-hover:text-rose-400',
                'purple' => 'group-hover:text-purple-400',
                'blue' => 'group-hover:text-blue-400',
                default => 'group-hover:text-brand-400',
            };

            $html .= "<div class='bg-dark-surface border border-dark-border/60 rounded-2xl p-4 shadow-sm flex items-center justify-between {$hoverBorderClass} transition-all group'>";
            $html .= "<div>";
            $html .= "<span class='text-[11px] font-bold text-dark-muted block uppercase tracking-wider'>{$title}</span>";
            $html .= "<div class='text-2xl font-extrabold text-white mt-1 {$hoverTextClass} transition-colors'>{$val}</div>";
            if ($subtitle !== null) {
                $html .= "<span class='text-[11px] text-emerald-400 font-semibold mt-1 flex items-center gap-1'>";
                $html .= "<i class='fa-solid fa-arrow-trend-up text-[10px]'></i><span>{$subtitle}</span>";
                $html .= "</span>";
            }
            $html .= "</div>";
            $html .= "<div class='w-11 h-11 rounded-2xl flex items-center justify-center text-lg shrink-0 transition-transform group-hover:scale-110 {$iconBgClass}'>";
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

        $html = "<div class='p-3.5 sm:p-4 bg-dark-bg/40 border-b border-dark-border flex flex-col gap-3 select-none'>";

        
        $html .= "<div class='flex items-center gap-2.5 sm:gap-3'>";

        $html .= "<div class='flex-1 min-w-0'>";
        if ($this->enableSearchWidget) {
            $html .= FormBuilder::create('#', 'GET')
                ->setWrapForm(false)
                ->text('table_search', [
                    'label' => '',
                    'placeholder' => __('admin.common.search'),
                    'icon' => 'fa-magnifying-glass',
                    'class' => 'w-full py-2 rounded-xl text-sm data-table-search',
                ])
                ->renderFieldsOnly();
        }
        $html .= "</div>";

        if ($this->enableSortWidget) {
            $sortOptions = ['' => __('admin.common.sort_by')];
            foreach ($this->columns as $col) {
                if ($col->sortable) {
                    $sortOptions[$col->key . '_asc'] = $col->label . ' ' . __('admin.common.asc');
                    $sortOptions[$col->key . '_desc'] = $col->label . ' ' . __('admin.common.desc');
                }
            }

            $html .= "<div class='flex-shrink-0 w-48 min-w-48'>";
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

        $html .= "</div>";

        
        $hasRow2 = $this->enableViewToggle || $this->enableExport;
        if ($hasRow2) {
            $html .= "<div class='flex items-center justify-between gap-2.5'>";

            
            if ($this->enableViewToggle) {
                $tableViewTitle = htmlspecialchars(__('admin.common.table_view'), ENT_QUOTES, 'UTF-8');
                $cardViewTitle = htmlspecialchars(__('admin.common.card_view'), ENT_QUOTES, 'UTF-8');
                $tableLabel = htmlspecialchars(__('admin.common.table'), ENT_QUOTES, 'UTF-8');
                $cardsLabel = htmlspecialchars(__('admin.common.cards'), ENT_QUOTES, 'UTF-8');

                $html .= "<div class='flex items-center bg-dark-bg border border-dark-border rounded-xl p-1 gap-1 flex-shrink-0'>";
                $html .= "<button type='button' data-table-view-toggle='table' title='{$tableViewTitle}' aria-label='{$tableViewTitle}' aria-pressed='true' class='px-3.5 py-2 rounded-lg text-xs font-semibold transition-all bg-brand-600 text-white shadow-sm flex items-center gap-1.5 cursor-pointer border-0'>";
                $html .= "<i class='fa-solid fa-table-cells-large text-xs'></i><span class='inline'>{$tableLabel}</span>";
                $html .= "</button>";
                $html .= "<button type='button' data-table-view-toggle='cards' title='{$cardViewTitle}' aria-label='{$cardViewTitle}' aria-pressed='false' class='px-3.5 py-2 rounded-lg text-xs font-semibold transition-all text-dark-muted hover:text-white hover:bg-dark-hover flex items-center gap-1.5 cursor-pointer border-0'>";
                $html .= "<i class='fa-solid fa-border-all text-xs'></i><span class='inline'>{$cardsLabel}</span>";
                $html .= "</button>";
                $html .= "</div>";
            }

            
            $html .= "<div class='flex items-center gap-2.5 flex-shrink-0'>";

            if ($this->enableExport) {
                $exportLabel = __('admin.common.export_formats');
                $exportCustomSelectHtml = FormBuilder::create('#', 'GET')
                    ->setWrapForm(false)
                    ->select('table_export', [
                        '' => $exportLabel,
                        'excel' => __('admin.common.export_csv'),
                        'docx' => __('admin.common.export_docx'),
                        'pdf' => __('admin.common.export_pdf'),
                        'txt' => __('admin.common.export_txt'),
                    ], [
                        'custom' => true,
                        'label' => '',
                        'icon' => 'fa-file-export',
                        'placeholder' => $exportLabel,
                        'class' => 'w-full data-table-export-select-field',
                    ])
                    ->renderFieldsOnly();

                $html .= "<div class='w-auto min-w-0 data-table-export-container'>{$exportCustomSelectHtml}</div>";
            }

            if ($this->enableViewToggle) {
                $cardColsCustomSelectHtml = FormBuilder::create('#', 'GET')
                    ->setWrapForm(false)
                    ->select('mobile_card_cols', [
                        '1' => __('admin.common.column_single'),
                        '2' => __('admin.common.column_double'),
                    ], [
                        'custom' => true,
                        'label' => '',
                        'icon' => 'fa-table-columns',
                        'value' => '1',
                        'placeholder' => __('admin.common.card_layout'),
                        'class' => 'w-full data-mobile-card-cols-field',
                    ])
                    ->renderFieldsOnly();

                $cardTitle = htmlspecialchars(__('admin.common.card_layout'), ENT_QUOTES, 'UTF-8');
                $html .= "<div class='w-auto min-w-0 data-card-cols-container hidden' title='{$cardTitle}'>{$cardColsCustomSelectHtml}</div>";
            }

            $html .= "</div>";
            $html .= "</div>";
        }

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

        $html .= "<div class='flex flex-col sm:flex-row items-center gap-2 w-full sm:w-auto'>";
        $html .= "<div class='w-full sm:w-52'>{$customSelectHtml}</div>";

        $html .= "<button type='button' data-bulk-apply class='w-full sm:w-auto justify-center bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl transition-all shadow-md shadow-brand-600/30 cursor-pointer border-0 flex items-center gap-1.5 flex-shrink-0'>";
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

        $html = "<div class='px-4 sm:px-6 py-4 bg-dark-bg/40 border-t border-dark-border flex flex-col md:flex-row md:items-center justify-between gap-4 select-none' data-pagination-container>";

        $html .= "<div class='flex flex-wrap items-center justify-between sm:justify-start gap-3 sm:gap-4 text-xs text-dark-muted font-medium'>";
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
                'class' => 'w-20 sm:w-24 data-per-page-select-field',
            ])
            ->renderFieldsOnly();

        $html .= "<div class='flex items-center gap-2'>";
        $html .= "<span>" . htmlspecialchars(__('admin.common.per_page')) . ":</span>";
        $html .= "<div class='w-20 sm:w-24'>{$perPageCustomSelectHtml}</div>";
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
            $selectAllLabel = htmlspecialchars(__('admin.common.select_all'), ENT_QUOTES, 'UTF-8');
            $html .= "<input type='checkbox' class='table-checkbox' data-bulk-master aria-label='{$selectAllLabel}'>";
            $html .= "</th>";
        }

        foreach ($this->columns as $col) {
            $alignClass = $col->align === 'right' ? 'text-right' : ($col->align === 'center' ? 'text-center' : 'text-left');
            $columnKey = htmlspecialchars($col->key, ENT_QUOTES, 'UTF-8');
            $sortAttr = $col->sortable ? " data-column-key='{$columnKey}' data-sort-key='{$columnKey}' data-sort-dir='none' aria-sort='none' tabindex='0' class='px-6 py-4 {$alignClass} select-none cursor-pointer hover:text-white transition-colors'" : " data-column-key='{$columnKey}' class='px-6 py-4 {$alignClass}'";
            $sortIcon = $col->sortable ? " <i class='sort-icon fa-solid fa-sort text-dark-muted/40 ml-1 text-xs'></i>" : "";
            $html .= "<th{$sortAttr}>" . htmlspecialchars($col->label) . "{$sortIcon}</th>";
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

            $parentId = htmlspecialchars((string)($row['parent_id'] ?? 0));
            $depth = htmlspecialchars((string)($row['depth'] ?? 0));
            $html .= "<tr class='hover:bg-dark-hover/50 transition-colors' data-table-row data-cat-id='{$rowId}' data-parent-id='{$parentId}' data-depth='{$depth}' data-search-text='{$searchData}'>";

            if ($this->enableBulk) {
                $html .= "<td class='px-4 py-4 text-center select-none w-10'>";
                $selectLabel = htmlspecialchars(__('admin.common.select'), ENT_QUOTES, 'UTF-8');
                $html .= "<input type='checkbox' class='table-checkbox' data-bulk-row value='{$rowId}' aria-label='{$selectLabel}'>";
                $html .= "</td>";
            }

            foreach ($this->columns as $key => $col) {
                $alignClass = $col->align === 'right' ? 'text-right' : ($col->align === 'center' ? 'text-center' : 'text-left');
                $val = $row[$key] ?? '';
                $formattedVal = $col->formatValue($val, $row);
                $columnKey = htmlspecialchars((string)$key, ENT_QUOTES, 'UTF-8');
                $html .= "<td data-column-key='{$columnKey}' class='px-6 py-4 {$alignClass} text-sm'>{$formattedVal}</td>";
            }
            $html .= "</tr>";
        }
        $html .= "</tbody></table></div>";

        $html .= "<div class='hidden p-3 sm:p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5 sm:gap-5' data-table-view='cards' data-table-body='cards'>";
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
            $parentId = htmlspecialchars((string)($row['parent_id'] ?? 0));
            $depth = htmlspecialchars((string)($row['depth'] ?? 0));

            $html .= "<div class='bg-dark-bg border border-dark-border rounded-xl p-4 sm:p-5 space-y-3.5 hover:border-brand-600/50 transition-all flex flex-col justify-between shadow-sm' data-table-card data-cat-id='{$rowId}' data-sort-id='{$rowId}' data-parent-id='{$parentId}' data-depth='{$depth}' data-search-text='{$searchData}'>";
            $html .= "<div class='space-y-3'>";

            if ($this->enableBulk) {
                $html .= "<div class='flex items-center justify-between pb-2 border-b border-dark-border/60'>";
                $html .= "<span class='text-xs font-bold text-dark-muted'>" . htmlspecialchars(__('admin.common.select')) . "</span>";
                $selectLabel = htmlspecialchars(__('admin.common.select'), ENT_QUOTES, 'UTF-8');
                $html .= "<input type='checkbox' class='table-checkbox' data-bulk-row value='{$rowId}' aria-label='{$selectLabel}'>";
                $html .= "</div>";
            }

            foreach ($this->columns as $key => $col) {
                if ($key === 'actions') continue;
                $label = htmlspecialchars($col->label);
                $val = $row[$key] ?? '';
                $formattedVal = $col->formatValue($val, $row);
                $html .= "<div class='flex items-center justify-between text-sm gap-2 min-w-0 overflow-hidden'>
                    <span class='text-xs font-bold uppercase tracking-wider text-dark-muted shrink-0'>{$label}</span>
                    <div class='font-medium text-white text-right truncate min-w-0 flex-1 ml-auto overflow-hidden'>{$formattedVal}</div>
                </div>";
            }
            $html .= "</div>";

            if (isset($this->columns['actions'])) {
                $val = $row['actions'] ?? '';
                $col = $this->columns['actions'];
                $formattedVal = $col->formatValue($val, $row);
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
            $headers[] = $col->label;
        }
        fputcsv($output, $headers, ',', '"', "\\");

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
            fputcsv($output, $line, ',', '"', "\\");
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
