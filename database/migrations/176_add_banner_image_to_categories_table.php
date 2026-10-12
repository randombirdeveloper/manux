<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if (!$this->hasColumn($pdo, 'categories', 'banner_image')) {
            $this->addColumn($pdo, 'categories', 'banner_image', 'VARCHAR(255) NULL');
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasColumn($pdo, 'categories', 'banner_image')) {
            $this->dropColumn($pdo, 'categories', 'banner_image');
        }
    }
};
