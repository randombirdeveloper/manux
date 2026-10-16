<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\ThemeSelectionRepositoryInterface;
use PDO;

final class DatabaseExtensionSelectionRepository implements ThemeSelectionRepositoryInterface
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function selectTheme(string $themeId, ?string $themeSlug = null): void
    {
        $now = date('Y-m-d H:i:s');
        $check = $this->pdo->prepare("SELECT COUNT(*) FROM extension_selections WHERE scope_key = 'global' AND selection_type = 'theme'");
        $check->execute();
        if ((int)$check->fetchColumn() === 0) {
            $ins = $this->pdo->prepare("INSERT INTO extension_selections (scope_key, selection_type, extension_id, updated_at) VALUES ('global', 'theme', :id, :now)");
            $ins->execute([':id' => $themeId, ':now' => $now]);
        } else {
            $upd = $this->pdo->prepare("UPDATE extension_selections SET extension_id = :id, updated_at = :now WHERE scope_key = 'global' AND selection_type = 'theme'");
            $upd->execute([':id' => $themeId, ':now' => $now]);
        }

        $updSetting = $this->pdo->prepare("UPDATE settings SET value = :id WHERE `key` = 'active_theme' OR `key` = 'theme'");
        $updSetting->execute([':id' => $themeSlug ?? $themeId]);
    }
}
