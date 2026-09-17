<?php

declare(strict_types=1);

namespace App\Http\Components;

use App\I18n\Translator;

class CommandPaletteComponent
{
    private Translator $translator;

    public function __construct(Translator $translator)
    {
        $this->translator = $translator;
    }

    public function getCommands(?int $roleId = null): array
    {
        $commands = [
            [
                'title' => $this->translator->trans('command_palette.home'),
                'url' => route('forum.index'),
                'category' => $this->translator->trans('command_palette.navigation'),
                'icon' => 'home',
            ],
            [
                'title' => $this->translator->trans('command_palette.search'),
                'url' => route('search.results'),
                'category' => $this->translator->trans('command_palette.navigation'),
                'icon' => 'search',
            ],
            [
                'title' => $this->translator->trans('command_palette.new_thread'),
                'url' => route('threads.create'),
                'category' => $this->translator->trans('command_palette.actions'),
                'icon' => 'plus',
            ],
        ];

        if ($roleId === 1 || $roleId === 3) {
            $commands[] = [
                'title' => $this->translator->trans('command_palette.admin_dashboard'),
                'url' => route('admin.dashboard'),
                'category' => $this->translator->trans('command_palette.admin'),
                'icon' => 'shield',
            ];
            $commands[] = [
                'title' => $this->translator->trans('command_palette.admin_settings'),
                'url' => route('admin.settings'),
                'category' => $this->translator->trans('command_palette.admin'),
                'icon' => 'settings',
            ];
            $commands[] = [
                'title' => $this->translator->trans('command_palette.admin_members'),
                'url' => route('admin.members'),
                'category' => $this->translator->trans('command_palette.admin'),
                'icon' => 'users',
            ];
        }

        return $commands;
    }

    public function renderHtml(array $commands): string
    {
        $html = '<div data-command-palette class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">';
        $html .= '<div class="w-full max-w-lg bg-slate-900 border border-slate-800 rounded-xl shadow-2xl overflow-hidden">';
        $html .= '<div class="p-3 border-b border-slate-800 flex items-center gap-2">';
        $html .= '<input type="text" data-palette-search placeholder="' . sanitize($this->translator->trans('command_palette.placeholder')) . '" class="w-full bg-transparent text-white focus:outline-none text-sm" />';
        $html .= '</div>';
        $html .= '<div data-palette-list class="max-h-72 overflow-y-auto p-2 flex flex-col gap-1">';

        foreach ($commands as $cmd) {
            $html .= sprintf(
                '<a href="%s" data-palette-item data-title="%s" data-category="%s" data-action-url="%s" class="flex items-center justify-between p-2 rounded-lg text-slate-300 hover:bg-slate-800 hover:text-white transition-colors cursor-pointer"><span class="text-sm font-medium">%s</span><span class="text-xs text-slate-500 bg-slate-800 px-2 py-0.5 rounded">%s</span></a>',
                sanitize($cmd['url']),
                sanitize($cmd['title']),
                sanitize($cmd['category']),
                sanitize($cmd['url']),
                sanitize($cmd['title']),
                sanitize($cmd['category'])
            );
        }

        $html .= '</div></div></div>';
        return $html;
    }
}
