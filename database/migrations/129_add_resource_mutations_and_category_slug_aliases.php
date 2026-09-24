<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if (!$this->hasColumn($pdo, 'forum_design_drafts', 'resource_mutations_json')) {
            $this->addColumn($pdo, 'forum_design_drafts', 'resource_mutations_json', 'TEXT NULL');
        }

        if (!$this->hasColumn($pdo, 'forum_design_releases', 'resource_mutations_json')) {
            $this->addColumn($pdo, 'forum_design_releases', 'resource_mutations_json', 'TEXT NULL');
        }

        if (!$this->hasColumn($pdo, 'forum_design_releases', 'rollback_snapshot_json')) {
            $this->addColumn($pdo, 'forum_design_releases', 'rollback_snapshot_json', 'TEXT NULL');
        }

        $this->createTable($pdo, 'category_slug_aliases', function (Blueprint $table): void {
            $table->id();
            $table->integer('category_id');
            $table->string('slug', 255);
            $table->string('locale', 16)->nullable();
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['slug'], 'uniq_category_slug_alias');
            $table->index(['category_id'], 'idx_cat_slug_alias_cat_id');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'category_slug_aliases');

        if ($this->hasColumn($pdo, 'forum_design_releases', 'rollback_snapshot_json')) {
            $this->dropColumn($pdo, 'forum_design_releases', 'rollback_snapshot_json');
        }

        if ($this->hasColumn($pdo, 'forum_design_releases', 'resource_mutations_json')) {
            $this->dropColumn($pdo, 'forum_design_releases', 'resource_mutations_json');
        }

        if ($this->hasColumn($pdo, 'forum_design_drafts', 'resource_mutations_json')) {
            $this->dropColumn($pdo, 'forum_design_drafts', 'resource_mutations_json');
        }
    }
};
