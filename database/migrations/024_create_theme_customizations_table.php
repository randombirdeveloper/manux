<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'theme_customizations', function (Blueprint $table) {
            $table->id();
            $table->string('theme_name', 64);
            $table->string('section', 64);
            $table->string('key_name', 64);
            $table->text('value_text');
            $table->string('tenant_id', 64)->default('default');
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['theme_name', 'section', 'key_name', 'tenant_id']);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'theme_customizations');
    }
};
