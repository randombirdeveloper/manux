<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'newsletter_subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email', 255)->unique();
            $table->string('name', 100)->nullable();
            $table->string('token', 64);
            $table->tinyInteger('is_active')->default(1);
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
        });

        $this->createTable($pdo, 'newsletter_campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('subject', 255);
            $table->text('content');
            $table->string('target_audience', 50)->default('all');
            $table->integer('target_role_id')->nullable();
            $table->integer('total_recipients')->default(0);
            $table->integer('sent_count')->default(0);
            $table->string('status', 20)->default('completed');
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'newsletter_campaigns');
        $this->dropTableIfExists($pdo, 'newsletter_subscribers');
    }
};
