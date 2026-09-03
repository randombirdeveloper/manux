<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->addColumn($pdo, 'polls', 'max_choices', 'INT NOT NULL DEFAULT 1');
        $this->addColumn($pdo, 'polls', 'is_anonymous', 'TINYINT(1) NOT NULL DEFAULT 0');
        $this->addColumn($pdo, 'polls', 'results_visibility', "VARCHAR(20) NOT NULL DEFAULT 'always'");
        $this->addColumn($pdo, 'polls', 'allow_revote', 'TINYINT(1) NOT NULL DEFAULT 0');
    }

    public function down(object $pdo): void
    {
        $this->dropColumn($pdo, 'polls', 'max_choices');
        $this->dropColumn($pdo, 'polls', 'is_anonymous');
        $this->dropColumn($pdo, 'polls', 'results_visibility');
        $this->dropColumn($pdo, 'polls', 'allow_revote');
    }
};
