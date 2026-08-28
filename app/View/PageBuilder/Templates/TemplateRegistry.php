<?php

declare(strict_types=1);

namespace App\View\PageBuilder\Templates;

class TemplateRegistry
{
    private static ?TemplateRegistry $instance = null;
    private array $templates = [];

    public function __construct()
    {
        $this->register(new HeroSectionTemplate());
        $this->register(new FeaturesGridTemplate());
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function register(object $template): void
    {
        if (method_exists($template, 'getName')) {
            $this->templates[$template->getName()] = $template;
        }
    }

    public function get(string $name): ?object
    {
        return $this->templates[$name] ?? null;
    }

    public function all(): array
    {
        return $this->templates;
    }

    public function getCatalog(): array
    {
        $catalog = [];
        foreach ($this->templates as $name => $template) {
            $category = (is_object($template) && method_exists($template, 'getCategory')) ? $template->getCategory() : 'general';
            $layout = (is_object($template) && method_exists($template, 'getLayout')) ? $template->getLayout() : [];
            $catalog[] = [
                'name' => $name,
                'category' => $category,
                'layout' => $layout,
            ];
        }
        return $catalog;
    }
}

