<?php

declare(strict_types=1);

namespace App\Mail\Application\Services;

use App\Mail\Domain\Contracts\MailAssignmentRepositoryInterface;
use App\Mail\Domain\Contracts\MailRendererInterface;
use App\Mail\Domain\Contracts\MailTemplateRepositoryInterface;
use App\Mail\Domain\Entities\MailTemplate;
use App\Mail\Domain\Entities\MailTemplateVersion;
use App\Mail\Domain\ValueObjects\MailRenderRequest;
use App\Mail\Domain\ValueObjects\RenderedMail;
use InvalidArgumentException;

class MailTemplateService
{
    private readonly MailDefaultTemplatesInitializer $initializer;

    public function __construct(
        private readonly MailTemplateRepositoryInterface $templateRepo,
        private readonly MailAssignmentRepositoryInterface $assignmentRepo,
        private readonly MailRegistry $registry,
        private readonly MailRendererInterface $renderer
    ) {
        $this->initializer = new MailDefaultTemplatesInitializer($templateRepo, $assignmentRepo, $registry);
    }

    public function ensureDefaultTemplates(string $tenantId = 'default'): void
    {
        $this->initializer->initialize($tenantId);
    }

    public function getTemplates(string $tenantId = 'default'): array
    {
        return $this->templateRepo->findAll($tenantId);
    }

    public function getTemplate(int $id): ?MailTemplate
    {
        return $this->templateRepo->findById($id);
    }

    public function getActiveVersion(int $templateId): ?MailTemplateVersion
    {
        return $this->templateRepo->findActiveVersion($templateId);
    }

    public function getDraftVersion(int $templateId): ?MailTemplateVersion
    {
        return $this->templateRepo->findDraftVersion($templateId);
    }

    public function createTemplate(string $name, string $purpose, string $layoutId, string $tenantId = 'default', ?int $userId = null): MailTemplate
    {
        if (!$this->registry->hasPurpose($purpose)) {
            throw new InvalidArgumentException("Unknown mail purpose '{$purpose}'.");
        }

        $purposeObj = $this->registry->getPurpose($purpose);
        $template = new MailTemplate();
        $template->tenant_id = $tenantId;
        $template->name = trim($name);
        $template->purpose = $purpose;
        $template->layout_id = $layoutId;
        $template->is_system = 0;

        $templateId = $this->templateRepo->save($template);
        $template->id = $templateId;

        $draft = new MailTemplateVersion();
        $draft->template_id = $templateId;
        $draft->version = 1;
        $draft->layout_id = $layoutId;
        $draft->schema_version = 1;
        $draft->subject_translations = ['tr' => $purposeObj->getDefaultSubject('tr'), 'en' => $purposeObj->getDefaultSubject('en'), 'de' => $purposeObj->getDefaultSubject('de')];
        $draft->preheader_translations = ['tr' => $purposeObj->getDefaultPreheader('tr'), 'en' => $purposeObj->getDefaultPreheader('en'), 'de' => $purposeObj->getDefaultPreheader('de')];
        $draft->documents = ['tr' => $purposeObj->getDefaultDocument('tr'), 'en' => $purposeObj->getDefaultDocument('en'), 'de' => $purposeObj->getDefaultDocument('de')];
        $draft->is_published = 0;
        $draft->created_by = $userId;

        $draftId = $this->templateRepo->saveVersion($draft);
        $template->draft_version_id = $draftId;
        $this->templateRepo->save($template);

        return $template;
    }

    public function saveDraft(int $templateId, string $layoutId, array $subjectTranslations, ?array $preheaderTranslations, array $documents, ?int $userId = null): MailTemplateVersion
    {
        $template = $this->templateRepo->findById($templateId);
        if ($template === null) {
            throw new InvalidArgumentException("Template not found: {$templateId}");
        }

        $draft = $this->templateRepo->findDraftVersion($templateId);
        if ($draft !== null) {
            $draft->layout_id = $layoutId;
            $draft->subject_translations = $subjectTranslations;
            $draft->preheader_translations = $preheaderTranslations;
            $draft->documents = $documents;
            $this->templateRepo->saveVersion($draft);
        } else {
            $latestVersion = $this->templateRepo->findLatestVersionNumber($templateId);
            $draft = new MailTemplateVersion();
            $draft->template_id = $templateId;
            $draft->version = $latestVersion + 1;
            $draft->layout_id = $layoutId;
            $draft->schema_version = 1;
            $draft->subject_translations = $subjectTranslations;
            $draft->preheader_translations = $preheaderTranslations;
            $draft->documents = $documents;
            $draft->is_published = 0;
            $draft->created_by = $userId;

            $draftId = $this->templateRepo->saveVersion($draft);
            $draft->id = $draftId;

            $template->draft_version_id = $draftId;
            $template->layout_id = $layoutId;
            $this->templateRepo->save($template);
        }

        return $draft;
    }

    public function publishDraft(int $templateId, ?int $userId = null): MailTemplateVersion
    {
        $template = $this->templateRepo->findById($templateId);
        if ($template === null) {
            throw new InvalidArgumentException("Template not found: {$templateId}");
        }

        $draft = $this->templateRepo->findDraftVersion($templateId);
        if ($draft === null) {
            $active = $this->templateRepo->findActiveVersion($templateId);
            if ($active !== null) {
                return $active;
            }
            throw new InvalidArgumentException("No draft version found to publish.");
        }

        if ($this->registry->hasPurpose($template->purpose)) {
            $purposeObj = $this->registry->getPurpose($template->purpose);
            foreach ($draft->documents as $locale => $doc) {
                if (is_array($doc)) {
                    $errors = $purposeObj->validateDocument($doc);
                    if (!empty($errors)) {
                        throw new InvalidArgumentException(reset($errors));
                    }
                }
            }
        }

        $draft->is_published = 1;
        $draft->published_at = date('Y-m-d H:i:s');
        $this->templateRepo->saveVersion($draft);

        $template->published_version_id = $draft->id;
        $template->draft_version_id = null;
        $template->layout_id = $draft->layout_id;
        $this->templateRepo->save($template);

        return $draft;
    }

    public function duplicateTemplate(int $templateId, ?int $userId = null): MailTemplate
    {
        $template = $this->templateRepo->findById($templateId);
        if ($template === null) {
            throw new InvalidArgumentException("Template not found: {$templateId}");
        }

        $sourceVersion = $this->templateRepo->findActiveVersion($templateId) ?? $this->templateRepo->findDraftVersion($templateId);
        $newTemplate = new MailTemplate();
        $newTemplate->tenant_id = $template->tenant_id;
        $newTemplate->name = $template->name . ' (' . __('mail_templates.duplicate_template') . ')';
        $newTemplate->purpose = $template->purpose;
        $newTemplate->layout_id = $template->layout_id;
        $newTemplate->is_system = 0;

        $newId = $this->templateRepo->save($newTemplate);
        $newTemplate->id = $newId;

        if ($sourceVersion !== null) {
            $newVersion = new MailTemplateVersion();
            $newVersion->template_id = $newId;
            $newVersion->version = 1;
            $newVersion->layout_id = $sourceVersion->layout_id;
            $newVersion->schema_version = $sourceVersion->schema_version;
            $newVersion->subject_translations = $sourceVersion->subject_translations;
            $newVersion->preheader_translations = $sourceVersion->preheader_translations;
            $newVersion->documents = $sourceVersion->documents;
            $newVersion->is_published = 0;
            $newVersion->created_by = $userId;

            $newVersionId = $this->templateRepo->saveVersion($newVersion);
            $newTemplate->draft_version_id = $newVersionId;
            $this->templateRepo->save($newTemplate);
        }

        return $newTemplate;
    }

    public function deleteTemplate(int $templateId, string $tenantId = 'default'): bool
    {
        $template = $this->templateRepo->findById($templateId);
        if ($template === null) {
            return false;
        }

        if ($template->isSystem()) {
            throw new InvalidArgumentException(__('mail_templates.cannot_delete_system'));
        }

        if ($this->assignmentRepo->isTemplateAssigned($templateId, $tenantId)) {
            throw new InvalidArgumentException(__('mail_templates.cannot_delete_assigned'));
        }

        return $this->templateRepo->delete($templateId);
    }

    public function preview(
        string $purpose,
        string $layoutId,
        array $document,
        array $subjectTranslations,
        ?array $preheaderTranslations,
        array $sampleData = [],
        string $locale = 'tr',
        string $tenantId = 'default'
    ): RenderedMail {
        $subject = $subjectTranslations[$locale] ?? reset($subjectTranslations) ?: '';
        $preheader = $preheaderTranslations[$locale] ?? ($preheaderTranslations ? reset($preheaderTranslations) : null);

        if (empty($sampleData) && $this->registry->hasPurpose($purpose)) {
            $sampleData = $this->registry->getPurpose($purpose)->getSampleData($locale);
        }

        $request = new MailRenderRequest(
            layoutId: $layoutId,
            document: $document,
            purpose: $purpose,
            variables: $sampleData,
            locale: $locale,
            tenantId: $tenantId,
            subject: $subject,
            preheader: $preheader,
            isPreview: true
        );

        return $this->renderer->render($request);
    }

    public function getAssignments(string $tenantId = 'default'): array
    {
        return $this->assignmentRepo->getAllAssignments($tenantId);
    }

    public function setAssignment(string $purpose, int $templateId, string $tenantId = 'default'): void
    {
        $template = $this->templateRepo->findById($templateId);
        if ($template === null) {
            throw new InvalidArgumentException("Template not found: {$templateId}");
        }

        if ($template->purpose !== $purpose) {
            throw new InvalidArgumentException("Template purpose '{$template->purpose}' does not match assignment purpose '{$purpose}'.");
        }

        $this->assignmentRepo->setAssignment($purpose, $templateId, $tenantId);
    }
}
