<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'localization_policies', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('revision')->default(1);
            $table->integer('schema_version')->default(1);
            $table->string('url_behavior_version', 32)->default('legacy');
            $table->string('url_mode', 32)->default('follow_interface');
            $table->string('url_fixed_locale', 16)->default('en');
            $table->string('url_prefix_mode', 32)->default('all');
            $table->string('url_default_locale', 16)->default('tr');
            $table->string('url_catalog_revision', 64)->default('v1');
            $table->string('date_behavior_version', 32)->default('legacy');
            $table->string('date_mode', 32)->default('interface');
            $table->string('date_fixed_locale', 16)->default('en-GB');
            $table->text('date_locale_map')->nullable();
            $table->string('date_style', 32)->default('long');
            $table->string('date_numeric_pattern', 32)->default('YYYY-MM-DD');
            $table->string('date_hour_cycle', 16)->default('locale');
            $table->boolean('date_show_seconds')->default(0);
            $table->boolean('date_english_ordinal')->default(0);
            $table->string('date_timezone', 64)->default('UTC');
            $table->string('date_relative_window', 32)->default('off');
            $table->boolean('admin_inherit_date')->default(1);
            $table->text('admin_date_profile')->nullable();
            $table->integer('updated_by')->nullable();
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['tenant_id']);
        });

        $this->createTable($pdo, 'route_aliases', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->string('http_method', 16)->default('GET');
            $table->string('source_path_pattern', 255);
            $table->string('target_route_name', 128);
            $table->string('source_locale', 16)->nullable();
            $table->integer('created_revision')->default(1);
            $table->boolean('is_active')->default(1);
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->index(['tenant_id', 'is_active', 'http_method']);
            $table->index(['source_path_pattern']);
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'route_aliases');
        $this->dropTableIfExists($pdo, 'localization_policies');
    }
};
