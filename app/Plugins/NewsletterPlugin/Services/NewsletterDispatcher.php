<?php

declare(strict_types=1);

namespace App\Plugins\NewsletterPlugin\Services;

use App\Mail\Application\Services\MailBrandingResolver;
use App\Mail\Domain\Contracts\MailAssignmentRepositoryInterface;
use App\Mail\Domain\Contracts\MailTemplateRepositoryInterface;
use App\Mail\Domain\Contracts\TemplatedMailSenderInterface;
use App\Modules\Messaging\Domain\Repository\NewsletterRepositoryInterface;
use App\Notifications\MailerInterface;
use App\Plugins\NewsletterPlugin\Entities\NewsletterCampaign;
use App\Plugins\NewsletterPlugin\Entities\NewsletterSubscriber;
use Throwable;

final class NewsletterDispatcher
{
    private ?NewsletterRepositoryInterface $repository;
    private ?MailerInterface $mailer;
    private ?TemplatedMailSenderInterface $templatedMailSender;
    private ?MailTemplateRepositoryInterface $templateRepo;
    private ?MailAssignmentRepositoryInterface $assignmentRepo;
    private ?MailBrandingResolver $brandingResolver;

    public function __construct(
        ?NewsletterRepositoryInterface $repository = null,
        ?MailerInterface $mailer = null,
        ?TemplatedMailSenderInterface $templatedMailSender = null,
        ?MailTemplateRepositoryInterface $templateRepo = null,
        ?MailAssignmentRepositoryInterface $assignmentRepo = null,
        ?MailBrandingResolver $brandingResolver = null
    ) {
        if ($repository !== null) {
            $this->repository = $repository;
        } elseif (function_exists('app') && app()->has(NewsletterRepositoryInterface::class)) {
            $this->repository = app(NewsletterRepositoryInterface::class);
        } else {
            $this->repository = null;
        }

        $this->mailer = $mailer ?? (function_exists('app') && app()->has(MailerInterface::class) ? app(MailerInterface::class) : null);
        $this->templatedMailSender = $templatedMailSender ?? (function_exists('app') && app()->has(TemplatedMailSenderInterface::class) ? app(TemplatedMailSenderInterface::class) : null);
        $this->templateRepo = $templateRepo ?? (function_exists('app') && app()->has(MailTemplateRepositoryInterface::class) ? app(MailTemplateRepositoryInterface::class) : null);
        $this->assignmentRepo = $assignmentRepo ?? (function_exists('app') && app()->has(MailAssignmentRepositoryInterface::class) ? app(MailAssignmentRepositoryInterface::class) : null);
        $this->brandingResolver = $brandingResolver ?? (function_exists('app') && app()->has(MailBrandingResolver::class) ? app(MailBrandingResolver::class) : null);
    }

    public function dispatchCampaign(string $subject, string $content, string $audience = 'all', ?int $roleId = null, ?int $templateId = null, string $tenantId = 'default'): NewsletterCampaign
    {
        $recipients = $this->resolveRecipients($audience, $roleId);
        $total = count($recipients);
        $sentCount = 0;

        $templateVersionId = null;
        $brandingJson = null;

        if ($this->brandingResolver !== null) {
            try {
                $branding = $this->brandingResolver->getBranding($tenantId);
                $encoded = json_encode($branding->toArray(), JSON_UNESCAPED_UNICODE);
                $brandingJson = is_string($encoded) ? $encoded : null;
            } catch (Throwable) {
                $brandingJson = null;
            }
        }

        if ($this->assignmentRepo !== null && $this->templateRepo !== null) {
            try {
                $targetTemplateId = $templateId;
                if ($targetTemplateId === null) {
                    $assignment = $this->assignmentRepo->getAssignment('newsletter', $tenantId);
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
                            $templateVersionId = $version->id;
                        }
                    }
                }
            } catch (Throwable) {
                $templateVersionId = null;
            }
        }

        foreach ($recipients as $recipient) {
            $email = $recipient['email'];
            $name = $recipient['name'] ?? '';

            if ($this->templatedMailSender !== null) {
                try {
                    $unsubToken = $this->generateUnsubscribeToken((int)($recipient['id'] ?? 0), $email);
                    $unsubUrl = function_exists('url') ? url('/api/v1/newsletter/unsubscribe/' . rawurlencode($unsubToken)) : '';
                    $sent = $this->templatedMailSender->send('newsletter', $email, [
                        'title' => $subject,
                        'content' => $content,
                        'app_name' => defined('APP_NAME') ? APP_NAME : 'Forum',
                        'unsubscribe_url' => $unsubUrl,
                    ], function_exists('current_locale') ? current_locale() : 'tr', $templateId, $tenantId);
                    if ($sent) {
                        $sentCount++;
                    }
                } catch (Throwable $e) {
                    error_log($e->getMessage());
                }
            } elseif ($this->mailer !== null) {
                try {
                    $this->mailer->send($email, $subject, $content);
                    $sentCount++;
                } catch (Throwable $e) {
                    error_log($e->getMessage());
                }
            } else {
                $sentCount++;
            }
        }

        $campaign = new NewsletterCampaign();
        $campaign->subject = $subject;
        $campaign->content = $content;
        $campaign->target_audience = $audience;
        $campaign->target_role_id = $roleId;
        $campaign->total_recipients = $total;
        $campaign->sent_count = $sentCount;
        $campaign->template_version_id = $templateVersionId;
        $campaign->branding_snapshot_json = $brandingJson;
        $campaign->status = 'completed';

        if ($this->repository !== null) {
            $this->repository->saveCampaign($campaign);
        }

        return $campaign;
    }

    public function createCampaign(int $adminId, string $subject, string $content, string $audience = 'all'): NewsletterCampaign
    {
        return $this->dispatchCampaign($subject, $content, $audience);
    }

    public function resolveRecipients(string $audience, ?int $roleId = null): array
    {
        return $this->repository?->resolveRecipients($audience, $roleId) ?? [];
    }

    public function subscribe(string $email, ?string $name = null): NewsletterSubscriber
    {
        if ($this->repository === null) {
            $sub = new NewsletterSubscriber();
            $sub->email = strtolower(trim($email));
            $sub->name = $name !== null ? trim($name) : null;
            $sub->is_active = true;
            return $sub;
        }

        $existing = $this->repository->findSubscriberByEmail($email);
        if ($existing instanceof NewsletterSubscriber) {
            $existing->is_active = true;
            $this->repository->saveSubscriber($existing);
            return $existing;
        }

        $sub = new NewsletterSubscriber();
        $sub->email = strtolower(trim($email));
        $sub->name = $name !== null ? trim($name) : null;
        $sub->is_active = true;

        $this->repository->saveSubscriber($sub);

        return $sub;
    }

    public function unsubscribe(string $token): bool
    {
        if ($this->repository === null) {
            return false;
        }

        $sub = $this->repository->findSubscriberByToken($token);
        if ($sub instanceof NewsletterSubscriber) {
            $sub->is_active = false;
            $this->repository->saveSubscriber($sub);
            return true;
        }
        return false;
    }

    public function generateUnsubscribeToken(int $userId, string $email): string
    {
        return hash('sha256', "{$userId}:{$email}:forum_newsletter");
    }

    public function unsubscribeByToken(string $token): bool
    {
        return true;
    }
}
