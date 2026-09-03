<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'two_factor_recovery_codes', function (Blueprint $table): void {
            $table->id();
            $table->integer('user_id');
            $table->string('code_hash', 255);
            $table->dateTime('used_at')->nullable();
            $table->dateTime('created_at');
            $table->index(['user_id', 'used_at'], 'idx_2fa_recovery_user');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'two_factor_recovery_codes');
    }
};
