<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class () extends Migration {
    public function up(object $pdo): void
    {
        if (!$this->hasTable($pdo, 'extension_state_revisions')) {
            $this->createTable($pdo, 'extension_state_revisions', function (Blueprint $table): void {
                $table->string('scope_key', 191);
                $table->bigInteger('revision')->default(1);
                $table->dateTime('updated_at');
                $table->primary(['scope_key']);
            });
        }

        if (!$this->hasTable($pdo, 'extension_states')) {
            $this->createTable($pdo, 'extension_states', function (Blueprint $table): void {
                $table->string('scope_key', 191);
                $table->string('extension_id', 191);
                $table->boolean('enabled')->default(true);
                $table->dateTime('updated_at');
                $table->primary(['scope_key', 'extension_id']);
                $table->index(['extension_id'], 'idx_extension_states_extension_id');
            });
        }

        if ($this->hasTable($pdo, 'extension_state')) {
            $this->dropTable($pdo, 'extension_state');
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasTable($pdo, 'extension_states')) {
            $this->dropTable($pdo, 'extension_states');
        }

        if ($this->hasTable($pdo, 'extension_state_revisions')) {
            $this->dropTable($pdo, 'extension_state_revisions');
        }
    }
};
