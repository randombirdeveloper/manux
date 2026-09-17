<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'user_follows', function (Blueprint $table): void {
            $table->id();
            $table->integer('follower_id');
            $table->integer('following_id');
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['follower_id', 'following_id']);
            $table->index(['following_id']);
        });

        $this->createTable($pdo, 'user_friendships', function (Blueprint $table): void {
            $table->id();
            $table->integer('requester_id');
            $table->integer('addressee_id');
            $table->tinyInteger('status')->default(0);
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['requester_id', 'addressee_id']);
            $table->index(['addressee_id', 'status']);
        });

        $this->createTable($pdo, 'profile_visitors', function (Blueprint $table): void {
            $table->id();
            $table->integer('profile_user_id');
            $table->integer('visitor_user_id');
            $table->dateTime('visited_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['profile_user_id', 'visitor_user_id']);
            $table->index(['profile_user_id']);
        });

        $this->createTable($pdo, 'user_privacy_settings', function (Blueprint $table): void {
            $table->integer('user_id');
            $table->string('dm_privacy', 20)->default('everyone');
            $table->string('birthday_visibility', 20)->default('everyone');
            $table->string('friends_visibility', 20)->default('everyone');
            $table->tinyInteger('show_profile_visitors')->default(1);
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->primary(['user_id']);
        });

        $this->addColumn($pdo, 'users', 'birthday', 'VARCHAR(10) NULL');
    }

    public function down(object $pdo): void
    {
        $this->dropColumn($pdo, 'users', 'birthday');
        $this->dropTableIfExists($pdo, 'user_privacy_settings');
        $this->dropTableIfExists($pdo, 'profile_visitors');
        $this->dropTableIfExists($pdo, 'user_friendships');
        $this->dropTableIfExists($pdo, 'user_follows');
    }
};
