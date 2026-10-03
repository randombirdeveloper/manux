<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if (!$this->hasTable($pdo, 'knowledge_guide_steps')) {
            $this->createTable($pdo, 'knowledge_guide_steps', function (Blueprint $table) {
                $table->id();
                $table->integer('guide_id');
                $table->integer('revision_id')->default(0);
                $table->integer('step_order')->default(1);
                $table->string('title', 255);
                $table->text('body');
                $table->string('resource_type', 32)->nullable();
                $table->integer('resource_id')->nullable();
                $table->timestamps();
            });
            $this->addIndex($pdo, 'knowledge_guide_steps', 'idx_guide_steps_lookup', ['guide_id', 'step_order']);
        }

        if (!$this->hasTable($pdo, 'knowledge_guide_step_progress')) {
            $this->createTable($pdo, 'knowledge_guide_step_progress', function (Blueprint $table) {
                $table->id();
                $table->integer('user_id');
                $table->integer('guide_id');
                $table->integer('step_id');
                $table->dateTime('completed_at');
            });
            $this->addUniqueIndex($pdo, 'knowledge_guide_step_progress', 'uniq_guide_user_step', ['user_id', 'guide_id', 'step_id']);
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasTable($pdo, 'knowledge_guide_step_progress')) {
            $this->dropTable($pdo, 'knowledge_guide_step_progress');
        }
        if ($this->hasTable($pdo, 'knowledge_guide_steps')) {
            $this->dropTable($pdo, 'knowledge_guide_steps');
        }
    }
};
