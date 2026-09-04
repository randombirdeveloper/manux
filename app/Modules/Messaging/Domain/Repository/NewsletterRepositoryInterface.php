<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Domain\Repository;

use App\Plugins\NewsletterPlugin\Entities\NewsletterCampaign;
use App\Plugins\NewsletterPlugin\Entities\NewsletterSubscriber;

interface NewsletterRepositoryInterface
{
    public function findCampaigns(int $limit = 50): array;

    public function saveCampaign(NewsletterCampaign $campaign): void;

    public function findSubscriberByEmail(string $email): ?NewsletterSubscriber;

    public function findSubscriberByToken(string $token): ?NewsletterSubscriber;

    public function saveSubscriber(NewsletterSubscriber $subscriber): void;

    public function countActiveSubscribers(): int;

    public function resolveRecipients(string $audience, ?int $roleId = null): array;
}
