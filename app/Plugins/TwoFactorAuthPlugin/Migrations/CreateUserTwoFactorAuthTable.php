<?php

declare(strict_types=1);

namespace App\Plugins\TwoFactorAuthPlugin\Migrations;

use App\Database\Migration;
use App\Database\Schema\Blueprint;

class CreateUserTwoFactorAuthTable extends Migration
{
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'user_two_factor_auth', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id')->unique();
            $table->string('secret', 255);
            $table->text('recovery_codes')->nullable();
            $table->boolean('is_enabled')->default(false);
            $table->dateTime('confirmed_at')->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
            $table->index(['user_id'], 'idx_user_2fa_user_id');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'user_two_factor_auth');
    }
}
