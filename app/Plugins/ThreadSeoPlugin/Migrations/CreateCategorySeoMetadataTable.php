<?php

declare(strict_types=1);

namespace App\Plugins\ThreadSeoPlugin\Migrations;

use App\Database\Migration;
use App\Database\Schema\Blueprint;

class CreateCategorySeoMetadataTable extends Migration
{
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'category_seo_metadata', function (Blueprint $table) {
            $table->id();
            $table->integer('category_id')->unique();
            $table->string('meta_title', 255)->nullable();
            $table->text('meta_description')->nullable();
            $table->string('meta_keywords', 500)->nullable();
            $table->string('canonical_url', 500)->nullable();
            $table->string('og_image', 500)->nullable();
            $table->string('robots_control', 50)->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
            $table->index(['category_id'], 'idx_cat_seo_cat_id');
            $table->foreign('category_id')->references('id')->on('categories')->onDelete('cascade');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'category_seo_metadata');
    }
}
