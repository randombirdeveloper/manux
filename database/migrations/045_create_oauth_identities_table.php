<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'oauth_identities', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id');
            $table->string('provider', 32);
            $table->string('provider_user_id', 191);
            $table->string('email', 255);
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
            $table->unique(['provider', 'provider_user_id'], 'uq_oauth_provider_identity');
            $table->unique(['user_id', 'provider'], 'uq_oauth_user_provider');
            $table->index(['user_id'], 'idx_oauth_identities_user_id');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'oauth_identities');
    }
};
