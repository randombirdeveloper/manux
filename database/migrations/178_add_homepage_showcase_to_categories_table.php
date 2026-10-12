<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if (!$this->hasColumn($pdo, 'categories', 'show_on_homepage')) {
            $this->addColumn($pdo, 'categories', 'show_on_homepage', 'TINYINT(1) NOT NULL DEFAULT 0');
        }

        if (!$this->hasColumn($pdo, 'categories', 'homepage_order')) {
            $this->addColumn($pdo, 'categories', 'homepage_order', 'INT NOT NULL DEFAULT 0');
        }

        if (!$this->hasColumn($pdo, 'categories', 'homepage_variant')) {
            $this->addColumn($pdo, 'categories', 'homepage_variant', "VARCHAR(20) NOT NULL DEFAULT 'standard'");
        }

        if (!$this->hasColumn($pdo, 'categories', 'homepage_label')) {
            $this->addColumn($pdo, 'categories', 'homepage_label', 'VARCHAR(100) NULL');
        }

        $this->addIndex($pdo, 'categories', 'idx_categories_homepage_showcase', ['show_on_homepage', 'homepage_order']);

        $initialShowcase = [
            'community.general' => [1, 'standard'],
            'anime.general' => [2, 'standard'],
            'anime.manga' => [3, 'standard'],
            'anime.seasonal' => [4, 'standard'],
            'anime.recommendations' => [5, 'standard'],
            'anime.one_piece' => [6, 'anime'],
            'anime.attack_on_titan' => [7, 'anime'],
            'anime.jujutsu_kaisen' => [8, 'anime'],
        ];

        $updateByKey = $pdo->prepare('UPDATE categories SET show_on_homepage = 1, homepage_order = :order, homepage_variant = :variant WHERE stable_key = :key');
        foreach ($initialShowcase as $key => [$order, $variant]) {
            $updateByKey->execute([
                'order' => $order,
                'variant' => $variant,
                'key' => $key,
            ]);
        }
    }

    public function down(object $pdo): void
    {
        $this->dropIndex($pdo, 'categories', 'idx_categories_homepage_showcase');

        if ($this->hasColumn($pdo, 'categories', 'homepage_label')) {
            $this->dropColumn($pdo, 'categories', 'homepage_label');
        }

        if ($this->hasColumn($pdo, 'categories', 'homepage_variant')) {
            $this->dropColumn($pdo, 'categories', 'homepage_variant');
        }

        if ($this->hasColumn($pdo, 'categories', 'homepage_order')) {
            $this->dropColumn($pdo, 'categories', 'homepage_order');
        }

        if ($this->hasColumn($pdo, 'categories', 'show_on_homepage')) {
            $this->dropColumn($pdo, 'categories', 'show_on_homepage');
        }
    }
};
