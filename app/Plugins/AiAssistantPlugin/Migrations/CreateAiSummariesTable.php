<?php

declare(strict_types=1);

namespace App\Plugins\AiAssistantPlugin\Migrations;

use App\Database\Migration;
use App\Database\Schema\Blueprint;

final class CreateAiSummariesTable extends Migration
{
    public function up(object $pdo): void
    {
        $this->createTable($pdo, 'ai_summaries', function (Blueprint $table): void {
            $table->id();
            $table->integer('thread_id');
            $table->integer('requested_by');
            $table->string('provider', 30);
            $table->string('model', 120);
            $table->text('summary');
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
            $table->unique(['thread_id'], 'uq_ai_summaries_thread');
        });
    }

    public function down(object $pdo): void
    {
        $this->dropTableIfExists($pdo, 'ai_summaries');
    }
}
