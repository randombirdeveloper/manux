<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Migrations;

use App\Database\Migration;

class AddIsAnonymousColumnToBlogCommentsMigration extends Migration
{
    public function up(object $pdo): void
    {
        $this->addColumn($pdo, 'blog_comments', 'is_anonymous', 'TINYINT(1) NOT NULL DEFAULT 0');
    }

    public function down(object $pdo): void
    {
        $this->dropColumn($pdo, 'blog_comments', 'is_anonymous');
    }
}
