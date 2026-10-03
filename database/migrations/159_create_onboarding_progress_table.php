<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if (!$this->hasTable($pdo, 'user_onboarding_progress')) {
            $this->createTable($pdo, 'user_onboarding_progress', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id', 64)->default('default');
                $table->integer('user_id');
                $table->integer('current_step')->default(1);
                $table->tinyInteger('is_completed')->default(0);
                $table->dateTime('skipped_at')->nullable();
                $table->dateTime('completed_at')->nullable();
                $table->text('selected_interests_json')->nullable();
                $table->timestamps();
            });
            $this->addUniqueIndex($pdo, 'user_onboarding_progress', 'uniq_onboarding_tenant_user', ['tenant_id', 'user_id']);
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasTable($pdo, 'user_onboarding_progress')) {
            $this->dropTable($pdo, 'user_onboarding_progress');
        }
    }
};
