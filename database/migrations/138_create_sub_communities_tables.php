<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'sub_communities', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->string('name', 128);
            $table->string('slug', 128);
            $table->text('description')->nullable();
            $table->string('banner_url', 255)->nullable();
            $table->string('icon_url', 255)->nullable();
            $table->integer('leader_id');
            $table->string('faction_type', 64)->default('general');
            $table->integer('member_count')->default(1);
            $table->integer('reputation_points')->default(0);
            $table->integer('is_private')->default(0);
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['tenant_id', 'slug'], 'uq_sub_communities_slug');
            $table->index(['tenant_id', 'faction_type', 'reputation_points'], 'idx_comm_faction_rep');
        });

        $this->createTable($pdo, 'community_memberships', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('community_id');
            $table->integer('user_id');
            $table->string('role', 32)->default('member');
            $table->integer('reputation_contribution')->default(0);
            $table->dateTime('joined_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['tenant_id', 'community_id', 'user_id'], 'uq_comm_membership');
            $table->index(['tenant_id', 'user_id'], 'idx_comm_user_memberships');
        });

        $this->createTable($pdo, 'faction_reputation_logs', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('community_id');
            $table->integer('user_id');
            $table->integer('points')->default(0);
            $table->string('reason', 255);
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->index(['tenant_id', 'community_id', 'created_at'], 'idx_faction_rep_comm');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'faction_reputation_logs');
        $this->dropTableIfExists($pdo, 'community_memberships');
        $this->dropTableIfExists($pdo, 'sub_communities');
    }
};
