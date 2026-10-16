<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class () extends Migration {
    public function up(object $pdo): void
    {
        if (!$this->hasTable($pdo, 'extension_selections')) {
            $this->createTable($pdo, 'extension_selections', function (Blueprint $table): void {
                $table->string('scope_key', 191);
                $table->string('selection_type', 64);
                $table->string('extension_id', 191);
                $table->dateTime('updated_at');
                $table->primary(['scope_key', 'selection_type']);
                $table->index('extension_id', 'idx_ext_selections_ext_id');
            });
        }

        $now = date('Y-m-d H:i:s');
        $idMap = [
            'episode-discussion' => 'episode_discussion',
            'media-library' => 'media_library',
            'mail-tester' => 'mail_tester',
            'two-factor-auth' => 'two_factor_auth',
            'scene-finder' => 'scene_finder',
            'media-discovery' => 'media_discovery',
            'lore-archive' => 'lore_archive',
        ];

        if ($this->hasTable($pdo, 'extension_states')) {
            foreach ($idMap as $oldId => $newId) {
                try {
                    $checkStmt = $pdo->prepare('SELECT COUNT(*) FROM extension_states WHERE extension_id = :new_id');
                    $checkStmt->execute([':new_id' => $newId]);
                    $exists = (int)$checkStmt->fetchColumn() > 0;

                    if (!$exists) {
                        $updateStmt = $pdo->prepare('UPDATE extension_states SET extension_id = :new_id WHERE extension_id = :old_id');
                        $updateStmt->execute([':new_id' => $newId, ':old_id' => $oldId]);
                    } else {
                        $deleteStmt = $pdo->prepare('DELETE FROM extension_states WHERE extension_id = :old_id');
                        $deleteStmt->execute([':old_id' => $oldId]);
                    }
                } catch (\Throwable) {
                }
            }
        }

        if ($this->hasTable($pdo, 'settings')) {
            try {
                $stmt = $pdo->prepare("SELECT value FROM settings WHERE `key` = 'disabled_plugins' LIMIT 1");
                $stmt->execute();
                $val = $stmt->fetchColumn();
                if ($val !== false && is_string($val)) {
                    $disabled = json_decode($val, true);
                    if (is_array($disabled)) {
                        foreach ($disabled as $pluginId) {
                            $mappedId = $idMap[$pluginId] ?? str_replace('-', '_', strtolower((string)$pluginId));
                            try {
                                $upsert = $pdo->prepare('SELECT COUNT(*) FROM extension_states WHERE scope_key = :scope AND extension_id = :ext_id');
                                $upsert->execute([':scope' => 'global', ':ext_id' => $mappedId]);
                                if ((int)$upsert->fetchColumn() === 0) {
                                    $ins = $pdo->prepare('INSERT INTO extension_states (scope_key, extension_id, enabled, updated_at) VALUES (:scope, :ext_id, 0, :now)');
                                    $ins->execute([':scope' => 'global', ':ext_id' => $mappedId, ':now' => $now]);
                                } else {
                                    $upd = $pdo->prepare('UPDATE extension_states SET enabled = 0, updated_at = :now WHERE scope_key = :scope AND extension_id = :ext_id');
                                    $upd->execute([':now' => $now, ':scope' => 'global', ':ext_id' => $mappedId]);
                                }
                            } catch (\Throwable) {
                            }
                        }
                    }
                }

                $themeStmt = $pdo->prepare("SELECT value FROM settings WHERE `key` = 'active_theme' OR `key` = 'theme' ORDER BY `key` ASC LIMIT 1");
                $themeStmt->execute();
                $themeVal = $themeStmt->fetchColumn();
                $selectedTheme = ($themeVal !== false && is_string($themeVal) && trim($themeVal) !== '') ? trim($themeVal) : 'default';

                $selCheck = $pdo->prepare('SELECT COUNT(*) FROM extension_selections WHERE scope_key = :scope AND selection_type = :type');
                $selCheck->execute([':scope' => 'global', ':type' => 'theme']);
                if ((int)$selCheck->fetchColumn() === 0) {
                    $insTheme = $pdo->prepare('INSERT INTO extension_selections (scope_key, selection_type, extension_id, updated_at) VALUES (:scope, :type, :ext_id, :now)');
                    $insTheme->execute([':scope' => 'global', ':type' => 'theme', ':ext_id' => $selectedTheme, ':now' => $now]);
                }
            } catch (\Throwable) {
            }
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasTable($pdo, 'extension_selections')) {
            $this->dropTable($pdo, 'extension_selections');
        }
    }
};
