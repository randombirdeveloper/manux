<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'user_theme_preferences', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id');
            $table->string('tenant_id', 64)->default('default');
            $table->string('theme_name', 64)->default('default');
            $table->text('preferences');
            $table->integer('version')->default(1);
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['user_id', 'tenant_id', 'theme_name']);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'user_theme_preferences');
    }
};
