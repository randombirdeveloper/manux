<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(object $pdo): void
    {
        if (!$this->hasTable($pdo, 'mail_templates')) {
            $this->createTable($pdo, 'mail_templates', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id', 64)->default('default');
                $table->string('name', 191);
                $table->string('purpose', 64);
                $table->string('layout_id', 64)->default('minimal');
                $table->integer('draft_version_id')->nullable();
                $table->integer('published_version_id')->nullable();
                $table->tinyInteger('is_system')->default(0);
                $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
                $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            });
            $this->addIndex($pdo, 'mail_templates', 'idx_mail_templates_tenant_purpose', ['tenant_id', 'purpose']);
        }

        if (!$this->hasTable($pdo, 'mail_template_versions')) {
            $this->createTable($pdo, 'mail_template_versions', function (Blueprint $table) {
                $table->id();
                $table->integer('template_id');
                $table->integer('version')->default(1);
                $table->string('layout_id', 64)->default('minimal');
                $table->integer('schema_version')->default(1);
                $table->text('subject_translations');
                $table->text('preheader_translations')->nullable();
                $table->text('documents');
                $table->tinyInteger('is_published')->default(0);
                $table->dateTime('published_at')->nullable();
                $table->integer('created_by')->nullable();
                $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            });
            $this->addUniqueIndex($pdo, 'mail_template_versions', 'uniq_mail_template_version', ['template_id', 'version']);
            $this->addIndex($pdo, 'mail_template_versions', 'idx_mail_template_versions_tpl', ['template_id', 'is_published']);
        }

        if (!$this->hasTable($pdo, 'mail_template_assignments')) {
            $this->createTable($pdo, 'mail_template_assignments', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id', 64)->default('default');
                $table->string('purpose', 64);
                $table->integer('template_id');
                $table->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
            });
            $this->addUniqueIndex($pdo, 'mail_template_assignments', 'uniq_mail_assignment_tenant_purpose', ['tenant_id', 'purpose']);
        }

        if ($this->hasTable($pdo, 'newsletter_campaigns')) {
            if (!$this->hasColumn($pdo, 'newsletter_campaigns', 'template_id')) {
                $this->addColumn($pdo, 'newsletter_campaigns', 'template_id', 'INTEGER NULL');
            }
            if (!$this->hasColumn($pdo, 'newsletter_campaigns', 'template_version_id')) {
                $this->addColumn($pdo, 'newsletter_campaigns', 'template_version_id', 'INTEGER NULL');
            }
            if (!$this->hasColumn($pdo, 'newsletter_campaigns', 'layout_id')) {
                $this->addColumn($pdo, 'newsletter_campaigns', 'layout_id', 'VARCHAR(64) NULL');
            }
        }
    }

    public function down(object $pdo): void
    {
        if ($this->hasTable($pdo, 'newsletter_campaigns')) {
            $this->dropColumn($pdo, 'newsletter_campaigns', 'layout_id');
            $this->dropColumn($pdo, 'newsletter_campaigns', 'template_version_id');
            $this->dropColumn($pdo, 'newsletter_campaigns', 'template_id');
        }

        if ($this->hasTable($pdo, 'mail_template_assignments')) {
            $this->dropTable($pdo, 'mail_template_assignments');
        }

        if ($this->hasTable($pdo, 'mail_template_versions')) {
            $this->dropTable($pdo, 'mail_template_versions');
        }

        if ($this->hasTable($pdo, 'mail_templates')) {
            $this->dropTable($pdo, 'mail_templates');
        }
    }
};
