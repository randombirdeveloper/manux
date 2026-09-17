<?php

declare(strict_types=1);

namespace App\Plugins\TopicTemplatesPlugin;

use App\Plugins\PluginInterface;

final class TopicTemplatesPlugin implements PluginInterface
{
    public function getName(): string
    {
        return 'TopicTemplatesPlugin';
    }

    public function getSlug(): string
    {
        return 'topic-templates';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getDescription(): string
    {
        return 'Manages predefined thread and topic templates.';
    }

    public function getAuthor(): string
    {
        return 'Forum Team';
    }

    public function register(\App\Core\Container $container): void
    {
        (new TopicTemplatesPluginServiceProvider())->register($container);
    }

    public function boot(\App\Core\Container $container): void
    {
    }

    public function getMigrations(): array
    {
        return [];
    }

    public function isEnabled(): bool
    {
        return true;
    }

    public function enable(): void
    {
    }

    public function disable(): void
    {
    }

    public function install(): void
    {
    }

    public function uninstall(): void
    {
    }
}
