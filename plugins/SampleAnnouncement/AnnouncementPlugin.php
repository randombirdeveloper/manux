<?php

declare(strict_types=1);

namespace Plugins\SampleAnnouncement;

use App\Core\Container;
use App\Events\Hook;
use App\Plugins\PluginInterface;
use App\View\ShortcodeEngine;

class AnnouncementPlugin implements PluginInterface
{
    public function getName(): string
    {
        return 'sample_announcement';
    }

    public function register(Container $container): void
    {
        // Bind announcement service or settings
    }

    public function boot(Container $container): void
    {
        // Register Action Hook
        Hook::addAction('header_banner', function () {
            echo '<div class="announcement-banner">' . __('messages.welcome', ['app_name' => 'Forum']) . '</div>';
        });

        // Register Shortcode
        ShortcodeEngine::register('announcement', function ($params) {
            $msg = $params['message'] ?? 'Important Forum Update!';
            return "<div class='alert alert-info'>{$msg}</div>";
        });
    }

    public function getMigrations(): array
    {
        return [];
    }
}
