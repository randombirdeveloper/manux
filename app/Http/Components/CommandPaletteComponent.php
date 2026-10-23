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
        return trim(\App\Core\FileLoader::capture('theme.default.ui.command_palette', [
            'placeholder' => $this->translator->trans('command_palette.placeholder'),
            'commands' => $commands,
        ]));
    }
}
