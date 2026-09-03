<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->addColumn($pdo, 'users', 'leaderboard_opt_out', 'TINYINT(1) NOT NULL DEFAULT 0');
    }

    public function down(object $pdo): void
    {
        $this->dropColumn($pdo, 'users', 'leaderboard_opt_out');
    }
};
