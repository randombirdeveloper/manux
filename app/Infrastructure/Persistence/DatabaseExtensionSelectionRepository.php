<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\ThemeSelectionRepositoryInterface;
use App\Database\Connection;
use App\Database\Query\QueryBuilder;
use PDO;

final class DatabaseExtensionSelectionRepository implements ThemeSelectionRepositoryInterface
{
    private Connection $connection;

    public function __construct(Connection|PDO $connectionOrPdo)
    {
        $this->connection = $connectionOrPdo instanceof Connection
            ? $connectionOrPdo
            : new Connection($connectionOrPdo);
    }

    public function selectTheme(string $themeId, ?string $themeSlug = null): void
    {
        $now = date('Y-m-d H:i:s');
        $existing = (new QueryBuilder($this->connection))
            ->table('extension_selections')
            ->where('scope_key', '=', 'global')
            ->where('selection_type', '=', 'theme')
            ->count();

        if ($existing === 0) {
            (new QueryBuilder($this->connection))
                ->table('extension_selections')
                ->insert([
                    'scope_key' => 'global',
                    'selection_type' => 'theme',
                    'extension_id' => $themeId,
                    'updated_at' => $now,
                ]);
        } else {
            (new QueryBuilder($this->connection))
                ->table('extension_selections')
                ->where('scope_key', '=', 'global')
                ->where('selection_type', '=', 'theme')
                ->update([
                    'extension_id' => $themeId,
                    'updated_at' => $now,
                ]);
        }

        try {
            (new QueryBuilder($this->connection))
                ->table('system_settings')
                ->whereIn('key_name', ['active_theme', 'theme'])
                ->update([
                    'value_text' => $themeSlug ?? $themeId,
                    'updated_at' => $now,
                ]);
        } catch (\Throwable $e) {
            unset($e);
        }

        try {
            (new QueryBuilder($this->connection))
                ->table('settings')
                ->whereIn('key', ['active_theme', 'theme'])
                ->update([
                    'value' => $themeSlug ?? $themeId,
                ]);
        } catch (\Throwable $e) {
            unset($e);
        }
    }

    public function getSelectedTheme(string $scopeKey = 'global'): ?string
    {
        try {
            $row = (new QueryBuilder($this->connection))
                ->table('extension_selections')
                ->select('extension_id')
                ->where('scope_key', '=', $scopeKey)
                ->where('selection_type', '=', 'theme')
                ->first();
            $extId = $row['extension_id'] ?? null;
            if (is_string($extId) && trim($extId) !== '') {
                return trim($extId);
            }
        } catch (\Throwable $e) {
            unset($e);
        }

        try {
            $row = (new QueryBuilder($this->connection))
                ->table('system_settings')
                ->select('value_text')
                ->whereIn('key_name', ['active_theme', 'theme'])
                ->whereNotNull('value_text')
                ->where('value_text', '!=', '')
                ->first();
            $sysVal = $row['value_text'] ?? null;
            if (is_string($sysVal) && trim($sysVal) !== '') {
                return trim($sysVal);
            }
        } catch (\Throwable $e) {
            unset($e);
        }

        try {
            $row = (new QueryBuilder($this->connection))
                ->table('settings')
                ->select('value')
                ->whereIn('key', ['active_theme', 'theme'])
                ->whereNotNull('value')
                ->where('value', '!=', '')
                ->first();
            $val = $row['value'] ?? null;
            if (is_string($val) && trim($val) !== '') {
                return trim($val);
            }
        } catch (\Throwable $e) {
            unset($e);
        }

        return null;
    }
}

