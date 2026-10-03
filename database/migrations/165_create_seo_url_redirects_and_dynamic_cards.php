<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if (!$this->hasTable($pdo, 'url_redirects')) {
            $this->createTable($pdo, 'url_redirects', function (Blueprint $table): void {
                $table->id();
                $table->string('tenant_id', 64)->default('default');
                $table->string('source_path', 512);
                $table->string('target_path', 512);
                $table->integer('status_code')->default(301);
                $table->integer('hits')->default(0);
                $table->dateTime('last_hit_at')->nullable();
                $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
                $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            });
            $this->addIndex($pdo, 'url_redirects', 'idx_url_redirects_lookup', ['tenant_id', 'source_path']);
        }

        if (!$this->hasTable($pdo, 'dynamic_og_cards')) {
            $this->createTable($pdo, 'dynamic_og_cards', function (Blueprint $table): void {
                $table->id();
                $table->string('tenant_id', 64)->default('default');
                $table->string('entity_type', 32);
                $table->integer('entity_id');
                $table->string('title', 255);
                $table->string('subtitle', 255)->nullable();
                $table->string('theme_color', 32)->default('#E0233F');
                $table->text('stats_json')->nullable();
                $table->text('svg_cache')->nullable();
                $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            });
            $this->addUniqueIndex($pdo, 'dynamic_og_cards', 'uniq_og_card_entity', ['tenant_id', 'entity_type', 'entity_id']);
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasTable($pdo, 'dynamic_og_cards')) {
            $this->dropTable($pdo, 'dynamic_og_cards');
        }

        if ($this->hasTable($pdo, 'url_redirects')) {
            $this->dropTable($pdo, 'url_redirects');
        }
    }
};
