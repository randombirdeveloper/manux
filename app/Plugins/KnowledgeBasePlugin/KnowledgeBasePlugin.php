<?php

declare(strict_types=1);

namespace App\Plugins\KnowledgeBasePlugin;

use App\Plugins\PluginInterface;

final class KnowledgeBasePlugin implements PluginInterface
{
    public function getName(): string
    {
        return 'KnowledgeBasePlugin';
    }

    public function getSlug(): string
    {
        return 'knowledge-base';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getDescription(): string
    {
        return 'Manages knowledge base articles, categories, and article revisions.';
    }

    public function getAuthor(): string
    {
        return 'Forum Team';
    }

    public function register(\App\Core\Container $container): void
    {
        (new KnowledgeBasePluginServiceProvider())->register($container);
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
