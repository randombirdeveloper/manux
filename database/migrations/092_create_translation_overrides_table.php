<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'translation_overrides', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->string('theme_name', 64)->default('default');
            $table->string('locale', 16)->default('en');
            $table->string('translation_key', 191);
            $table->text('value_text');
            $table->integer('created_by')->nullable();
            $table->integer('updated_by')->nullable();
            $table->integer('version')->default(1);
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['tenant_id', 'theme_name', 'locale', 'translation_key'], 'uq_trans_overrides_key');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'translation_overrides');
    }
};
