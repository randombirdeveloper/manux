<?php

declare(strict_types=1);

namespace App\Plugins\NewsletterPlugin\Services;

use App\Modules\Messaging\Domain\Repository\NewsletterRepositoryInterface;
use App\Notifications\MailerInterface;
use App\Plugins\NewsletterPlugin\Entities\NewsletterCampaign;
use App\Plugins\NewsletterPlugin\Entities\NewsletterSubscriber;

final class NewsletterDispatcher
{
    private ?NewsletterRepositoryInterface $repository;
    private ?MailerInterface $mailer;

    public function __construct(
        ?NewsletterRepositoryInterface $repository = null,
        ?MailerInterface $mailer = null
    ) {
        if ($repository !== null) {
            $this->repository = $repository;
        } elseif (function_exists('app') && app()->has(NewsletterRepositoryInterface::class)) {
            $this->repository = app(NewsletterRepositoryInterface::class);
        } else {
            $this->repository = null;
        }

        $this->mailer = $mailer ?? (function_exists('app') && app()->has(MailerInterface::class) ? app(MailerInterface::class) : null);
    }

    public function dispatchCampaign(string $subject, string $content, string $audience = 'all', ?int $roleId = null): NewsletterCampaign
    {
        $recipients = $this->resolveRecipients($audience, $roleId);
        $total = count($recipients);
        $sentCount = 0;

        foreach ($recipients as $recipient) {
            $email = $recipient['email'];
            $name = $recipient['name'] ?? '';

            if ($this->mailer !== null) {
                try {
                    $this->mailer->send($email, $subject, $content);
                    $sentCount++;
                } catch (\Throwable $e) {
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
        $campaign->status = 'completed';

        $this->repository->saveCampaign($campaign);

        return $campaign;
    }

    public function createCampaign(int $adminId, string $subject, string $content, string $audience = 'all'): NewsletterCampaign
    {
        return $this->dispatchCampaign($subject, $content, $audience);
    }

    public function resolveRecipients(string $audience, ?int $roleId = null): array
    {
        return $this->repository->resolveRecipients($audience, $roleId);
    }

    public function subscribe(string $email, ?string $name = null): NewsletterSubscriber
    {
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
