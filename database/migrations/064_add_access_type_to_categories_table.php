<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->addColumn($pdo, 'categories', 'access_type', 'VARCHAR(20) DEFAULT "whitelist"');
    }

    public function down(object $pdo): void
    {
        $this->dropColumn($pdo, 'categories', 'access_type');
    }
};
