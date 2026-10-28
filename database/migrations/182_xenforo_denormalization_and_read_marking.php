<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class () extends Migration {
    public function up(object $pdo): void
    {
        if ($this->hasTable($pdo, 'threads')) {
            $threadColumns = [
                'is_solved' => 'INTEGER NOT NULL DEFAULT 0',
                'solution_post_id' => 'INTEGER NULL',
                'thread_type' => "VARCHAR(32) NOT NULL DEFAULT 'discussion'",
                'suggestion_votes' => 'INTEGER NOT NULL DEFAULT 0',
                'suggestion_status' => "VARCHAR(32) NOT NULL DEFAULT 'open'",
                'custom_fields' => 'TEXT NULL',
                'first_post_id' => 'INTEGER NULL',
                'last_post_id' => 'INTEGER NULL',
                'last_post_user_id' => 'INTEGER NULL',
                'last_post_username' => 'VARCHAR(100) NULL',
            ];

            foreach ($threadColumns as $column => $definition) {
                if (!$this->hasColumn($pdo, 'threads', $column)) {
                    $this->addColumn($pdo, 'threads', $column, $definition);
                }
            }

            if (!$this->hasIndex($pdo, 'threads', 'idx_threads_solved_deleted')) {
                $this->addIndex($pdo, 'threads', 'idx_threads_solved_deleted', ['is_solved', 'deleted_at']);
            }
            if (!$this->hasIndex($pdo, 'threads', 'idx_threads_type_deleted')) {
                $this->addIndex($pdo, 'threads', 'idx_threads_type_deleted', ['thread_type', 'deleted_at']);
            }
            if (!$this->hasIndex($pdo, 'threads', 'idx_threads_cat_pinned_last_post')) {
                $this->addIndex($pdo, 'threads', 'idx_threads_cat_pinned_last_post', ['category_id', 'is_pinned', 'last_post_at']);
            }

            if ($this->hasTable($pdo, 'posts') && $this->hasColumn($pdo, 'posts', 'deleted_at')) {
                if ($this->hasColumn($pdo, 'threads', 'reply_count')) {
                    $pdo->exec('UPDATE `threads` SET `reply_count` = COALESCE((SELECT CASE WHEN COUNT(*) > 1 THEN COUNT(*) - 1 ELSE 0 END FROM `posts` WHERE `posts`.`thread_id` = `threads`.`id` AND `posts`.`deleted_at` IS NULL), 0)');
                }
                $pdo->exec('UPDATE `threads` SET `first_post_id` = (SELECT `id` FROM `posts` WHERE `posts`.`thread_id` = `threads`.`id` AND `posts`.`deleted_at` IS NULL ORDER BY `id` ASC LIMIT 1) WHERE `first_post_id` IS NULL');
                if ($this->hasColumn($pdo, 'posts', 'is_solution')) {
                    $pdo->exec('UPDATE `threads` SET `is_solved` = CASE WHEN EXISTS (SELECT 1 FROM `posts` WHERE `posts`.`thread_id` = `threads`.`id` AND `posts`.`is_solution` = 1 AND `posts`.`deleted_at` IS NULL) THEN 1 ELSE `is_solved` END');
                    $pdo->exec('UPDATE `threads` SET `solution_post_id` = (SELECT `id` FROM `posts` WHERE `posts`.`thread_id` = `threads`.`id` AND `posts`.`is_solution` = 1 AND `posts`.`deleted_at` IS NULL ORDER BY `id` DESC LIMIT 1) WHERE `solution_post_id` IS NULL');
                }
                $pdo->exec('UPDATE `threads` SET `last_post_id` = (SELECT `id` FROM `posts` WHERE `posts`.`thread_id` = `threads`.`id` AND `posts`.`deleted_at` IS NULL ORDER BY `id` DESC LIMIT 1) WHERE `last_post_id` IS NULL');
                $pdo->exec('UPDATE `threads` SET `last_post_user_id` = (SELECT `user_id` FROM `posts` WHERE `posts`.`thread_id` = `threads`.`id` AND `posts`.`deleted_at` IS NULL ORDER BY `id` DESC LIMIT 1) WHERE `last_post_user_id` IS NULL');
                if ($this->hasColumn($pdo, 'threads', 'last_post_at')) {
                    $pdo->exec('UPDATE `threads` SET `last_post_at` = COALESCE((SELECT `created_at` FROM `posts` WHERE `posts`.`thread_id` = `threads`.`id` AND `posts`.`deleted_at` IS NULL ORDER BY `id` DESC LIMIT 1), `updated_at`, `created_at`) WHERE `last_post_at` IS NULL');
                }
            }
        }

        if ($this->hasTable($pdo, 'posts')) {
            if (!$this->hasColumn($pdo, 'posts', 'position')) {
                $this->addColumn($pdo, 'posts', 'position', 'INTEGER NOT NULL DEFAULT 0');
            }
            if (!$this->hasIndex($pdo, 'posts', 'idx_posts_thread_position')) {
                $this->addIndex($pdo, 'posts', 'idx_posts_thread_position', ['thread_id', 'position']);
            }
        }

        if ($this->hasTable($pdo, 'categories')) {
            $categoryColumns = [
                'node_type' => "VARCHAR(32) NOT NULL DEFAULT 'discussion'",
                'threads_count' => 'INTEGER NOT NULL DEFAULT 0',
                'posts_count' => 'INTEGER NOT NULL DEFAULT 0',
                'last_thread_id' => 'INTEGER NULL',
                'last_thread_title' => 'VARCHAR(255) NULL',
                'last_thread_slug' => 'VARCHAR(255) NULL',
                'last_post_id' => 'INTEGER NULL',
                'last_post_at' => 'VARCHAR(32) NULL',
                'last_post_user_id' => 'INTEGER NULL',
                'last_post_username' => 'VARCHAR(100) NULL',
                'link_url' => 'VARCHAR(500) NULL',
            ];

            foreach ($categoryColumns as $column => $definition) {
                if (!$this->hasColumn($pdo, 'categories', $column)) {
                    $this->addColumn($pdo, 'categories', $column, $definition);
                }
            }
        }

        if (!$this->hasTable($pdo, 'category_read_positions')) {
            $this->createTable($pdo, 'category_read_positions', function (Blueprint $table): void {
                $table->id();
                $table->integer('user_id');
                $table->integer('category_id');
                $table->string('tenant_id', 64)->default('default');
                $table->string('last_read_at', 32);
                $table->unique(['user_id', 'category_id', 'tenant_id']);
                $table->index(['category_id']);
            });
        }

        if (!$this->hasTable($pdo, 'thread_view_buffer')) {
            $this->createTable($pdo, 'thread_view_buffer', function (Blueprint $table): void {
                $table->integer('thread_id');
                $table->string('tenant_id', 64)->default('default');
                $table->integer('views_delta')->default(1);
                $table->string('updated_at', 32);
                $table->primary(['thread_id', 'tenant_id']);
            });
        }
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'thread_view_buffer');
        $this->dropTableIfExists($pdo, 'category_read_positions');

        if ($this->hasTable($pdo, 'categories')) {
            foreach ([
                'link_url',
                'last_post_username',
                'last_post_user_id',
                'last_post_at',
                'last_post_id',
                'last_thread_slug',
                'last_thread_title',
                'last_thread_id',
                'posts_count',
                'threads_count',
                'node_type',
            ] as $column) {
                $this->dropColumn($pdo, 'categories', $column);
            }
        }

        if ($this->hasTable($pdo, 'posts')) {
            $this->dropIndex($pdo, 'posts', 'idx_posts_thread_position');
            $this->dropColumn($pdo, 'posts', 'position');
        }

        if ($this->hasTable($pdo, 'threads')) {
            $this->dropIndex($pdo, 'threads', 'idx_threads_cat_pinned_last_post');
            $this->dropIndex($pdo, 'threads', 'idx_threads_type_deleted');
            $this->dropIndex($pdo, 'threads', 'idx_threads_solved_deleted');

            foreach ([
                'last_post_username',
                'last_post_user_id',
                'last_post_id',
                'first_post_id',
                'custom_fields',
                'suggestion_status',
                'suggestion_votes',
                'thread_type',
                'solution_post_id',
                'is_solved',
            ] as $column) {
                $this->dropColumn($pdo, 'threads', $column);
            }
        }
    }
};
