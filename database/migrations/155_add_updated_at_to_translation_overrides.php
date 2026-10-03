<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if ($this->hasTable($pdo, 'translation_overrides')) {
            if (!$this->hasColumn($pdo, 'translation_overrides', 'updated_at')) {
                $this->addColumn($pdo, 'translation_overrides', 'updated_at', 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP');
            }
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasTable($pdo, 'translation_overrides')) {
            if ($this->hasColumn($pdo, 'translation_overrides', 'updated_at')) {
                $this->dropColumn($pdo, 'translation_overrides', 'updated_at');
            }
        }
    }
};
