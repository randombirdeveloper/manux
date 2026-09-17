<?php

declare(strict_types=1);

ini_set('memory_limit', '512M');

final class UrlLocalizationScanner
{
    private string $rootDir;
    private array $options;
    private array $findings = [];
    private int $inspectedFilesCount = 0;

    /** @var array<string, array{name: string, scope: string, pattern: string, locale: string}> */
    private array $exactRoutes = [];

    /** @var array<int, array{name: string, scope: string, pattern: string, regex: string, params: array<string>, locale: string, len: int}> */
    private array $dynamicRoutes = [];

    private const EXCLUDED_DIRS = [
        'vendor',
        'node_modules',
        '.git',
        'storage',
        'public/build',
        'public/assets',
        'public/themes',
        '.system_generated',
        'tests/Fixtures/snapshots',
        'scratch',
    ];

    private const EXCLUDED_FILES = [
        'bin/localize-urls.php',
        'bin/sql-audit.php',
        'routes.manifest.json',
        'testsprite_tests/testsprite-mcp-test-report.html',
    ];

    private const ROUTE_DEFINITION_PATTERNS = [
        'routes/',
        '/Routes/',
        '/lang/',
        'RouteCatalog.php',
        'RouteRegistrar.php',
        'RouteDefinition.php',
        'LocalizationPolicyCommandService.php',
        'LocalizationPolicyQueryService.php',
        'GenerateApiDocsCommand.php',
        'scripts/',
    ];

    private const TARGET_EXTENSIONS = [
        'php',
        'js',
        'html',
        'mjs',
        'cjs',
    ];

    private const STATIC_REPLACEMENTS = [
        "url('/threads/create')" => "route('threads.create')",
        "url('/threads')" => "route('threads.index')",
        "url('/categories')" => "route('categories.index')",
        "url('/login')" => "route('login')",
        "url('/register')" => "route('register')",
        "url('/logout')" => "route('logout')",
        "url('/search')" => "route('search.results')",
        "url('/leaderboard')" => "route('leaderboard.index')",
        "url('/notifications')" => "route('notifications.index')",
        "url('/bookmarks')" => "route('bookmarks.index')",
        "url('/subscriptions')" => "route('subscriptions.index')",
        "url('/shop')" => "route('shop.index')",
        "url('/')" => "route('forum.index')",
        'url("/threads/create")' => "route('threads.create')",
        'url("/threads")' => "route('threads.index')",
        'url("/categories")' => "route('categories.index')",
        'url("/login")' => "route('login')",
        'url("/register")' => "route('register')",
        'url("/logout")' => "route('logout')",
        'url("/search")' => "route('search.results')",
        'url("/leaderboard")' => "route('leaderboard.index')",
        'url("/notifications")' => "route('notifications.index')",
        'url("/bookmarks")' => "route('bookmarks.index')",
        'url("/subscriptions")' => "route('subscriptions.index')",
        'url("/shop")' => "route('shop.index')",
        'url("/")' => "route('forum.index')",
        "site_url('/threads/create')" => "route('threads.create')",
        "site_url('/threads')" => "route('threads.index')",
        "site_url('/categories')" => "route('categories.index')",
        "site_url('/login')" => "route('login')",
        "site_url('/register')" => "route('register')",
        "site_url('/logout')" => "route('logout')",
        "site_url('/search')" => "route('search.results')",
        "site_url('/leaderboard')" => "route('leaderboard.index')",
        "site_url('/notifications')" => "route('notifications.index')",
        "site_url('/bookmarks')" => "route('bookmarks.index')",
        "site_url('/subscriptions')" => "route('subscriptions.index')",
        "site_url('/shop')" => "route('shop.index')",
        "site_url('sitemap.xml')" => "route('seo.sitemap')",
        "site_url('/sitemap.xml')" => "route('seo.sitemap')",
        "site_url('/')" => "route('forum.index')",
        'site_url("/threads/create")' => "route('threads.create')",
        'site_url("/threads")' => "route('threads.index')",
        'site_url("/categories")' => "route('categories.index')",
        'site_url("/login")' => "route('login')",
        'site_url("/register")' => "route('register')",
        'site_url("/logout")' => "route('logout')",
        'site_url("/search")' => "route('search.results')",
        'site_url("/leaderboard")' => "route('leaderboard.index')",
        'site_url("/notifications")' => "route('notifications.index')",
        'site_url("/bookmarks")' => "route('bookmarks.index')",
        'site_url("/subscriptions")' => "route('subscriptions.index')",
        'site_url("/shop")' => "route('shop.index')",
        'site_url("sitemap.xml")' => "route('seo.sitemap')",
        'site_url("/sitemap.xml")' => "route('seo.sitemap')",
        'site_url("/")' => "route('forum.index')",
    ];

    public function __construct(string $rootDir, array $options = [])
    {
        $this->rootDir = rtrim(str_replace('\\', '/', $rootDir), '/');
        $this->options = array_merge([
            'scan' => true,
            'fix' => false,
            'dry-run' => false,
            'json' => false,
            'path' => '',
            'non-function-only' => false,
            'web-only' => false,
            'exclude-tests' => false,
            'tests-only' => false,
            'app-only' => false,
        ], $options);

        $this->loadRouteIndexes();
    }

    private function routePatternToRegex(string $path): array
    {
        $parts = preg_split('/(\{[^}]+\})/', $path, -1, PREG_SPLIT_DELIM_CAPTURE);
        $regex = '';
        $paramNames = [];
        foreach ($parts as $part) {
            if (str_starts_with($part, '{') && str_ends_with($part, '}')) {
                $inner = substr($part, 1, -1);
                if (str_contains($inner, ':.*')) {
                    $regex .= '(?:.*)';
                    $paramNames[] = 'path';
                } else {
                    $pName = explode(':', $inner)[0];
                    $regex .= '([^/?#]+)';
                    $paramNames[] = $pName;
                }
            } else {
                $regex .= preg_quote($part, '~');
            }
        }
        return ['~^' . $regex . '$~u', $paramNames];
    }

    private function loadRouteIndexes(): void
    {
        $urlSnapPath = $this->rootDir . '/tests/Fixtures/snapshots/url_snapshot.json';
        $routeSnapPath = $this->rootDir . '/tests/Fixtures/snapshots/route_snapshot.json';

        if (!file_exists($urlSnapPath) || !file_exists($routeSnapPath)) {
            return;
        }

        $urlData = json_decode((string)file_get_contents($urlSnapPath), true);
        $routeData = json_decode((string)file_get_contents($routeSnapPath), true);

        if (!is_array($urlData) || !is_array($routeData)) {
            return;
        }

        foreach ($routeData as $name => $def) {
            // Ignore asset streaming endpoints to avoid flagging static assets as routes
            if ($name === 'static.assets' || $name === 'static.themes') {
                continue;
            }

            $scope = (string)($def['scope'] ?? 'web');
            $locales = $urlData[$name] ?? [];

            if (!is_array($locales) || empty($locales)) {
                $slug = (string)($def['slug'] ?? ($def['path'] ?? ''));
                if ($slug !== '' && $slug !== '/') {
                    $locales = ['en' => 'http://localhost:8080' . $slug];
                }
            }

            foreach ($locales as $loc => $fullUrl) {
                $path = parse_url((string)$fullUrl, PHP_URL_PATH);
                if (!$path || $path === '/') {
                    continue;
                }

                if (str_contains($path, '{')) {
                    [$regex, $paramNames] = $this->routePatternToRegex($path);
                    $this->dynamicRoutes[] = [
                        'name' => $name,
                        'scope' => $scope,
                        'pattern' => $path,
                        'regex' => $regex,
                        'params' => $paramNames,
                        'locale' => (string)$loc,
                        'len' => strlen($path),
                    ];
                } else {
                    $this->exactRoutes[$path] = [
                        'name' => $name,
                        'scope' => $scope,
                        'pattern' => $path,
                        'locale' => (string)$loc,
                    ];
                }
            }
        }

        // Sort dynamic routes by pattern length descending so most specific patterns match first
        usort($this->dynamicRoutes, static fn(array $a, array $b): int => $b['len'] <=> $a['len']);
    }

    public function run(): int
    {
        $scanPath = $this->rootDir;
        if (!empty($this->options['path'])) {
            $scanPath = rtrim($this->rootDir . '/' . ltrim((string)$this->options['path'], '/'), '/');
        }

        $this->scanDirectory($scanPath);

        if ($this->options['fix'] && !$this->options['dry-run']) {
            $this->applyFixes();
        }

        if ($this->options['json']) {
            $this->renderJson();
        } else {
            $this->renderConsole();
        }

        return empty($this->findings) ? 0 : 1;
    }

    private function scanDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            if (is_file($dir)) {
                $this->scanFile($dir);
            }
            return;
        }

        $items = scandir($dir);
        if ($items === false) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $fullPath = $dir . '/' . $item;
            $relPath = ltrim(str_replace($this->rootDir, '', $fullPath), '/');

            if ($this->isExcluded($relPath)) {
                continue;
            }

            if (is_dir($fullPath)) {
                $this->scanDirectory($fullPath);
            } elseif (is_file($fullPath)) {
                $ext = pathinfo($fullPath, PATHINFO_EXTENSION);
                if (in_array(strtolower($ext), self::TARGET_EXTENSIONS, true)) {
                    $this->scanFile($fullPath);
                }
            }
        }
    }

    private function isExcluded(string $relPath): bool
    {
        $isTest = (
            $relPath === 'tests' ||
            str_starts_with($relPath, 'tests/') ||
            $relPath === 'testsprite_tests' ||
            str_starts_with($relPath, 'testsprite_tests/')
        );

        if ($this->options['exclude-tests'] && $isTest) {
            return true;
        }
        if ($this->options['app-only'] && $isTest) {
            return true;
        }
        if ($this->options['tests-only'] && !$isTest) {
            return true;
        }

        foreach (self::EXCLUDED_FILES as $excludedFile) {
            if ($relPath === $excludedFile) {
                return true;
            }
        }

        foreach (self::EXCLUDED_DIRS as $excludedDir) {
            if ($relPath === $excludedDir || str_starts_with($relPath, $excludedDir . '/')) {
                return true;
            }
        }

        foreach (self::ROUTE_DEFINITION_PATTERNS as $pattern) {
            if (str_contains($relPath, $pattern)) {
                return true;
            }
        }

        return false;
    }

    private function scanFile(string $filePath): void
    {
        $this->inspectedFilesCount++;
        $content = file_get_contents($filePath);
        if ($content === false || $content === '') {
            return;
        }

        $lines = explode("\n", $content);
        $relPath = ltrim(str_replace($this->rootDir, '', $filePath), '/');
        $isTestFile = str_starts_with($relPath, 'tests/') || str_starts_with($relPath, 'testsprite_tests/');

        foreach ($lines as $lineIndex => $line) {
            $lineNum = $lineIndex + 1;
            $trimmed = trim($line);

            if (
                str_starts_with($trimmed, '//') ||
                str_starts_with($trimmed, '*') ||
                str_starts_with($trimmed, '/*') ||
                str_starts_with($trimmed, '#')
            ) {
                continue;
            }

            // Skip router registration lines
            if (preg_match('/\$router->(?:get|post|put|delete|patch|match|any)\s*\(/', $line)) {
                continue;
            }

            // Skip PHP filesystem operations concatenating directories
            if (preg_match('/(?:__DIR__|dirname\s*\([^)]*\))\s*\.\s*[\'"]/', $line)) {
                continue;
            }

            // 1. Function call replacements (url / site_url)
            if (!$this->options['non-function-only']) {
                if (preg_match('~function_exists\s*\(\s*[\'"]route[\'"]\s*\)\s*\?\s*(route\s*\((?:[^()]|\([^()]*\))*\))\s*:\s*(?:url|site_url)\s*\((?:[^()]|\([^()]*\))*\)~', $line, $matches)) {
                    $this->findings[] = [
                        'file' => $relPath,
                        'line' => $lineNum,
                        'category' => 'function_call',
                        'scope' => 'web',
                        'type' => 'redundant_fallback',
                        'original' => $matches[0],
                        'suggested' => $matches[1],
                        'route_name' => '',
                        'snippet' => $trimmed,
                        'is_test' => $isTestFile,
                    ];
                    continue;
                }

                foreach (self::STATIC_REPLACEMENTS as $target => $replacement) {
                    if (str_contains($line, $target)) {
                        $this->findings[] = [
                            'file' => $relPath,
                            'line' => $lineNum,
                            'category' => 'function_call',
                            'scope' => 'web',
                            'type' => 'static_url_helper',
                            'original' => $target,
                            'suggested' => $replacement,
                            'route_name' => '',
                            'snippet' => $trimmed,
                            'is_test' => $isTestFile,
                        ];
                    }
                }

                if (preg_match('/(url|site_url)\s*\(\s*[\'"]\/threads\/[\'"]\s*\.\s*(\$[a-zA-Z0-9_>$-]+)\s*\)/', $line, $matches)) {
                    $this->findings[] = [
                        'file' => $relPath,
                        'line' => $lineNum,
                        'category' => 'function_call',
                        'scope' => 'web',
                        'type' => 'dynamic_thread_url',
                        'original' => $matches[0],
                        'suggested' => "route('threads.show', ['id' => {$matches[2]}])",
                        'route_name' => 'threads.show',
                        'snippet' => $trimmed,
                        'is_test' => $isTestFile,
                    ];
                }

                if (preg_match('/(url|site_url)\s*\(\s*[\'"]\/category\/[\'"]\s*\.\s*(\$[a-zA-Z0-9_>$-]+)\s*\)/', $line, $matches)) {
                    $this->findings[] = [
                        'file' => $relPath,
                        'line' => $lineNum,
                        'category' => 'function_call',
                        'scope' => 'web',
                        'type' => 'dynamic_category_url',
                        'original' => $matches[0],
                        'suggested' => "route('categories.show', ['slug' => {$matches[2]}])",
                        'route_name' => 'categories.show',
                        'snippet' => $trimmed,
                        'is_test' => $isTestFile,
                    ];
                }

                if (preg_match('/(url|site_url)\s*\(\s*[\'"]\/u\/[\'"]\s*\.\s*(?:rawurlencode\s*\(\s*)?(\$[a-zA-Z0-9_>$-]+)\s*\)?\s*\)/', $line, $matches)) {
                    $this->findings[] = [
                        'file' => $relPath,
                        'line' => $lineNum,
                        'category' => 'function_call',
                        'scope' => 'web',
                        'type' => 'dynamic_user_url',
                        'original' => $matches[0],
                        'suggested' => "route('user.profile', ['username' => {$matches[2]}])",
                        'route_name' => 'user.profile',
                        'snippet' => $trimmed,
                        'is_test' => $isTestFile,
                    ];
                }
            }

            // 2. HTML Attributes: href, action, hx-*, data-*
            if (preg_match_all('/(?:href|action|hx-get|hx-post|hx-put|hx-delete|data-[a-zA-Z0-9_-]+)\s*=\s*(["\'])([^"\'>]+)\1/', $line, $attrMatches, PREG_SET_ORDER)) {
                foreach ($attrMatches as $am) {
                    $val = (string)$am[2];
                    if (str_contains($val, '<?') || str_contains($val, 'route(') || str_contains($val, '{{')) {
                        continue;
                    }

                    $matchedRoute = $this->matchRoutePath($val);
                    if ($matchedRoute !== null) {
                        if ($this->options['web-only'] && $matchedRoute['scope'] !== 'web') {
                            continue;
                        }
                        $this->findings[] = [
                            'file' => $relPath,
                            'line' => $lineNum,
                            'category' => 'non_function',
                            'scope' => $matchedRoute['scope'],
                            'type' => 'hardcoded_html_attribute',
                            'original' => $am[0],
                            'suggested' => "route('{$matchedRoute['name']}')",
                            'route_name' => $matchedRoute['name'],
                            'snippet' => $trimmed,
                            'is_test' => $isTestFile,
                        ];
                    }
                }
            }

            // 3. String literals in PHP / JS / Templates:
            // Match paths: '/path', "/path", `/path`
            // Also match full local test URLs: 'http://localhost:8080/path', etc.
            $pattern = '/([\"\'`])((?:https?:\/\/(?:localhost|127\.0\.0\.1|acme\.forum\.com|tenant1\.forum\.com)(?::\d+)?)?(\/[a-zA-Z0-9_\-\.\/\{\}\$\?&=%#+:@~]+))\1/';
            if (preg_match_all($pattern, $line, $strMatches, PREG_SET_ORDER)) {
                foreach ($strMatches as $sm) {
                    $fullMatchedString = (string)$sm[0];
                    $val = (string)$sm[2];
                    $rawPath = isset($sm[3]) && $sm[3] !== '' ? (string)$sm[3] : $val;

                    if ($this->isAssetOrIgnoredPath($rawPath)) {
                        continue;
                    }

                    // Check if string is wrapped inside a helper or client method
                    if ($this->isWrappedOrExternalClient($line, $fullMatchedString)) {
                        continue;
                    }

                    $matchedRoute = $this->matchRoutePath($rawPath);
                    if ($matchedRoute !== null) {
                        if ($this->options['web-only'] && $matchedRoute['scope'] !== 'web') {
                            continue;
                        }

                        $type = str_starts_with($val, 'http') ? 'hardcoded_full_url' : 'hardcoded_string_literal';
                        $this->findings[] = [
                            'file' => $relPath,
                            'line' => $lineNum,
                            'category' => 'non_function',
                            'scope' => $matchedRoute['scope'],
                            'type' => $type,
                            'original' => $fullMatchedString,
                            'suggested' => "route('{$matchedRoute['name']}')",
                            'route_name' => $matchedRoute['name'],
                            'snippet' => $trimmed,
                            'is_test' => $isTestFile,
                        ];
                    }
                }
            }
        }
    }

    private function isAssetOrIgnoredPath(string $rawPath): bool
    {
        return (
            str_starts_with($rawPath, '//') ||
            str_starts_with($rawPath, '/assets') ||
            str_starts_with($rawPath, '/build') ||
            str_starts_with($rawPath, '/css') ||
            str_starts_with($rawPath, '/js') ||
            str_starts_with($rawPath, '/images') ||
            str_starts_with($rawPath, '/uploads') ||
            str_starts_with($rawPath, '/storage') ||
            str_starts_with($rawPath, '/favicon') ||
            str_starts_with($rawPath, '/themes/') ||
            str_starts_with($rawPath, '/theme/')
        );
    }

    private function isWrappedOrExternalClient(string $line, string $matchedString): bool
    {
        $offset = 0;
        while (($pos = strpos($line, $matchedString, $offset)) !== false) {
            $before = substr($line, 0, $pos);
            $offset = $pos + strlen($matchedString);

            if (preg_match('/(?:route|url|site_url|redirect_route|thread_url)\s*\(\s*$/', $before)) {
                return true;
            }
            if (preg_match('/(?:indexUrl|rtrim\(\$this->baseUrl|preg_match|preg_replace|preg_split)\s*\(?.*$/', $before)) {
                return true;
            }
            if (preg_match('/(?:dirname|__DIR__|is_dir|is_file|file_exists|file_get_contents|file_put_contents|mkdir|unlink)\s*\([^)]*$/', $before)) {
                return true;
            }
        }
        return false;
    }

    private function matchRoutePath(string $rawPath): ?array
    {
        // Strip query string and fragment
        $clean = explode('?', explode('#', $rawPath)[0])[0];
        $clean = rtrim($clean, '/');
        if ($clean === '') {
            $clean = '/';
        }

        // Exact match
        if (isset($this->exactRoutes[$clean])) {
            return $this->exactRoutes[$clean];
        }

        // Normalized match with variable placeholders
        $norm = preg_replace('/\{\$[a-zA-Z0-9_>$-]+\}|\$[a-zA-Z0-9_]+/', '__PARAM__', $clean);
        if (isset($this->exactRoutes[$norm])) {
            return $this->exactRoutes[$norm];
        }

        // Dynamic regex match
        foreach ($this->dynamicRoutes as $d) {
            if (preg_match($d['regex'], $clean) || preg_match($d['regex'], $norm)) {
                return $d;
            }
        }

        return null;
    }

    private function applyFixes(): void
    {
        $byFile = [];
        foreach ($this->findings as $finding) {
            if (
                $finding['type'] === 'redundant_fallback' ||
                $finding['type'] === 'static_url_helper' ||
                $finding['type'] === 'dynamic_thread_url' ||
                $finding['type'] === 'dynamic_category_url' ||
                $finding['type'] === 'dynamic_user_url'
            ) {
                $byFile[$finding['file']][] = $finding;
            }
        }

        foreach ($byFile as $relFile => $items) {
            $fullPath = $this->rootDir . '/' . $relFile;
            $content = file_get_contents($fullPath);
            if ($content === false) {
                continue;
            }

            foreach ($items as $item) {
                $content = str_replace($item['original'], $item['suggested'], $content);
            }

            file_put_contents($fullPath, $content, LOCK_EX);
        }
    }

    private function renderConsole(): void
    {
        echo "\033[1;36m====================================================================\033[0m\n";
        echo "\033[1;36m       URL Localization & Comprehensive Hardcoded Audit Scanner     \033[0m\n";
        echo "\033[1;36m====================================================================\033[0m\n\n";

        echo "Indexed static routes:        \033[1;32m" . count($this->exactRoutes) . "\033[0m\n";
        echo "Indexed dynamic route patterns:\033[1;32m" . count($this->dynamicRoutes) . "\033[0m\n";
        echo "Inspected project files:      \033[1;33m{$this->inspectedFilesCount}\033[0m\n";
        echo "Total findings count:         \033[1;" . (empty($this->findings) ? "32m0" : "31m" . count($this->findings)) . "\033[0m\n\n";

        if (empty($this->findings)) {
            echo "\033[1;32m[OK] No hardcoded or unlocalized route structures found!\033[0m\n\n";
            return;
        }

        $appCount = 0;
        $testCount = 0;
        $groupStats = [];
        foreach ($this->findings as $f) {
            if ($f['is_test']) {
                $testCount++;
            } else {
                $appCount++;
            }

            $parts = explode('/', $f['file']);
            $top = $parts[0];
            if ($top === 'tests' && isset($parts[1])) {
                $top = 'tests/' . $parts[1];
            }
            $groupStats[$top] = ($groupStats[$top] ?? 0) + 1;
        }
        arsort($groupStats);

        echo "\033[1;37mDistribution Breakdown:\033[0m\n";
        echo "  \033[1;33mApplication Code:\033[0m  {$appCount} occurrences\n";
        echo "  \033[1;35mTest Suites:\033[0m       {$testCount} occurrences\n\n";

        echo "\033[1;37mTop Areas with Hardcoded URLs:\033[0m\n";
        foreach ($groupStats as $dir => $c) {
            $color = str_starts_with($dir, 'tests') ? "\033[0;35m" : "\033[0;33m";
            echo "  {$color}" . str_pad($dir, 28) . "\033[0m: \033[1;31m{$c}\033[0m occurrences\n";
        }
        echo "\n";

        $grouped = [];
        foreach ($this->findings as $f) {
            $grouped[$f['file']][] = $f;
        }

        foreach ($grouped as $file => $list) {
            $fileColor = str_starts_with($file, 'tests') ? "\033[1;35m" : "\033[1;34m";
            echo "{$fileColor}" . $file . "\033[0m (" . count($list) . " occurrences)\n";
            foreach ($list as $item) {
                $catColor = ($item['category'] === 'non_function') ? "\033[1;31m" : "\033[1;33m";
                echo "  Line \033[1;33m" . str_pad((string)$item['line'], 4) . "\033[0m ";
                echo "{$catColor}[{$item['scope']}:{$item['type']}]\033[0m ";
                echo "\033[0;31m" . $item['original'] . "\033[0m -> ";
                echo "\033[1;32m" . $item['suggested'] . "\033[0m\n";
                echo "    \033[0;37m" . $item['snippet'] . "\033[0m\n";
            }
            echo "\n";
        }

        if ($this->options['dry-run']) {
            echo "\033[1;35m[DRY-RUN] No files were modified on disk.\033[0m\n\n";
        } elseif ($this->options['fix']) {
            echo "\033[1;32m[APPLIED] Safe replacements applied to disk.\033[0m\n\n";
        } else {
            echo "\033[1;33mOptions:\033[0m\n";
            echo "  --fix              Apply automated replacements for function calls\n";
            echo "  --app-only         Inspect only application code (exclude tests)\n";
            echo "  --tests-only       Inspect only test code\n";
            echo "  --json             Output findings as machine-readable JSON\n\n";
        }
    }

    private function renderJson(): void
    {
        $appCount = 0;
        $testCount = 0;
        $byDir = [];
        foreach ($this->findings as $f) {
            if ($f['is_test']) {
                $testCount++;
            } else {
                $appCount++;
            }
            $parts = explode('/', $f['file']);
            $dir = $parts[0];
            if ($dir === 'tests' && isset($parts[1])) {
                $dir = 'tests/' . $parts[1];
            }
            $byDir[$dir] = ($byDir[$dir] ?? 0) + 1;
        }

        echo json_encode([
            'inspected_files' => $this->inspectedFilesCount,
            'indexed_exact_routes' => count($this->exactRoutes),
            'indexed_dynamic_routes' => count($this->dynamicRoutes),
            'findings_count' => count($this->findings),
            'app_findings_count' => $appCount,
            'test_findings_count' => $testCount,
            'by_directory' => $byDir,
            'findings' => $this->findings,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $opts = getopt('', [
        'scan',
        'fix',
        'dry-run',
        'json',
        'path::',
        'non-function-only',
        'web-only',
        'exclude-tests',
        'tests-only',
        'app-only',
    ]);

    $rootDir = dirname(__DIR__);
    $options = [
        'scan' => isset($opts['scan']) || (!isset($opts['fix']) && !isset($opts['dry-run'])),
        'fix' => isset($opts['fix']),
        'dry-run' => isset($opts['dry-run']),
        'json' => isset($opts['json']),
        'path' => $opts['path'] ?? '',
        'non-function-only' => isset($opts['non-function-only']),
        'web-only' => isset($opts['web-only']),
        'exclude-tests' => isset($opts['exclude-tests']),
        'tests-only' => isset($opts['tests-only']),
        'app-only' => isset($opts['app-only']),
    ];

    $scanner = new UrlLocalizationScanner($rootDir, $options);
    $exitCode = $scanner->run();
    exit($exitCode);
}
