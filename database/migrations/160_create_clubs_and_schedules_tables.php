<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if (!$this->hasTable($pdo, 'clubs')) {
            $this->createTable($pdo, 'clubs', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id', 64)->default('default');
                $table->string('name', 128);
                $table->string('slug', 128);
                $table->text('description')->nullable();
                $table->string('cover_image', 255)->nullable();
                $table->integer('leader_id');
                $table->integer('status')->default(0);
                $table->integer('max_members')->default(100);
                $table->timestamps();
            });
            $this->addUniqueIndex($pdo, 'clubs', 'uniq_clubs_tenant_slug', ['tenant_id', 'slug']);
        }

        if (!$this->hasTable($pdo, 'club_members')) {
            $this->createTable($pdo, 'club_members', function (Blueprint $table) {
                $table->id();
                $table->integer('club_id');
                $table->integer('user_id');
                $table->string('role', 32)->default('member');
                $table->dateTime('joined_at');
            });
            $this->addUniqueIndex($pdo, 'club_members', 'uniq_club_user', ['club_id', 'user_id']);
        }

        if (!$this->hasTable($pdo, 'club_schedules')) {
            $this->createTable($pdo, 'club_schedules', function (Blueprint $table) {
                $table->id();
                $table->integer('club_id');
                $table->string('content_ref', 128);
                $table->string('target_range', 128)->nullable();
                $table->dateTime('event_date')->nullable();
                $table->integer('thread_id')->nullable();
                $table->integer('status')->default(0);
                $table->timestamps();
            });
        }

        if (!$this->hasTable($pdo, 'club_proposals')) {
            $this->createTable($pdo, 'club_proposals', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id', 64)->default('default');
                $table->integer('proposer_id');
                $table->integer('club_id');
                $table->integer('status')->default(1);
                $table->text('review_notes')->nullable();
                $table->integer('reviewed_by')->nullable();
                $table->dateTime('reviewed_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasTable($pdo, 'club_proposals')) {
            $this->dropTable($pdo, 'club_proposals');
        }
        if ($this->hasTable($pdo, 'club_schedules')) {
            $this->dropTable($pdo, 'club_schedules');
        }
        if ($this->hasTable($pdo, 'club_members')) {
            $this->dropTable($pdo, 'club_members');
        }
        if ($this->hasTable($pdo, 'clubs')) {
            $this->dropTable($pdo, 'clubs');
        }
    }
};
