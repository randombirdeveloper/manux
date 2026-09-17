<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->addColumn($pdo, 'users', 'avatar', "VARCHAR(500) NULL");
        $this->addColumn($pdo, 'users', 'cover_type', "VARCHAR(20) NOT NULL DEFAULT 'gradient'");
        $this->addColumn($pdo, 'users', 'cover_gradient', "VARCHAR(100) NOT NULL DEFAULT 'sunset_blaze'");
        $this->addColumn($pdo, 'users', 'cover_image', "VARCHAR(500) NULL");
    }

    public function down(object $pdo): void
    {
        $this->dropColumn($pdo, 'users', 'cover_image');
        $this->dropColumn($pdo, 'users', 'cover_gradient');
        $this->dropColumn($pdo, 'users', 'cover_type');
        $this->dropColumn($pdo, 'users', 'avatar');
    }
};
