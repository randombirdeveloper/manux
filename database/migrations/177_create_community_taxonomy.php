<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'category_sections', function (Blueprint $table): void {
            $table->id();
            $table->string('stable_key', 100)->unique();
            $table->text('name');
            $table->text('description')->nullable();
            $table->integer('order_position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
            $table->index(['order_position'], 'idx_category_sections_order');
        });

        $this->createTable($pdo, 'category_translations', function (Blueprint $table): void {
            $table->id();
            $table->integer('category_id');
            $table->string('locale', 16);
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->string('slug', 180);
            $table->string('seo_title', 180)->nullable();
            $table->text('seo_description')->nullable();
            $table->string('image_alt', 255)->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
            $table->unique(['category_id', 'locale'], 'uniq_category_translation_locale');
            $table->unique(['locale', 'slug'], 'uniq_category_translation_slug');
            $table->index(['category_id'], 'idx_category_translations_category');
        });

        $this->addColumn($pdo, 'categories', 'stable_key', 'VARCHAR(150) NULL');
        $this->addColumn($pdo, 'categories', 'section_key', 'VARCHAR(100) NULL');
        $this->addColumn($pdo, 'categories', 'allowed_content_types', 'VARCHAR(100) NOT NULL DEFAULT \'forum,blog,list\'');
        $this->addColumn($pdo, 'categories', 'image_alt', 'TEXT NULL');
        $this->addColumn($pdo, 'categories', 'is_adult', 'TINYINT(1) NOT NULL DEFAULT 0');
        $this->addUniqueIndex($pdo, 'categories', 'uniq_categories_stable_key', ['stable_key']);
        $this->addIndex($pdo, 'categories', 'idx_categories_section_order', ['section_key', 'order_position']);
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'category_translations');
        $this->dropIndex($pdo, 'categories', 'idx_categories_section_order');
        $this->dropIndex($pdo, 'categories', 'uniq_categories_stable_key');
        $this->dropColumn($pdo, 'categories', 'is_adult');
        $this->dropColumn($pdo, 'categories', 'image_alt');
        $this->dropColumn($pdo, 'categories', 'allowed_content_types');
        $this->dropColumn($pdo, 'categories', 'section_key');
        $this->dropColumn($pdo, 'categories', 'stable_key');
        $this->dropTableIfExists($pdo, 'category_sections');
    }
};
