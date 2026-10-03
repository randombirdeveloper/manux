<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'lore_nodes', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->string('slug', 128);
            $table->string('title', 255);
            $table->string('node_type', 64)->default('concept');
            $table->text('summary')->nullable();
            $table->text('content_body')->nullable();
            $table->integer('anime_id')->nullable();
            $table->integer('creator_id');
            $table->integer('version')->default(1);
            $table->integer('is_locked')->default(0);
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['tenant_id', 'slug'], 'uq_lore_slug');
            $table->index(['tenant_id', 'node_type'], 'idx_lore_node_type');
            $table->index(['tenant_id', 'anime_id'], 'idx_lore_anime_id');
        });

        $this->createTable($pdo, 'lore_relations', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('source_node_id');
            $table->integer('target_node_id');
            $table->string('relation_type', 64);
            $table->text('metadata_json')->nullable();
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['tenant_id', 'source_node_id', 'target_node_id', 'relation_type'], 'uq_lore_rel');
            $table->index(['tenant_id', 'target_node_id'], 'idx_lore_target_node');
        });

        $this->createTable($pdo, 'lore_node_revisions', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('node_id');
            $table->integer('user_id');
            $table->string('title', 255);
            $table->text('content_body')->nullable();
            $table->string('change_summary', 255)->nullable();
            $table->integer('version')->default(1);
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->index(['tenant_id', 'node_id', 'version'], 'idx_lore_rev_node_ver');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'lore_node_revisions');
        $this->dropTableIfExists($pdo, 'lore_relations');
        $this->dropTableIfExists($pdo, 'lore_nodes');
    }
};
