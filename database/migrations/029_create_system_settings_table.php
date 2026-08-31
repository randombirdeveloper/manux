<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'system_settings', function (Blueprint $table) {
            $table->string('key_name', 64)->primary();
            $table->text('value_text');
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'system_settings');
    }
};
