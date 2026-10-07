<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class () extends Migration {
    public function up(object $pdo): void
    {
        if (!$this->hasTable($pdo, 'service_endpoint_overrides')) {
            $this->createTable($pdo, 'service_endpoint_overrides', function (Blueprint $table): void {
                $table->id();
                $table->integer('tenant_id')->nullable();
                $table->string('service_key', 100);
                $table->string('endpoint_key', 100);
                $table->text('url_template');
                $table->boolean('is_enabled')->default(true);
                $table->integer('version')->default(1);
                $table->integer('updated_by')->nullable();
                $table->dateTime('created_at');
                $table->dateTime('updated_at');
                $table->unique(['tenant_id', 'service_key', 'endpoint_key'], 'uniq_svc_ep_override');
                $table->index(['service_key', 'endpoint_key'], 'idx_svc_ep_override_lookup');
            });
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasTable($pdo, 'service_endpoint_overrides')) {
            $this->dropTable($pdo, 'service_endpoint_overrides');
        }
    }
};
