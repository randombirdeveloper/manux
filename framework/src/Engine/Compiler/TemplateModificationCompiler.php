<?php

declare(strict_types=1);

namespace Framework\Engine\Compiler;

use InvalidArgumentException;

final class TemplateModificationCompiler
{
    public const ACTION_STR_REPLACE = 'str_replace';
    public const ACTION_PREG_REPLACE = 'preg_replace';
    public const ACTION_INSERT_BEFORE = 'insert_before';
    public const ACTION_INSERT_AFTER = 'insert_after';

    public const VALID_ACTIONS = [
        self::ACTION_STR_REPLACE,
        self::ACTION_PREG_REPLACE,
        self::ACTION_INSERT_BEFORE,
        self::ACTION_INSERT_AFTER,
    ];

    private array $modifications = [];
    private array $executionReports = [];

    public function register(
        string $extensionId,
        string $key,
        string $template,
        string $action,
        string $find,
        string $replace,
        int $priority = 10,
        bool $enabled = true
    ): void {
        $normAction = strtolower(trim($action));
        if (!in_array($normAction, self::VALID_ACTIONS, true)) {
            throw new InvalidArgumentException("Invalid template modification action: {$action}");
        }

        if ($find === '') {
            throw new InvalidArgumentException('Template modification find pattern cannot be empty.');
        }

        $normTemplate = trim($template, '/ ');
        $this->modifications[$normTemplate][$extensionId . ':' . $key] = [
            'extension_id' => $extensionId,
            'key' => $key,
            'template' => $normTemplate,
            'action' => $normAction,
            'find' => $find,
            'replace' => $replace,
            'priority' => $priority,
            'enabled' => $enabled,
        ];
    }

    public function registerFromManifest(string $extensionId, array $modifications): void
    {
        foreach ($modifications as $idx => $mod) {
            if (!is_array($mod)) {
                continue;
            }
            $key = (string)($mod['key'] ?? ('mod_' . $idx));
            $template = (string)($mod['template'] ?? '');
            $action = (string)($mod['action'] ?? self::ACTION_STR_REPLACE);
            $find = (string)($mod['find'] ?? '');
            $replace = (string)($mod['replace'] ?? '');
            $priority = (int)($mod['priority'] ?? 10);
            $enabled = (bool)($mod['enabled'] ?? true);

            if ($template === '' || $find === '') {
                continue;
            }

            $this->register($extensionId, $key, $template, $action, $find, $replace, $priority, $enabled);
        }
    }

    public function apply(string $template, string $sourceContent): string
    {
        $normTemplate = trim($template, '/ ');
        $mods = array_values($this->modifications[$normTemplate] ?? []);
        if (empty($mods)) {
            $this->executionReports[$normTemplate] = [];
            return $sourceContent;
        }

        usort($mods, static function (array $a, array $b): int {
            $cmp = ((int)$a['priority']) <=> ((int)$b['priority']);
            if ($cmp !== 0) {
                return $cmp;
            }
            return strcmp($a['extension_id'] . ':' . $a['key'], $b['extension_id'] . ':' . $b['key']);
        });

        $compiled = $sourceContent;
        $reports = [];

        foreach ($mods as $mod) {
            if (empty($mod['enabled'])) {
                $reports[] = [
                    'extension_id' => $mod['extension_id'],
                    'key' => $mod['key'],
                    'applied' => false,
                    'matched_count' => 0,
                    'status' => 'disabled',
                ];
                continue;
            }

            $action = (string)$mod['action'];
            $find = (string)$mod['find'];
            $replace = (string)$mod['replace'];
            $count = 0;

            if ($action === self::ACTION_STR_REPLACE) {
                $compiled = str_replace($find, $replace, $compiled, $count);
            } elseif ($action === self::ACTION_INSERT_BEFORE) {
                $compiled = str_replace($find, $replace . $find, $compiled, $count);
            } elseif ($action === self::ACTION_INSERT_AFTER) {
                $compiled = str_replace($find, $find . $replace, $compiled, $count);
            } elseif ($action === self::ACTION_PREG_REPLACE) {
                $res = @preg_replace($find, $replace, $compiled, -1, $count);
                if (is_string($res)) {
                    $compiled = $res;
                } else {
                    $reports[] = [
                        'extension_id' => $mod['extension_id'],
                        'key' => $mod['key'],
                        'applied' => false,
                        'matched_count' => 0,
                        'status' => 'regex_error',
                    ];
                    continue;
                }
            }

            $reports[] = [
                'extension_id' => $mod['extension_id'],
                'key' => $mod['key'],
                'applied' => $count > 0,
                'matched_count' => $count,
                'status' => $count > 0 ? 'applied' : 'no_match',
            ];
        }

        $this->executionReports[$normTemplate] = $reports;

        return $compiled;
    }

    public function getExecutionReport(string $template): array
    {
        $normTemplate = trim($template, '/ ');
        return $this->executionReports[$normTemplate] ?? [];
    }

    public function getAllModifications(): array
    {
        return $this->modifications;
    }

    public function getCompiledHash(string $template): string
    {
        $normTemplate = trim($template, '/ ');
        $mods = array_values($this->modifications[$normTemplate] ?? []);
        if (empty($mods)) {
            return hash('sha256', $normTemplate . ':clean');
        }
        return hash('sha256', $normTemplate . ':' . (json_encode($mods) ?: ''));
    }

    public function testModification(string $sourceContent, string $action, string $find, string $replace): array
    {
        $normAction = strtolower(trim($action));
        if (!in_array($normAction, self::VALID_ACTIONS, true) || $find === '') {
            return [
                'preview' => $sourceContent,
                'matched_count' => 0,
                'status' => 'invalid_rule',
                'changed_lines' => 0,
            ];
        }

        $preview = $sourceContent;
        $count = 0;
        $status = 'no_match';

        if ($normAction === self::ACTION_STR_REPLACE) {
            $preview = str_replace($find, $replace, $sourceContent, $count);
            $status = $count > 0 ? 'applied' : 'no_match';
        } elseif ($normAction === self::ACTION_INSERT_BEFORE) {
            $preview = str_replace($find, $replace . $find, $sourceContent, $count);
            $status = $count > 0 ? 'applied' : 'no_match';
        } elseif ($normAction === self::ACTION_INSERT_AFTER) {
            $preview = str_replace($find, $find . $replace, $sourceContent, $count);
            $status = $count > 0 ? 'applied' : 'no_match';
        } elseif ($normAction === self::ACTION_PREG_REPLACE) {
            $res = @preg_replace($find, $replace, $sourceContent, -1, $count);
            if (is_string($res)) {
                $preview = $res;
                $status = $count > 0 ? 'applied' : 'no_match';
            } else {
                $status = 'regex_error';
            }
        }

        $origLines = explode("\n", $sourceContent);
        $newLines = explode("\n", $preview);
        $changedLines = count(array_diff($newLines, $origLines)) + count(array_diff($origLines, $newLines));

        return [
            'preview' => $preview,
            'matched_count' => $count,
            'status' => $status,
            'changed_lines' => $changedLines,
        ];
    }
}
