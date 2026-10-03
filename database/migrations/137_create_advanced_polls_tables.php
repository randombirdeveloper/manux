<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'poll_ranked_votes', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('poll_id');
            $table->integer('user_id');
            $table->integer('option_id');
            $table->integer('rank_order')->default(1);
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['tenant_id', 'poll_id', 'user_id', 'option_id'], 'uq_poll_ranked_vote');
            $table->index(['tenant_id', 'poll_id', 'rank_order'], 'idx_poll_rank_order');
        });

        $this->createTable($pdo, 'poll_predictions', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('poll_id');
            $table->integer('user_id');
            $table->integer('option_id');
            $table->integer('wager_points')->default(0);
            $table->integer('payout_points')->default(0);
            $table->string('status', 32)->default('placed');
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->unique(['tenant_id', 'poll_id', 'user_id'], 'uq_poll_prediction_user');
        });

        $this->createTable($pdo, 'poll_bracket_matches', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 64)->default('default');
            $table->integer('poll_id');
            $table->integer('round_number')->default(1);
            $table->integer('match_number')->default(1);
            $table->integer('option_a_id');
            $table->integer('option_b_id');
            $table->integer('winner_id')->nullable();
            $table->integer('votes_a')->default(0);
            $table->integer('votes_b')->default(0);
            $table->integer('is_completed')->default(0);
            $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            $table->index(['tenant_id', 'poll_id', 'round_number'], 'idx_bracket_poll_round');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'poll_bracket_matches');
        $this->dropTableIfExists($pdo, 'poll_predictions');
        $this->dropTableIfExists($pdo, 'poll_ranked_votes');
    }
};
