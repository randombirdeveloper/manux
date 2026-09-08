<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if (!$this->hasColumn($pdo, 'page_layouts', 'theme')) {
            $this->addColumn($pdo, 'page_layouts', 'theme', "VARCHAR(64) NOT NULL DEFAULT 'default'");
        }
        if (!$this->hasColumn($pdo, 'page_layouts', 'page_type')) {
            $this->addColumn($pdo, 'page_layouts', 'page_type', "VARCHAR(64) NOT NULL DEFAULT 'home'");
        }
        if (!$this->hasColumn($pdo, 'page_layouts', 'schema_version')) {
            $this->addColumn($pdo, 'page_layouts', 'schema_version', 'INT NOT NULL DEFAULT 2');
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasColumn($pdo, 'page_layouts', 'schema_version')) {
            $this->dropColumn($pdo, 'page_layouts', 'schema_version');
        }
        if ($this->hasColumn($pdo, 'page_layouts', 'page_type')) {
            $this->dropColumn($pdo, 'page_layouts', 'page_type');
        }
        if ($this->hasColumn($pdo, 'page_layouts', 'theme')) {
            $this->dropColumn($pdo, 'page_layouts', 'theme');
        }
    }
};
