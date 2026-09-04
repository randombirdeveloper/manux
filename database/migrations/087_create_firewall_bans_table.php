<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'firewall_bans', function (Blueprint $table): void {
            $table->id();
            $table->string('ip_address', 128);
            $table->string('reason', 255)->default('');
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'firewall_bans');
    }
};
