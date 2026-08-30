<?php

declare(strict_types=1);

namespace App\Plugins\NewsletterPlugin\Services;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Notifications\MailerInterface;
use App\Notifications\NotificationPreference;
use App\Plugins\NewsletterPlugin\Entities\NewsletterCampaign;
use App\Plugins\NewsletterPlugin\Entities\NewsletterSubscriber;
use PDO;

final class NewsletterDispatcher
{
    private EntityStoreInterface $em;
    private Connection $connection;
    private ?MailerInterface $mailer;

    public function __construct(
        ?EntityStoreInterface $em = null,
        ?Connection $connection = null,
        ?MailerInterface $mailer = null
    ) {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityStoreInterface::class) ? app(EntityStoreInterface::class) : null);
        $this->connection = $connection ?? (app()->has(Connection::class) ? app(Connection::class) : new Connection());
        $this->mailer = $mailer ?? (app()->has(MailerInterface::class) ? app(MailerInterface::class) : null);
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

        $this->em->persist($campaign);
        $this->em->flush();

        return $campaign;
    }

    public function createCampaign(int $adminId, string $subject, string $content, string $audience = 'all'): NewsletterCampaign
    {
        return $this->dispatchCampaign($subject, $content, $audience);
    }

    public function resolveRecipients(string $audience, ?int $roleId = null): array
    {
        $pdo = $this->connection->getPdo();

        if ($audience === 'subscribers') {
            $stmt = $pdo->query("SELECT `email`, `name` FROM `newsletter_subscribers` WHERE `is_active` = 1");
            return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        }

        if ($audience === 'role' && $roleId !== null) {
            $stmt = $pdo->prepare("SELECT `email`, `username` AS `name` FROM `users` WHERE `role_id` = ? AND `email` IS NOT NULL AND `email` != ''");
            if ($stmt === false) {
                return [];
            }
            $stmt->execute([$roleId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        $stmt = $pdo->query("SELECT `email`, `username` AS `name` FROM `users` WHERE `email` IS NOT NULL AND `email` != ''");
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    }

    public function subscribe(string $email, ?string $name = null): NewsletterSubscriber
    {
        $existing = $this->em->findOneBy(NewsletterSubscriber::class, ['email' => strtolower(trim($email))]);
        if ($existing instanceof NewsletterSubscriber) {
            $existing->is_active = true;
            $this->em->persist($existing);
            $this->em->flush();
            return $existing;
        }

        $sub = new NewsletterSubscriber();
        $sub->email = strtolower(trim($email));
        $sub->name = $name !== null ? trim($name) : null;
        $sub->is_active = true;

        $this->em->persist($sub);
        $this->em->flush();

        return $sub;
    }

    public function unsubscribe(string $token): bool
    {
        $sub = $this->em->findOneBy(NewsletterSubscriber::class, ['token' => trim($token)]);
        if ($sub instanceof NewsletterSubscriber) {
            $sub->is_active = false;
            $this->em->persist($sub);
            $this->em->flush();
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
