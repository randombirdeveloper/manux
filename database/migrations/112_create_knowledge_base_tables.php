<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'knowledge_guides', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('category_id');
            $table->integer('author_id');
            $table->integer('source_thread_id')->nullable();
            $table->integer('source_post_id')->nullable();
            $table->string('content_locale', 16)->default('tr');
            $table->integer('current_published_revision_id')->nullable();
            $table->string('status', 32)->default('draft');
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->index(['tenant_id', 'status'], 'idx_guides_tenant_status');
            $table->index(['source_thread_id', 'source_post_id'], 'idx_guides_source');
        });

        $this->createTable($pdo, 'knowledge_guide_revisions', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('guide_id');
            $table->integer('revision_number')->default(1);
            $table->string('title', 255);
            $table->string('slug', 255);
            $table->text('summary');
            $table->text('body');
            $table->integer('author_id');
            $table->integer('reviewed_by')->nullable();
            $table->text('review_notes')->nullable();
            $table->string('status', 32)->default('draft');
            $table->dateTime('published_at')->nullable();
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->index(['guide_id', 'revision_number'], 'idx_guide_revisions_num');
            $table->index(['tenant_id', 'slug'], 'idx_guide_revisions_slug');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'knowledge_guide_revisions');
        $this->dropTableIfExists($pdo, 'knowledge_guides');
    }
};
