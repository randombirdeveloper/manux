<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'post_reactions', function (Blueprint $table): void {
            $table->id();
            $table->integer('tenant_id')->default(1);
            $table->integer('post_id');
            $table->integer('user_id');
            $table->string('reaction_type', 32);
            $table->dateTime('created_at');
            $table->unique(['tenant_id', 'post_id', 'user_id', 'reaction_type'], 'uniq_post_reaction');
            $table->index(['tenant_id', 'post_id', 'reaction_type'], 'idx_reactions_summary');
            $table->index(['tenant_id', 'user_id', 'created_at'], 'idx_reactions_user');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'post_reactions');
    }
};
