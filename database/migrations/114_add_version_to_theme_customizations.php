<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if (!$this->hasColumn($pdo, 'theme_customizations', 'version')) {
            $this->addColumn($pdo, 'theme_customizations', 'version', 'INT NOT NULL DEFAULT 1');
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasColumn($pdo, 'theme_customizations', 'version')) {
            $this->dropColumn($pdo, 'theme_customizations', 'version');
        }
    }
};
