<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'page_layouts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 128);
            $table->string('slug', 128);
            $table->string('route_pattern', 255)->default('');
            $table->text('layout_data');
            $table->integer('is_active')->default(1);
            $table->string('tenant_id', 64)->default('default');
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['slug', 'tenant_id']);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'page_layouts');
    }
};
