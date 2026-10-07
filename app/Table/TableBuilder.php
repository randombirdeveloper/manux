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
    private string $emptyIcon = '';
    private string $emptyDescription = '';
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
    public function setEmptyIcon(string $icon): self
    {
        $this->emptyIcon = $icon;
        return $this;
    }
    public function setEmptyDescription(string $desc): self
    {
        $this->emptyDescription = $desc;
        return $this;
    }
    public function setEmptyState(string $msg, string $desc = '', string $icon = ''): self
    {
        $this->emptyMessage = $msg;
        $this->emptyDescription = $desc;
        $this->emptyIcon = $icon;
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
        return (new TableHtmlRenderer())->renderStatCards($this);
    }
    public function renderToolbarWidgets(): string
    {
        return (new TableHtmlRenderer())->renderToolbarWidgets($this);
    }
    public function renderBulkBar(): string
    {
        return (new TableHtmlRenderer())->renderBulkBar($this);
    }
    public function renderPaginationFooter(int $totalItems, int $page, int $perPage): string
    {
        return (new TableHtmlRenderer())->renderPaginationFooter($this, $totalItems, $page, $perPage);
    }
    public function render(): string
    {
        return (new TableHtmlRenderer())->render($this);
    }
    public function toCsv(): string
    {
        return TableExporter::toCsv($this->columns, $this->rows);
    }
    public function toJson(): string
    {
        return TableExporter::toJson($this->columns, $this->rows);
    }
    public function getColumns(): array
    {
        return $this->columns;
    }
    public function getRows(): array
    {
        return $this->rows;
    }
    public function getEmptyMessage(): string
    {
        return $this->emptyMessage;
    }
    public function getEmptyIcon(): string
    {
        return $this->emptyIcon;
    }
    public function getEmptyDescription(): string
    {
        return $this->emptyDescription;
    }
    public function showWidgets(): bool
    {
        return $this->showWidgets;
    }
    public function isSearchWidgetEnabled(): bool
    {
        return $this->enableSearchWidget;
    }
    public function isSortWidgetEnabled(): bool
    {
        return $this->enableSortWidget;
    }
    public function isViewToggleEnabled(): bool
    {
        return $this->enableViewToggle;
    }
    public function isBulkEnabled(): bool
    {
        return $this->enableBulk;
    }
    public function getBulkUrl(): string
    {
        return $this->bulkUrl;
    }
    public function getBulkActions(): array
    {
        return $this->bulkActions;
    }
    public function getBulkIdKey(): string
    {
        return $this->bulkIdKey;
    }
    public function isPaginationEnabled(): bool
    {
        return $this->enablePagination;
    }
    public function getPerPage(): int
    {
        return $this->perPage;
    }
    public function getCurrentPage(): int
    {
        return $this->currentPage;
    }
    public function getTotalItems(): ?int
    {
        return $this->totalItems;
    }
    public function getPerPageOptions(): array
    {
        return $this->perPageOptions;
    }
    public function getStatCards(): array
    {
        return $this->statCards;
    }
    public function isStatsEnabled(): bool
    {
        return $this->enableStats;
    }
    public function isExportEnabled(): bool
    {
        return $this->enableExport;
    }
}
