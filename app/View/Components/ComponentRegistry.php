<?php

declare(strict_types=1);

namespace App\View\Components;

class ComponentRegistry
{
    private static ?ComponentRegistry $instance = null;

    private array $components = [];
    private array $lazyClasses = [];
    private array $contracts = [];
    private array $owners = [];
    private array $templates = [];
    private ?\App\View\TemplateEngine $templateEngine;

    public function __construct(?\App\View\TemplateEngine $templateEngine = null)
    {
        $this->templateEngine = $templateEngine;
    }

    public function setTemplateEngine(?\App\View\TemplateEngine $templateEngine): void
    {
        $this->templateEngine = $templateEngine;
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
            self::$instance->registerDefaultContracts();
        }
        return self::$instance;
    }

    public function registerLazy(string $name, string $className, ?string $ownerId = null): void
    {
        if (isset($this->components[$name]) || isset($this->lazyClasses[$name])) {
            return;
        }
        $this->lazyClasses[$name] = $className;
        if ($ownerId !== null) {
            $this->owners[$name] = $ownerId;
        }
    }

    public function register(ComponentInterface $component, ?string $ownerId = null): void
    {
        $name = $component->getName();
        unset($this->lazyClasses[$name]);
        $this->components[$name] = $component;
        if ($ownerId !== null) {
            $this->owners[$name] = $ownerId;
        } else {
            unset($this->owners[$name]);
        }

        if (!isset($this->contracts[$name])) {
            $this->contracts[$name] = new ComponentContract(
                name: $name,
                category: $component->getCategory(),
                icon: $component->getIcon(),
                defaultProps: $component->getDefaultProps(),
                editableProps: $component->getEditableProps(),
                ownerPlugin: $ownerId
            );
        }
    }

    public function registerContract(ComponentContract $contract): void
    {
        $this->contracts[$contract->name] = $contract;
        if ($contract->ownerPlugin !== null) {
            $this->owners[$contract->name] = $contract->ownerPlugin;
        }
    }

    public function registerTemplate(string $name, string $templateId, ComponentContract $contract, ?string $ownerId = null): void
    {
        $this->templates[$name] = $templateId;
        $this->contracts[$name] = $contract;
        if ($ownerId !== null) {
            $this->owners[$name] = $ownerId;
        }
    }

    public function render(string $name, array $props = [], array $slots = []): string
    {
        $owner = $this->owners[$name] ?? ($this->contracts[$name]->ownerPlugin ?? null);
        return \App\Core\Isolation\PluginExecutionSandbox::executeComponent($owner, $name, function () use ($name, $props, $slots): string {
            $container = \App\Core\Container::getInstance();
            $containerEngine = $container !== null && $container->has(\App\View\TemplateEngine::class)
                ? $container->get(\App\View\TemplateEngine::class)
                : null;
            $slotTm = ($slots['themeManager'] ?? null) instanceof \App\View\ThemeManager ? $slots['themeManager'] : null;
            $engine = $this->templateEngine ?? (($slotTm !== null && ($containerEngine === null || $containerEngine->getThemeManager()->getActiveTheme() !== $slotTm->getActiveTheme()))
                ? new \App\View\TemplateEngine($slotTm)
                : ($containerEngine ?? new \App\View\TemplateEngine()));
            $component = $this->get($name);
            $contract = $this->contracts[$name] ?? null;
            $explicitTemplate = $this->templates[$name] ?? ($contract instanceof ComponentContract ? $contract->templateId : null);
            $category = $contract instanceof ComponentContract ? $contract->category : ($component?->getCategory() ?? '');
            $cleanName = ltrim($name, '/');
            $candidates = is_string($explicitTemplate) && $explicitTemplate !== '' ? [$explicitTemplate] : [];
            $candidates[] = 'components/' . $cleanName;
            if ($category !== '' && !str_contains($cleanName, '/')) {
                $candidates[] = 'components/' . ltrim($category, '/') . '/' . $cleanName;
            }
            foreach (array_unique($candidates) as $candidateTemplate) {
                $resolvedPath = $engine->getThemeManager()->resolveTemplate($candidateTemplate);
                if (str_ends_with($resolvedPath, '.twig') && is_file($resolvedPath)) {
                    $context = $component instanceof AbstractComponent
                        ? $component->resolveContext($props, $slots)
                        : array_merge($props, $slots, ['props' => $props, 'slots' => $slots]);
                    return $engine->render($candidateTemplate, $context, null);
                }
            }
            if ($component !== null) {
                return $component->render($props, $slots);
            }
            if (is_string($explicitTemplate) && $explicitTemplate !== '') {
                return $engine->render($explicitTemplate, array_merge($props, $slots, ['props' => $props, 'slots' => $slots]), null);
            }
            return '';
        });
    }

    public function getContract(string $name): ?ComponentContract
    {
        if (!isset($this->contracts[$name]) && isset($this->lazyClasses[$name])) {
            $this->get($name);
        }
        return $this->contracts[$name] ?? null;
    }

    public function isSingleton(string $name): bool
    {
        $contract = $this->contracts[$name] ?? null;
        return $contract !== null && $contract->isSingleton;
    }

    public function isRequired(string $name): bool
    {
        $contract = $this->contracts[$name] ?? null;
        return $contract !== null && $contract->isRequired;
    }

    public function validateDrop(string $componentName, string $containerRoleOrType): bool
    {
        $contract = $this->getContract($componentName);
        return $contract === null || $contract->canBeChildOf($containerRoleOrType);
    }

    public function unregister(string $componentName): void
    {
        unset($this->components[$componentName], $this->lazyClasses[$componentName], $this->contracts[$componentName], $this->owners[$componentName], $this->templates[$componentName]);
    }

    public function unregisterOwner(string $ownerId): void
    {
        foreach ($this->owners as $name => $owner) {
            if ($owner === $ownerId) {
                unset($this->components[$name], $this->lazyClasses[$name], $this->contracts[$name], $this->owners[$name], $this->templates[$name]);
            }
        }
    }

    public function has(string $name): bool
    {
        return isset($this->components[$name]) || isset($this->lazyClasses[$name]) || isset($this->contracts[$name]);
    }

    public function get(string $name): ?ComponentInterface
    {
        if (!isset($this->components[$name]) && isset($this->lazyClasses[$name])) {
            $class = $this->lazyClasses[$name];
            $owner = $this->owners[$name] ?? null;
            unset($this->lazyClasses[$name]);
            $instance = new $class();
            if ($instance instanceof ComponentInterface) {
                $this->register($instance, $owner);
            }
        }
        return $this->components[$name] ?? null;
    }

    private function resolveAllLazy(): void
    {
        foreach (array_keys($this->lazyClasses) as $name) {
            $this->get((string)$name);
        }
    }

    public function getByCategory(string $category): array
    {
        $this->resolveAllLazy();
        $filtered = [];
        foreach ($this->components as $component) {
            if ($component->getCategory() === $category) {
                $filtered[] = $component;
            }
        }
        return $filtered;
    }

    public function all(): array
    {
        $this->resolveAllLazy();
        return $this->components;
    }

    public function allContracts(): array
    {
        $this->resolveAllLazy();
        return $this->contracts;
    }

    public function getCatalog(): array
    {
        $this->resolveAllLazy();
        $catalog = [];
        $handled = [];
        foreach ($this->contracts as $name => $contract) {
            $catalog[] = $contract->toArray();
            $handled[$name] = true;
        }
        foreach ($this->components as $name => $component) {
            if (isset($handled[$name])) {
                continue;
            }
            $catalog[] = [
                'name' => $name, 'type' => 'component', 'category' => $component->getCategory(), 'icon' => $component->getIcon(),
                'allowed_containers' => ['*'], 'allowed_children' => [], 'is_singleton' => false, 'is_required' => false,
                'required_permissions' => [], 'supported_page_contexts' => ['*'], 'responsive_capabilities' => ['visibility', 'order', 'span'],
                'default_props' => $component->getDefaultProps(), 'editable_props' => $component->getEditableProps(),
                'owner_plugin' => $this->owners[$name] ?? null, 'can_select' => true, 'can_move' => true, 'can_hide' => true,
                'can_remove' => true, 'accepts_children' => false, 'sub_items' => [],
            ];
        }
        return $catalog;
    }

    public function clear(bool $withDefaults = false): void
    {
        $this->components = [];
        $this->lazyClasses = [];
        $this->contracts = [];
        $this->owners = [];
        $this->templates = [];
        if ($withDefaults) {
            $this->registerDefaultContracts();
        }
    }

    public function registerDefaultContracts(): void
    {
        $this->contracts['main-content'] = new ComponentContract(
            name: 'main-content', type: 'container', category: 'layout', icon: 'fa-square',
            allowedContainers: ['body_wrapper', 'section'], isRequired: true
        );
        $headers = [
            'header-logo' => ['isSingleton' => true, 'icon' => 'fa-signature', 'containers' => ['header', 'topbar', 'column', 'row'], 'props' => ['logo_text' => 'text', 'logo_url' => 'url']],
            'header-search' => ['isSingleton' => true, 'icon' => 'fa-magnifying-glass', 'containers' => ['header', 'column', 'row'], 'props' => ['placeholder' => 'text']],
            'header-nav' => ['isSingleton' => false, 'icon' => 'fa-bars', 'containers' => ['header', 'column', 'row'], 'props' => ['show_home' => 'boolean', 'show_categories' => 'boolean']],
            'header-mode-toggle' => ['isSingleton' => true, 'icon' => 'fa-circle-half-stroke', 'containers' => ['header', 'topbar', 'column', 'row'], 'props' => ['mode' => 'select:auto,midnight,dark,light,ocean']],
            'header-style-panel' => ['isSingleton' => true, 'icon' => 'fa-palette', 'containers' => ['header', 'column', 'row'], 'props' => []],
            'header-language' => ['isSingleton' => true, 'icon' => 'fa-globe', 'containers' => ['header', 'topbar', 'column', 'row'], 'props' => []],
            'header-notifications' => ['isSingleton' => true, 'icon' => 'fa-bell', 'containers' => ['header', 'column', 'row'], 'props' => []],
            'header-messages' => ['isSingleton' => true, 'icon' => 'fa-envelope', 'containers' => ['header', 'column', 'row'], 'props' => []],
            'header-account-menu' => ['isSingleton' => true, 'icon' => 'fa-user', 'containers' => ['header', 'topbar', 'column', 'row'], 'props' => []],
        ];
        foreach ($headers as $name => $cfg) {
            $this->contracts[$name] = new ComponentContract(
                name: $name, category: 'header', icon: $cfg['icon'],
                allowedContainers: $cfg['containers'], isSingleton: $cfg['isSingleton'], editableProps: $cfg['props']
            );
        }
        $footers = [
            'footer-section' => ['type' => 'container', 'icon' => 'fa-table-cells', 'containers' => ['footer', 'body_wrapper'], 'props' => ['variant' => 'select:default,compact,minimal']],
            'footer-row' => ['type' => 'container', 'icon' => 'fa-grip-lines', 'containers' => ['footer-section', 'footer'], 'props' => []],
            'footer-column' => ['type' => 'container', 'icon' => 'fa-table-columns', 'containers' => ['footer-row'], 'props' => ['span' => 'number']],
            'footer-brand' => ['type' => 'component', 'icon' => 'fa-flag', 'containers' => ['footer-column', 'footer', 'column'], 'props' => ['title' => 'text', 'tagline' => 'text']],
            'footer-description' => ['type' => 'component', 'icon' => 'fa-align-left', 'containers' => ['footer-column', 'footer', 'column'], 'props' => ['text' => 'textarea']],
            'footer-quick-links' => ['type' => 'component', 'icon' => 'fa-link', 'containers' => ['footer-column', 'footer', 'column'], 'props' => ['links' => 'sortable-list']],
            'footer-social-links' => ['type' => 'component', 'icon' => 'fa-share-nodes', 'containers' => ['footer-column', 'footer', 'column'], 'props' => ['show_icons' => 'boolean', 'icon_size' => 'select:sm,md,lg', 'links_order' => 'sortable-list']],
            'footer-newsletter' => ['type' => 'component', 'icon' => 'fa-paper-plane', 'containers' => ['footer-column', 'footer', 'column'], 'props' => ['title' => 'text']],
            'footer-copyright' => ['type' => 'component', 'icon' => 'fa-copyright', 'containers' => ['footer-column', 'footer', 'column'], 'isSingleton' => true, 'props' => ['text' => 'text']],
        ];
        foreach ($footers as $name => $cfg) {
            $this->contracts[$name] = new ComponentContract(
                name: $name, type: $cfg['type'], category: 'footer', icon: $cfg['icon'],
                allowedContainers: $cfg['containers'], isSingleton: !empty($cfg['isSingleton']), editableProps: $cfg['props']
            );
        }
    }
}
