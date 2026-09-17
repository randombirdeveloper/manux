<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if (!$this->hasColumn($pdo, 'page_layouts', 'scope')) {
            $this->addColumn($pdo, 'page_layouts', 'scope', "VARCHAR(32) NOT NULL DEFAULT 'page_type'");
        }
        if (!$this->hasColumn($pdo, 'page_layouts', 'scope_key')) {
            $this->addColumn($pdo, 'page_layouts', 'scope_key', "VARCHAR(64) NOT NULL DEFAULT 'home'");
        }

        $this->createTable($pdo, 'forum_design_drafts', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->string('theme', 64)->default('default');
            $table->integer('user_id');
            $table->integer('base_release_version')->default(1);
            $table->integer('draft_version')->default(1);
            $table->text('documents_json')->nullable();
            $table->text('category_mutations_json')->nullable();
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['tenant_id', 'theme', 'user_id'], 'uniq_user_theme_draft');
        });

        $this->createTable($pdo, 'forum_design_releases', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->string('theme', 64)->default('default');
            $table->integer('release_version');
            $table->integer('publisher_id')->default(0);
            $table->text('manifest_json');
            $table->integer('category_tree_version')->default(1);
            $table->string('idempotency_key', 64)->nullable();
            $table->string('note', 255)->nullable();
            $table->dateTime('published_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['tenant_id', 'theme', 'release_version'], 'uniq_release_version');
            $table->index(['tenant_id', 'idempotency_key'], 'idx_release_idempotency');
        });

        $this->createTable($pdo, 'forum_design_state', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->string('theme', 64)->default('default');
            $table->integer('active_release_version')->default(1);
            $table->integer('active_release_id')->default(0);
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['tenant_id', 'theme'], 'uniq_design_state_tenant_theme');
        });

        $this->createTable($pdo, 'category_tree_state', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('tree_version')->default(1);
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['tenant_id'], 'uniq_category_tree_state_tenant');
        });

        $this->createTable($pdo, 'category_tree_revisions', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('release_id')->nullable();
            $table->integer('tree_version')->default(1);
            $table->integer('author_id')->default(0);
            $table->text('snapshot_before_json')->nullable();
            $table->text('snapshot_after_json')->nullable();
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->index(['tenant_id', 'tree_version'], 'idx_cat_tree_rev');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'category_tree_revisions');
        $this->dropTableIfExists($pdo, 'category_tree_state');
        $this->dropTableIfExists($pdo, 'forum_design_state');
        $this->dropTableIfExists($pdo, 'forum_design_releases');
        $this->dropTableIfExists($pdo, 'forum_design_drafts');

        if ($this->hasColumn($pdo, 'page_layouts', 'scope_key')) {
            $this->dropColumn($pdo, 'page_layouts', 'scope_key');
        }
        if ($this->hasColumn($pdo, 'page_layouts', 'scope')) {
            $this->dropColumn($pdo, 'page_layouts', 'scope');
        }
    }
};
