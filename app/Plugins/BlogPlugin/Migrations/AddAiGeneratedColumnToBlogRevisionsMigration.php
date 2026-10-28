<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Migrations;

use App\Database\Migration;

class AddAiGeneratedColumnToBlogRevisionsMigration extends Migration
{
    public function up(object $pdo): void
    {
        if (!$this->hasTable($pdo, 'blog_post_revisions')) {
            return;
        }

        $this->addColumn($pdo, 'blog_post_revisions', 'is_ai_generated', 'TINYINT(1) NOT NULL DEFAULT 0');
    }

    public function down(object $pdo): void
    {
        if (!$this->hasTable($pdo, 'blog_post_revisions')) {
            return;
        }

        $this->dropColumn($pdo, 'blog_post_revisions', 'is_ai_generated');
    }
}
