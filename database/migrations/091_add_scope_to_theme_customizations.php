<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if (!$this->hasColumn($pdo, 'theme_customizations', 'scope')) {
            $this->addColumn($pdo, 'theme_customizations', 'scope', "VARCHAR(32) NOT NULL DEFAULT 'tokens'");
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasColumn($pdo, 'theme_customizations', 'scope')) {
            $this->dropColumn($pdo, 'theme_customizations', 'scope');
        }
    }
};
