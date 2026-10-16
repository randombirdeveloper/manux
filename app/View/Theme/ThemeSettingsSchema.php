<?php

declare(strict_types=1);

namespace App\View\Theme;

use App\Exceptions\ValidationException;
use App\View\ThemeManager;
use InvalidArgumentException;

final class ThemeSettingsSchema
{
    public function __construct(private readonly ThemeManager $themeManager)
    {
    }

    public function schema(string $theme): array
    {
        $manifest = $this->themeManager->getThemeManifest($theme);
        if ($manifest === null || $manifest->settingsSchemaPath === null) {
            return ['type' => 'object', 'additionalProperties' => false, 'properties' => []];
        }
        $path = $manifest->basePath . DIRECTORY_SEPARATOR . $manifest->settingsSchemaPath;
        $schema = is_file($path) ? json_decode((string)file_get_contents($path), true) : null;
        if (!is_array($schema)) {
            return ['type' => 'object', 'additionalProperties' => false, 'properties' => []];
        }
        self::assertSchema($schema);
        return $schema;
    }

    public function defaults(string $theme): array
    {
        $defaults = [];
        foreach ((array)($this->schema($theme)['properties'] ?? []) as $name => $definition) {
            if (is_array($definition) && array_key_exists('default', $definition)) {
                $defaults[(string)$name] = $definition['default'];
            }
        }
        return $defaults;
    }

    public function validate(string $theme, array $payload): array
    {
        $properties = (array)($this->schema($theme)['properties'] ?? []);
        $clean = [];
        $errors = [];
        foreach ($payload as $name => $value) {
            if (!isset($properties[$name]) || !is_array($properties[$name])) {
                continue;
            }
            $definition = $properties[$name];
            [$normalized, $validType] = $this->normalizeValue($value, (string)($definition['type'] ?? 'string'));
            if (!$validType) {
                $errors[(string)$name] = [__('validation.in', ['field' => (string)$name])];
                continue;
            }
            if (isset($definition['enum']) && !in_array($normalized, (array)$definition['enum'], true)) {
                $errors[(string)$name] = [__('validation.in', ['field' => (string)$name])];
                continue;
            }
            if (is_string($normalized) && isset($definition['pattern']) && preg_match(self::compilePattern((string)$definition['pattern']), $normalized) !== 1) {
                $errors[(string)$name] = [__('validation.regex', ['field' => (string)$name])];
                continue;
            }
            if (is_numeric($normalized) && isset($definition['minimum']) && (float)$normalized < (float)$definition['minimum']) {
                $errors[(string)$name] = [__('validation.min', ['field' => (string)$name, 'min' => (string)$definition['minimum']])];
                continue;
            }
            if (is_numeric($normalized) && isset($definition['maximum']) && (float)$normalized > (float)$definition['maximum']) {
                $errors[(string)$name] = [__('validation.max', ['field' => (string)$name, 'max' => (string)$definition['maximum']])];
                continue;
            }
            $clean[(string)$name] = $normalized;
        }
        if ($errors !== []) {
            throw new ValidationException($errors);
        }
        return $clean;
    }

    public static function assertSchema(array $schema): void
    {
        if (($schema['type'] ?? null) !== 'object' || ($schema['additionalProperties'] ?? null) !== false || !is_array($schema['properties'] ?? null)) {
            throw new InvalidArgumentException(__('theme.v5.settings_schema_invalid'));
        }
        foreach ($schema['properties'] as $name => $definition) {
            $type = is_array($definition) ? (string)($definition['type'] ?? '') : '';
            if (preg_match('/^[a-zA-Z][a-zA-Z0-9_-]*$/', (string)$name) !== 1 || !in_array($type, ['string', 'number', 'integer', 'boolean', 'array', 'object'], true)) {
                throw new InvalidArgumentException(__('theme.v5.settings_schema_invalid'));
            }
            if (isset($definition['enum']) && (!is_array($definition['enum']) || $definition['enum'] === [])) {
                throw new InvalidArgumentException(__('theme.v5.settings_schema_invalid'));
            }
            if (array_key_exists('default', $definition) && !self::valueMatchesType($definition['default'], $type)) {
                throw new InvalidArgumentException(__('theme.v5.settings_schema_invalid'));
            }
            if (isset($definition['enum']) && array_key_exists('default', $definition) && !in_array($definition['default'], $definition['enum'], true)) {
                throw new InvalidArgumentException(__('theme.v5.settings_schema_invalid'));
            }
            if (isset($definition['pattern']) && @preg_match(self::compilePattern((string)$definition['pattern']), '') === false) {
                throw new InvalidArgumentException(__('theme.v5.settings_schema_invalid'));
            }
        }
    }

    private function normalizeValue(mixed $value, string $type): array
    {
        return match ($type) {
            'string' => [is_scalar($value) ? (string)$value : $value, is_scalar($value)],
            'number' => [is_numeric($value) ? (float)$value : $value, is_numeric($value)],
            'integer' => [filter_var($value, FILTER_VALIDATE_INT) !== false ? (int)$value : $value, filter_var($value, FILTER_VALIDATE_INT) !== false],
            'boolean' => $this->normalizeBoolean($value),
            'array' => $this->normalizeCollection($value, true),
            'object' => $this->normalizeCollection($value, false),
            default => [$value, false],
        };
    }

    private function normalizeBoolean(mixed $value): array
    {
        if (is_bool($value)) {
            return [$value, true];
        }
        if (in_array($value, ['1', 1, 'true', 'on'], true)) {
            return [true, true];
        }
        if (in_array($value, ['0', 0, 'false', 'off'], true)) {
            return [false, true];
        }
        return [$value, false];
    }

    private function normalizeCollection(mixed $value, bool $list): array
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                $value = $decoded;
            }
        }
        $valid = is_array($value) && ($value === [] || array_is_list($value) === $list);
        return [$value, $valid];
    }

    private static function compilePattern(string $pattern): string
    {
        return '~' . str_replace('~', '\\~', $pattern) . '~u';
    }

    private static function valueMatchesType(mixed $value, string $type): bool
    {
        return match ($type) {
            'string' => is_string($value),
            'number' => is_int($value) || is_float($value),
            'integer' => is_int($value),
            'boolean' => is_bool($value),
            'array' => is_array($value) && array_is_list($value),
            'object' => is_array($value) && ($value === [] || !array_is_list($value)),
            default => false,
        };
    }
}
