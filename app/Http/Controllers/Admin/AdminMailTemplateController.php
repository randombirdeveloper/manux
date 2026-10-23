<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Mail\Application\Services\MailRegistry;
use App\Mail\Application\Services\MailTemplateService;
use App\Mail\Application\Services\TemplatedMailSender;
use Throwable;

class AdminMailTemplateController extends AbstractAdminController
{
    public function __construct(
        private readonly MailTemplateService $templateService,
        private readonly MailRegistry $registry,
        private readonly TemplatedMailSender $sender,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $tenantId = 'default';
        $this->templateService->ensureDefaultTemplates($tenantId);

        return $this->render('admin/mail-templates/index', [
            'pageTitle' => $this->trans('mail_templates.title'),
            'activeRoute' => 'mail_templates',
            'templates' => $this->templateService->getTemplates($tenantId),
            'assignments' => $this->templateService->getAssignments($tenantId),
            'purposes' => $this->registry->getPurposes(),
            'layouts' => $this->registry->getLayouts(),
            'activeTab' => (string)($request->getQueryParams()['tab'] ?? 'templates'),
        ]);
    }

    public function create(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $name = trim((string)($body['name'] ?? ''));
        $purpose = trim((string)($body['purpose'] ?? ''));
        $layoutId = trim((string)($body['layout_id'] ?? 'minimal'));
        $userId = $this->getAuthenticatedUserId($request);

        if ($name === '' || $purpose === '') {
            $this->flashError($this->trans('mail_templates.validation_error'));
            return $this->redirectRoute('admin.mail_templates');
        }

        try {
            $template = $this->templateService->createTemplate($name, $purpose, $layoutId, 'default', $userId);
            $this->flashSuccess($this->trans('mail_templates.draft_saved'));
            return $this->redirectRoute('admin.mail_templates.edit', ['id' => (string)$template->id]);
        } catch (Throwable $e) {
            $this->flashError($e->getMessage());
            return $this->redirectRoute('admin.mail_templates');
        }
    }

    public function edit(Psr7Request $request): Psr7Response
    {
        $id = (int)($request->getAttribute('id') ?? 0);
        $template = $this->templateService->getTemplate($id);
        if ($template === null) {
            $this->flashError($this->trans('errors.not_found'));
            return $this->redirectRoute('admin.mail_templates');
        }

        $draftVersion = $this->templateService->getDraftVersion($id);
        $currentVersion = $draftVersion ?? $this->templateService->getActiveVersion($id);
        $currentLocale = (string)($request->getQueryParams()['lang'] ?? (function_exists('current_locale') ? current_locale() : 'tr'));

        $purposeObj = $this->registry->hasPurpose($template->purpose) ? $this->registry->getPurpose($template->purpose) : null;
        $displayName = ($template->isSystem() && $purposeObj !== null) ? $purposeObj->getName() : $this->trans($template->name);

        return $this->render('admin/mail-templates/editor', [
            'pageTitle' => $this->trans('mail_templates.edit_template') . ' - ' . $displayName,
            'activeRoute' => 'mail_templates',
            'template' => $template,
            'version' => $currentVersion,
            'isDraft' => $draftVersion !== null,
            'purposes' => $this->registry->getPurposes(),
            'layouts' => $this->registry->getLayouts(),
            'blocksCatalog' => $this->registry->getBlockSchemaCatalog(),
            'purposeObj' => $purposeObj,
            'currentLocale' => $currentLocale,
        ]);
    }

    public function saveDraft(Psr7Request $request): Psr7Response
    {
        $id = (int)($request->getAttribute('id') ?? 0);
        $body = $this->getRequestBody($request);

        try {
            $version = $this->templateService->saveDraft(
                $id,
                (string)($body['layout_id'] ?? 'minimal'),
                is_array($body['subject_translations'] ?? null) ? $body['subject_translations'] : [],
                is_array($body['preheader_translations'] ?? null) ? $body['preheader_translations'] : null,
                is_array($body['documents'] ?? null) ? $body['documents'] : [],
                $this->getAuthenticatedUserId($request)
            );

            return $this->json([
                'success' => true,
                'message' => $this->trans('mail_templates.draft_saved'),
                'version_id' => $version->id,
                'version' => $version->version,
            ]);
        } catch (Throwable $e) {
            return $this->json(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    public function publish(Psr7Request $request): Psr7Response
    {
        $id = (int)($request->getAttribute('id') ?? 0);
        $userId = $this->getAuthenticatedUserId($request);
        $body = $this->getRequestBody($request);

        if (!empty($body['documents'])) {
            $this->templateService->saveDraft(
                $id,
                (string)($body['layout_id'] ?? 'minimal'),
                is_array($body['subject_translations'] ?? null) ? $body['subject_translations'] : [],
                is_array($body['preheader_translations'] ?? null) ? $body['preheader_translations'] : null,
                is_array($body['documents'] ?? null) ? $body['documents'] : [],
                $userId
            );
        }

        try {
            $version = $this->templateService->publishDraft($id, $userId);
            return $this->json([
                'success' => true,
                'message' => $this->trans('mail_templates.published_success'),
                'version_id' => $version->id,
                'version' => $version->version,
            ]);
        } catch (Throwable $e) {
            return $this->json(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    public function duplicate(Psr7Request $request): Psr7Response
    {
        $id = (int)($request->getAttribute('id') ?? 0);
        try {
            $newTemplate = $this->templateService->duplicateTemplate($id, $this->getAuthenticatedUserId($request));
            $this->flashSuccess($this->trans('mail_templates.duplicated_success'));
            return $this->redirectRoute('admin.mail_templates.edit', ['id' => (string)$newTemplate->id]);
        } catch (Throwable $e) {
            $this->flashError($e->getMessage());
            return $this->redirectRoute('admin.mail_templates');
        }
    }

    public function delete(Psr7Request $request): Psr7Response
    {
        $id = (int)($request->getAttribute('id') ?? 0);
        try {
            if ($this->templateService->deleteTemplate($id, 'default')) {
                $this->flashSuccess($this->trans('mail_templates.deleted_success'));
            } else {
                $this->flashError($this->trans('errors.not_found'));
            }
        } catch (Throwable $e) {
            $this->flashError($e->getMessage());
        }
        return $this->redirectRoute('admin.mail_templates');
    }

    public function assign(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $assignments = is_array($body['assignments'] ?? null) ? $body['assignments'] : [];

        try {
            foreach ($assignments as $purpose => $templateId) {
                if (is_numeric($templateId) && (int)$templateId > 0) {
                    $this->templateService->setAssignment((string)$purpose, (int)$templateId, 'default');
                }
            }
            $this->flashSuccess($this->trans('mail_templates.assignments_saved'));
        } catch (Throwable $e) {
            $this->flashError($e->getMessage());
        }

        return $this->redirectRoute('admin.mail_templates', ['tab' => 'assignments']);
    }

    public function preview(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        try {
            $rendered = $this->templateService->preview(
                (string)($body['purpose'] ?? 'password_reset'),
                (string)($body['layout_id'] ?? 'minimal'),
                is_array($body['document'] ?? null) ? $body['document'] : [],
                is_array($body['subject_translations'] ?? null) ? $body['subject_translations'] : [],
                is_array($body['preheader_translations'] ?? null) ? $body['preheader_translations'] : null,
                is_array($body['sample_data'] ?? null) ? $body['sample_data'] : [],
                (string)($body['locale'] ?? 'tr'),
                'default'
            );

            return $this->json([
                'success' => true,
                'subject' => $rendered->subject,
                'preheader' => $rendered->preheader,
                'html' => $rendered->htmlBody,
                'plain_text' => $rendered->plainTextBody,
            ]);
        } catch (Throwable $e) {
            return $this->json(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    public function sendTest(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $recipient = trim((string)($body['recipient'] ?? ''));
        $purpose = trim((string)($body['purpose'] ?? 'mail_test'));
        $templateId = !empty($body['template_id']) ? (int)$body['template_id'] : null;
        $locale = (string)($body['locale'] ?? 'tr');

        if ($recipient === '' || filter_var($recipient, FILTER_VALIDATE_EMAIL) === false) {
            return $this->json([
                'success' => false,
                'message' => $this->trans('validation.email', ['field' => $this->trans('mail_templates.recipient_email')]),
            ], 400);
        }

        $purposeObj = $this->registry->hasPurpose($purpose) ? $this->registry->getPurpose($purpose) : null;
        $success = $this->sender->send(
            purpose: $purpose,
            to: $recipient,
            data: $purposeObj ? $purposeObj->getSampleData($locale) : [],
            locale: $locale,
            templateId: $templateId
        );

        if ($success) {
            return $this->json(['success' => true, 'message' => $this->trans('mail_templates.test_sent_success')]);
        }

        return $this->json(['success' => false, 'message' => $this->trans('mail_templates.test_sent_failed')], 500);
    }
}
