<?php

declare(strict_types=1);

namespace App\Mail\Application\Services;

use App\Mail\Domain\Contracts\MailAssignmentRepositoryInterface;
use App\Mail\Domain\Contracts\MailTemplateRepositoryInterface;
use App\Mail\Domain\Entities\MailTemplate;
use App\Mail\Domain\Entities\MailTemplateVersion;

final class MailDefaultTemplatesInitializer
{
    public function __construct(
        private readonly MailTemplateRepositoryInterface $templateRepo,
        private readonly MailAssignmentRepositoryInterface $assignmentRepo,
        private readonly MailRegistry $registry
    ) {
    }

    public function initialize(string $tenantId = 'default'): void
    {
        $purposes = $this->registry->getPurposes();

        foreach ($purposes as $purposeId => $purpose) {
            $existing = $this->templateRepo->findByPurpose($purposeId, $tenantId);
            if (!empty($existing)) {
                $assignment = $this->assignmentRepo->getAssignment($purposeId, $tenantId);
                if ($assignment === null && isset($existing[0])) {
                    $this->assignmentRepo->setAssignment($purposeId, (int)$existing[0]->id, $tenantId);
                }
                continue;
            }

            $layoutId = $purpose->getDefaultLayoutId();
            $template = new MailTemplate();
            $template->tenant_id = $tenantId;
            $template->name = $purpose->getName();
            $template->purpose = $purposeId;
            $template->layout_id = $layoutId;
            $template->is_system = 1;

            $templateId = $this->templateRepo->save($template);
            $template->id = $templateId;

            $version = new MailTemplateVersion();
            $version->template_id = $templateId;
            $version->version = 1;
            $version->layout_id = $layoutId;
            $version->schema_version = 1;
            $version->subject_translations = [
                'tr' => $purpose->getDefaultSubject('tr'),
                'en' => $purpose->getDefaultSubject('en'),
                'de' => $purpose->getDefaultSubject('de'),
            ];
            $version->preheader_translations = [
                'tr' => $purpose->getDefaultPreheader('tr'),
                'en' => $purpose->getDefaultPreheader('en'),
                'de' => $purpose->getDefaultPreheader('de'),
            ];
            $version->documents = [
                'tr' => $purpose->getDefaultDocument('tr'),
                'en' => $purpose->getDefaultDocument('en'),
                'de' => $purpose->getDefaultDocument('de'),
            ];
            $version->is_published = 1;
            $version->published_at = date('Y-m-d H:i:s');

            $versionId = $this->templateRepo->saveVersion($version);

            $template->published_version_id = $versionId;
            $template->draft_version_id = null;
            $this->templateRepo->save($template);

            $this->assignmentRepo->setAssignment($purposeId, $templateId, $tenantId);
        }
    }
}
