<?php

declare(strict_types=1);

namespace App\Mail\Application\Services;

use App\Mail\Domain\Contracts\MailAssignmentRepositoryInterface;
use App\Mail\Domain\Contracts\MailRendererInterface;
use App\Mail\Domain\Contracts\MailTemplateRepositoryInterface;
use App\Mail\Domain\Contracts\TemplatedMailSenderInterface;
use App\Mail\Domain\ValueObjects\MailRenderRequest;
use App\Notifications\MailerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Throwable;

class TemplatedMailSender implements TemplatedMailSenderInterface
{
    private LoggerInterface $logger;

    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly MailRendererInterface $renderer,
        private readonly MailRegistry $registry,
        private readonly MailTemplateRepositoryInterface $templateRepo,
        private readonly MailAssignmentRepositoryInterface $assignmentRepo,
        ?LoggerInterface $logger = null
    ) {
        $this->logger = $logger ?? new NullLogger();
    }

    public function send(
        string $purpose,
        string|array $to,
        array $data = [],
        ?string $locale = null,
        ?int $templateId = null,
        string $tenantId = 'default',
        array $headers = []
    ): bool {
        if (!$this->mailer->isEnabled()) {
            return false;
        }

        $resolvedLocale = $locale ?? (function_exists('current_locale') ? current_locale() : 'tr');

        try {
            $renderRequest = $this->resolveRenderRequest($purpose, $data, $resolvedLocale, $templateId, $tenantId);
            $rendered = $this->renderer->render($renderRequest);

            $recipients = is_array($to) ? $to : [$to];
            $allSuccess = true;

            foreach ($recipients as $recipient) {
                $email = is_string($recipient) ? trim($recipient) : '';
                if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                    $allSuccess = false;
                    continue;
                }

                $sent = $this->mailer->send($email, $rendered->subject, $rendered->htmlBody, $headers);
                if (!$sent) {
                    $allSuccess = false;
                }
            }

            return $allSuccess;
        } catch (Throwable $e) {
            $this->logger->error(__('errors.mail_delivery_failed'), [
                'purpose' => $purpose,
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);
            return false;
        }
    }

    private function resolveRenderRequest(
        string $purpose,
        array $data,
        string $locale,
        ?int $templateId,
        string $tenantId
    ): MailRenderRequest {
        $purposeObj = $this->registry->hasPurpose($purpose) ? $this->registry->getPurpose($purpose) : null;
        $layoutId = $purposeObj?->getDefaultLayoutId() ?? 'minimal';
        $document = $purposeObj?->getDefaultDocument($locale) ?? [];
        $subject = $purposeObj?->getDefaultSubject($locale) ?? null;
        $preheader = $purposeObj?->getDefaultPreheader($locale) ?? null;

        $targetTemplateId = $templateId;
        if ($targetTemplateId === null) {
            $assignment = $this->assignmentRepo->getAssignment($purpose, $tenantId);
            if ($assignment !== null) {
                $targetTemplateId = $assignment->template_id;
            }
        }

        if ($targetTemplateId !== null) {
            $template = $this->templateRepo->findById($targetTemplateId);
            if ($template !== null && $template->id !== null) {
                $version = $this->templateRepo->findActiveVersion($template->id)
                    ?? $this->templateRepo->findDraftVersion($template->id);

                if ($version !== null) {
                    $layoutId = $version->layout_id;
                    $document = $version->getDocument($locale);
                    $subject = $version->getSubject($locale);
                    $preheader = $version->getPreheader($locale);
                }
            }
        } else {
            $systemTemplates = $this->templateRepo->findByPurpose($purpose, $tenantId);
            if (!empty($systemTemplates)) {
                $systemTemplate = $systemTemplates[0];
                if ($systemTemplate->id !== null) {
                    $version = $this->templateRepo->findActiveVersion($systemTemplate->id)
                        ?? $this->templateRepo->findDraftVersion($systemTemplate->id);

                    if ($version !== null) {
                        $layoutId = $version->layout_id;
                        $document = $version->getDocument($locale);
                        $subject = $version->getSubject($locale);
                        $preheader = $version->getPreheader($locale);
                    }
                }
            }
        }

        return new MailRenderRequest(
            layoutId: $layoutId,
            document: $document,
            purpose: $purpose,
            variables: $data,
            locale: $locale,
            tenantId: $tenantId,
            subject: $subject,
            preheader: $preheader,
            isPreview: false
        );
    }
}
