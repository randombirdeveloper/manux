<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'tenants', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 80);
            $table->string('name', 150);
            $table->string('status', 30)->default('active');
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
            $table->unique(['slug'], 'idx_tenants_slug');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'tenants');
    }
};
