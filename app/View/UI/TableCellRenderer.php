<?php

declare(strict_types=1);

namespace App\View\UI;

use App\Core\FileLoader;

final class TableCellRenderer
{
    public static function code(string $text, string $colorClass = 'text-brand-400'): string
    {
        return trim(FileLoader::capture('theme.default.ui.table_cell', [
            'cellMode' => 'code',
            'text' => $text,
            'colorClass' => $colorClass,
        ]));
    }

    public static function muted(string $text, bool $mono = false): string
    {
        return trim(FileLoader::capture('theme.default.ui.table_cell', [
            'cellMode' => 'muted',
            'text' => $text,
            'mono' => $mono,
        ]));
    }

    public static function bold(string $text, string $colorClass = 'text-white'): string
    {
        return trim(FileLoader::capture('theme.default.ui.table_cell', [
            'cellMode' => 'bold',
            'text' => $text,
            'colorClass' => $colorClass,
        ]));
    }

    public static function badge(
        string $label,
        string $variant = 'secondary',
        ?string $icon = null,
        string $extraClass = ''
    ): string {
        return BadgeBuilder::make($label, $variant, $icon, $extraClass);
    }

    public static function statusBadge(bool $active, string $activeLabel, string $inactiveLabel): string
    {
        return BadgeBuilder::make(
            $active ? $activeLabel : $inactiveLabel,
            $active ? 'emerald' : 'secondary',
            $active ? 'fa-circle-check' : 'fa-circle-pause'
        );
    }

    public static function postActionButton(
        string $url,
        string $label,
        string $confirmMessage = '',
        string $icon = 'fa-trash',
        string $variant = 'danger'
    ): string {
        $btnClass = match ($variant) {
            'emerald', 'success' => 'px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 hover:bg-emerald-500 hover:text-white transition-all cursor-pointer',
            'amber', 'warning' => 'px-3 py-1.5 rounded-lg text-xs font-semibold bg-amber-500/10 text-amber-400 border border-amber-500/20 hover:bg-amber-500 hover:text-white transition-all cursor-pointer',
            'brand', 'primary' => 'px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-500/10 text-brand-400 border border-brand-500/20 hover:bg-brand-500 hover:text-white transition-all cursor-pointer',
            default => 'px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-500/10 text-rose-400 border border-rose-500/20 hover:bg-rose-500 hover:text-white transition-all cursor-pointer',
        };

        return trim(FileLoader::capture('theme.default.ui.table_cell', [
            'cellMode' => 'post_action',
            'url' => $url,
            'label' => $label,
            'confirmMsg' => $confirmMessage,
            'icon' => $icon,
            'btnClass' => $btnClass,
        ]));
    }

    public static function linkButton(
        string $url,
        string $label,
        ?string $icon = null,
        string $btnClass = 'px-3 py-1.5 rounded-lg text-xs font-semibold bg-dark-bg hover:bg-dark-hover text-white transition-all no-underline',
        bool $showText = true
    ): string {
        return trim(FileLoader::capture('theme.default.ui.table_cell', [
            'cellMode' => 'link_button',
            'url' => $url,
            'label' => $label,
            'icon' => $icon,
            'btnClass' => $btnClass,
            'showText' => $showText,
        ]));
    }
}
