<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration
{
    public function up(object $pdo): void
    {
        if ($this->driver($pdo) === 'sqlite') {
            $this->addIndex($pdo, 'threads', 'idx_threads_title_search', ['title']);
            $this->addIndex($pdo, 'posts', 'idx_posts_content_search', ['content']);
            return;
        }

        if (!$this->hasIndex($pdo, 'threads', 'ft_threads_title')) {
            $pdo->exec('ALTER TABLE `threads` ADD FULLTEXT INDEX `ft_threads_title` (`title`)');
        }
        if (!$this->hasIndex($pdo, 'posts', 'ft_posts_content')) {
            $pdo->exec('ALTER TABLE `posts` ADD FULLTEXT INDEX `ft_posts_content` (`content`)');
        }
    }

    public function down(object $pdo): void
    {
        if ($this->driver($pdo) === 'sqlite') {
            $this->dropIndex($pdo, 'threads', 'idx_threads_title_search');
            $this->dropIndex($pdo, 'posts', 'idx_posts_content_search');
            return;
        }

        $this->dropIndex($pdo, 'threads', 'ft_threads_title');
        $this->dropIndex($pdo, 'posts', 'ft_posts_content');
    }
};
