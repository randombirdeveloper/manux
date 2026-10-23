<?php

declare(strict_types=1);

namespace App\View\Theme;

class StyleLoader
{
    public const array ALL_SCOPE_DEFAULT_STYLES = StyleScopeDefaults::ALL_SCOPE_DEFAULT_STYLES;
    public const array ALL_SCOPE_DEFAULT_SCRIPTS = StyleScopeDefaults::ALL_SCOPE_DEFAULT_SCRIPTS;
    private static ?StyleLoader $instance = null;
    private array $registry = [];
    private array $enqueuedStyles = [];
    private array $enqueuedScripts = [];
    private array $renderedUrls = [];
    private array $resolvingHandles = [];
    private bool $preconnectsRendered = false;
    private string $scope = 'admin';
    private StyleScopeDefaults $scopeDefaults;
    private StyleHtmlRenderer $htmlRenderer;

    public function __construct(?StyleScopeDefaults $scopeDefaults = null, ?StyleHtmlRenderer $htmlRenderer = null)
    {
        $this->scopeDefaults = $scopeDefaults ?? new StyleScopeDefaults();
        $this->htmlRenderer = $htmlRenderer ?? new StyleHtmlRenderer();
        $this->registry = array_replace(StyleRegistry::getDefaults(), ThemeAssetRegistry::currentDefinitions());
        $this->loadDefaults();
    }
    public function setScope(string $scope): self
    {
        $this->scope = $scope;
        $this->scopeDefaults->sanitizeScope($this->scope, $this->enqueuedStyles, $this->enqueuedScripts);
        return $this;
    }
    public function getScope(): string
    {
        return $this->scope;
    }
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    public function register(string $handle, string $src, string $type = 'css', array $attributes = [], bool $inFooter = true): self
    {
        $this->registry[$handle] = [
            'type' => $type,
            'src' => $src,
            'attributes' => $attributes,
            'in_footer' => $inFooter,
        ];
        return $this;
    }
    public function unregister(string $handle): self
    {
        unset($this->registry[$handle], $this->enqueuedStyles[$handle], $this->enqueuedScripts[$handle]);
        return $this;
    }
    public function load(?array $handles = null): self
    {
        if ($handles === null || empty($handles)) {
            $this->loadDefaults();
            return $this;
        }
        foreach ($handles as $handle) {
            $this->enqueue((string)$handle);
        }
        return $this;
    }
    public function loadDefaults(?string $scope = null): self
    {
        if ($scope !== null) {
            $this->setScope($scope);
        }
        $this->renderedUrls = [];
        $this->preconnectsRendered = false;
        $this->scopeDefaults->loadDefaults(
            $this->scope,
            $this->enqueuedStyles,
            $this->enqueuedScripts,
            fn (string $h): self => $this->enqueue($h),
            $this->registry
        );

        return $this;
    }

    public function loadFont(string $fontHandle): self
    {
        foreach (['outfit', 'inter', 'roboto', 'theme_fonts', 'fira_code', 'jetbrains_mono'] as $handle) {
            $this->dequeue($handle);
        }

        $normalized = strtolower(trim($fontHandle));
        if (isset($this->registry[$normalized])) {
            $this->enqueue($normalized);
        } else {
            $this->enqueue('outfit');
        }

        return $this;
    }

    public function loadFonts(array $fontHandles): self
    {
        foreach ($fontHandles as $handle) {
            $this->enqueueFont((string)$handle);
        }
        return $this;
    }

    public function enqueueFont(string $fontHandle): self
    {
        $normalized = strtolower(trim($fontHandle));
        if (isset($this->registry[$normalized])) {
            $this->enqueue($normalized);
        }
        return $this;
    }

    public function enqueueFontAwesome(): self
    {
        return $this->enqueue('fontawesome');
    }

    public function enqueuePostbit(): self
    {
        return $this->enqueue('theme_postbit_js');
    }

    public function enqueueCodeHighlight(): self
    {
        return $this->enqueue('theme_code_highlight_js');
    }

    public function enqueueLeaderboard(): self
    {
        return $this->enqueue('leaderboard_css')
            ->enqueue('theme_leaderboard_js');
    }

    public function enqueueProfile(): self
    {
        return $this->enqueue('profile_css');
    }

    public function enqueueMessages(): self
    {
        return $this->enqueue('messages_css');
    }

    public function enqueueShop(): self
    {
        return $this->enqueue('shop_css');
    }

    public function enqueueHeader(): self
    {
        return $this->enqueue('theme_header_js');
    }

    public function enqueueModeration(): self
    {
        return $this->enqueue('moderation_js');
    }

    public function enqueueAuth(): self
    {
        return $this->enqueue('theme_auth_css')
            ->enqueue('theme_auth_js');
    }

    public function enqueueDebugToolbar(): self
    {
        return $this->enqueue('debug_toolbar_css')
            ->enqueue('debug_toolbar_js');
    }

    public function registerGoogleFont(string $handle, string $family, string $weights = '400;500;600;700'): self
    {
        $encodedFamily = rawurlencode($family);
        $src = "https://fonts.googleapis.com/css2?family={$encodedFamily}:wght@{$weights}&display=swap";
        return $this->register($handle, $src, 'css');
    }

    public function hasStyle(string $handle): bool
    {
        return isset($this->enqueuedStyles[$handle]);
    }

    public function hasScript(string $handle): bool
    {
        return isset($this->enqueuedScripts[$handle]);
    }

    public function enqueue(string $handle): self
    {
        if (!isset($this->registry[$handle]) || isset($this->resolvingHandles[$handle])) {
            return $this;
        }

        $this->resolvingHandles[$handle] = true;
        $asset = $this->registry[$handle];
        foreach ((array)($asset['dependencies'] ?? $asset['deps'] ?? []) as $dependency) {
            $this->enqueue((string)$dependency);
        }
        if ($asset['type'] === 'css') {
            if ($handle === 'theme_fonts') {
                unset($this->enqueuedStyles['outfit'], $this->enqueuedStyles['inter']);
            }
            $this->enqueuedStyles[$handle] = $asset;
        } else {
            $this->enqueuedScripts[$handle] = $asset;
        }
        unset($this->resolvingHandles[$handle]);

        return $this;
    }

    public function dequeue(string $handle): self
    {
        unset($this->enqueuedStyles[$handle], $this->enqueuedScripts[$handle]);
        return $this;
    }

    public function renderStyles(): string
    {
        if (empty($this->enqueuedStyles)) {
            $this->loadDefaults();
        }

        return $this->htmlRenderer->renderStyles(
            $this->enqueuedStyles,
            $this->scope,
            $this->renderedUrls,
            $this->preconnectsRendered
        );
    }

    public function renderScripts(bool $footer = true): string
    {
        if (empty($this->enqueuedScripts) && empty($this->enqueuedStyles)) {
            $this->loadDefaults();
        }

        return $this->htmlRenderer->renderScripts(
            $this->enqueuedScripts,
            $this->scope,
            $this->renderedUrls,
            $footer
        );
    }

    public function clear(): self
    {
        $this->scope = 'admin';
        $this->enqueuedStyles = [];
        $this->enqueuedScripts = [];
        $this->renderedUrls = [];
        $this->preconnectsRendered = false;

        return $this;
    }

    public function getNavigationAssets(): array
    {
        if (empty($this->enqueuedStyles) && empty($this->enqueuedScripts)) {
            $this->loadDefaults();
        }

        return $this->htmlRenderer->getNavigationAssets(
            $this->enqueuedStyles,
            $this->enqueuedScripts,
            $this->scope
        );
    }

    public function renderNavigationManifest(): string
    {
        if (empty($this->enqueuedStyles) && empty($this->enqueuedScripts)) {
            $this->loadDefaults();
        }

        return $this->htmlRenderer->renderNavigationManifest(
            $this->enqueuedStyles,
            $this->enqueuedScripts,
            $this->scope
        );
    }

    public function getRegistry(): array
    {
        return $this->registry;
    }
}
