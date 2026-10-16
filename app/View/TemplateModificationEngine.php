<?php

declare(strict_types=1);

namespace App\View;

use App\Core\SingletonTrait;
use App\View\Theme\ThemeHookEngine;
use Framework\Engine\Compiler\TemplateModificationCompiler;
use InvalidArgumentException;

final class TemplateModificationEngine
{
    use SingletonTrait;

    public const ACTION_STR_REPLACE = 'str_replace';
    public const ACTION_PREPEND = 'prepend';
    public const ACTION_APPEND = 'append';
    public const ACTION_REGEX_REPLACE = 'regex_replace';

    private array $modifications = [];
    private array $executionReports = [];
    private ?TemplateModificationCompiler $compiler = null;

    public function setCompiler(?TemplateModificationCompiler $compiler): void
    {
        $this->compiler = $compiler;
    }

    public function getCompiler(): ?TemplateModificationCompiler
    {
        return $this->compiler;
    }

    public function addModification(
        string $template,
        string $modificationId,
        string $action,
        string $search,
        string $replace,
        int $priority = 10,
        bool $enabled = true
    ): void {
        $normTemplate = $this->normalizeTemplateKey($template);
        if (!in_array($action, [
            self::ACTION_STR_REPLACE,
            self::ACTION_PREPEND,
            self::ACTION_APPEND,
            self::ACTION_REGEX_REPLACE,
        ], true)) {
            throw new InvalidArgumentException("Unsupported template modification action: {$action}");
        }

        $this->modifications[$normTemplate][$modificationId] = [
            'id' => $modificationId,
            'template' => $normTemplate,
            'action' => $action,
            'search' => $search,
            'replace' => $replace,
            'priority' => $priority,
            'enabled' => $enabled,
        ];
    }

    public function removeModification(string $template, string $modificationId): void
    {
        $normTemplate = $this->normalizeTemplateKey($template);
        unset($this->modifications[$normTemplate][$modificationId]);
    }

    public function setModificationEnabled(string $template, string $modificationId, bool $enabled): void
    {
        $normTemplate = $this->normalizeTemplateKey($template);
        if (isset($this->modifications[$normTemplate][$modificationId])) {
            $this->modifications[$normTemplate][$modificationId]['enabled'] = $enabled;
        }
    }

    public function getModifications(?string $template = null): array
    {
        if ($template === null) {
            return $this->modifications;
        }
        $normTemplate = $this->normalizeTemplateKey($template);
        return array_values($this->modifications[$normTemplate] ?? []);
    }

    public function apply(string $template, string $html): string
    {
        if ($html === '') {
            return $html;
        }

        $normTemplate = $this->normalizeTemplateKey($template);
        $result = $html;
        $reports = [];

        if ($this->compiler !== null) {
            $result = $this->compiler->apply($normTemplate, $result);
            $reports = $this->compiler->getExecutionReport($normTemplate);
        }

        if (empty($this->modifications)) {
            $this->executionReports[$normTemplate] = $reports;
            return $result;
        }

        $rules = array_merge(
            array_values($this->modifications['*'] ?? []),
            array_values($this->modifications[$normTemplate] ?? [])
        );

        if (empty($rules)) {
            $this->executionReports[$normTemplate] = $reports;
            return $result;
        }

        usort($rules, static fn (array $a, array $b): int => ((int)$a['priority']) <=> ((int)$b['priority']));

        foreach ($rules as $rule) {
            if (empty($rule['enabled'])) {
                $reports[] = ['id' => $rule['id'], 'applied' => false, 'matched_count' => 0, 'status' => 'disabled'];
                continue;
            }
            $action = (string)$rule['action'];
            $search = (string)$rule['search'];
            $replace = (string)$rule['replace'];
            $count = 0;

            if ($action === self::ACTION_PREPEND) {
                if ($search !== '' && str_contains($result, $search)) {
                    $result = str_replace($search, $replace . $search, $result, $count);
                } else {
                    $result = $replace . $result;
                    $count = 1;
                }
            } elseif ($action === self::ACTION_APPEND) {
                if ($search !== '' && str_contains($result, $search)) {
                    $result = str_replace($search, $search . $replace, $result, $count);
                } else {
                    $result = $result . $replace;
                    $count = 1;
                }
            } elseif ($action === self::ACTION_STR_REPLACE) {
                if ($search !== '') {
                    $result = str_replace($search, $replace, $result, $count);
                }
            } elseif ($action === self::ACTION_REGEX_REPLACE) {
                if ($search !== '') {
                    $replaced = @preg_replace($search, $replace, $result, -1, $count);
                    if (is_string($replaced)) {
                        $result = $replaced;
                    }
                }
            }
            $reports[] = [
                'id' => $rule['id'],
                'applied' => $count > 0,
                'matched_count' => $count,
                'status' => $count > 0 ? 'applied' : 'no_match',
            ];
        }

        $this->executionReports[$normTemplate] = $reports;
        return $result;
    }

    public function getExecutionReport(?string $template = null): array
    {
        if ($template === null) {
            return $this->executionReports;
        }
        $normTemplate = $this->normalizeTemplateKey($template);
        return $this->executionReports[$normTemplate] ?? [];
    }

    public function previewModification(string $source, string $action, string $search, string $replace): array
    {
        $compiler = $this->compiler ?? new TemplateModificationCompiler();
        $mappedAction = match ($action) {
            self::ACTION_PREPEND => TemplateModificationCompiler::ACTION_INSERT_BEFORE,
            self::ACTION_APPEND => TemplateModificationCompiler::ACTION_INSERT_AFTER,
            self::ACTION_REGEX_REPLACE => TemplateModificationCompiler::ACTION_PREG_REPLACE,
            default => TemplateModificationCompiler::ACTION_STR_REPLACE,
        };
        return $compiler->testModification($source, $mappedAction, $search, $replace);
    }

    public function addHook(string $hookName, callable $callback, int $priority = 10): void
    {
        ThemeHookEngine::getInstance()->addHook($hookName, $callback, $priority);
    }

    public function renderHook(string $hookName, mixed $args = []): string
    {
        return ThemeHookEngine::getInstance()->renderHook($hookName, $args);
    }

    public function clear(): void
    {
        $this->modifications = [];
        $this->executionReports = [];
    }

    private function normalizeTemplateKey(string $template): string
    {
        $trimmed = trim($template);
        if ($trimmed === '' || $trimmed === '*') {
            return '*';
        }
        $clean = ltrim(str_replace('\\', '/', $trimmed), '/');
        return (string)preg_replace('/\.(twig|php)$/i', '', $clean);
    }
}
