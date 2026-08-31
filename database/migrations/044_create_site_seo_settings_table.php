<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'site_seo_settings', function (Blueprint $table) {
            $table->id();
            $table->string('page_identifier', 100)->unique();
            $table->string('meta_title', 255)->nullable();
            $table->text('meta_description')->nullable();
            $table->string('meta_keywords', 500)->nullable();
            $table->string('og_title', 255)->nullable();
            $table->text('og_description')->nullable();
            $table->string('og_image', 500)->nullable();
            $table->string('og_type', 100)->default('website');
            $table->string('twitter_card', 50)->default('summary_large_image');
            $table->string('canonical_url', 500)->nullable();
            $table->string('robots', 100)->default('index, follow');
            $table->text('structured_data')->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
            $table->index(['page_identifier'], 'idx_site_seo_page');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'site_seo_settings');
    }
};
