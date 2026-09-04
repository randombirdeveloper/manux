<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\User;
use App\Modules\Messaging\Domain\Repository\NewsletterRepositoryInterface;
use App\Plugins\NewsletterPlugin\Entities\NewsletterCampaign;
use App\Plugins\NewsletterPlugin\Entities\NewsletterSubscriber;

class DatabaseNewsletterRepository implements NewsletterRepositoryInterface
{
    private EntityStoreInterface $entityStore;

    public function __construct(EntityStoreInterface|Connection|null $entityStoreOrConnection = null)
    {
        if ($entityStoreOrConnection instanceof EntityStoreInterface) {
            $this->entityStore = $entityStoreOrConnection;
        } elseif ($entityStoreOrConnection instanceof Connection) {
            $this->entityStore = new EntityManager($entityStoreOrConnection);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->entityStore = app(EntityStoreInterface::class);
        } else {
            $this->entityStore = new EntityManager();
        }
    }

    public function findCampaigns(int $limit = 50): array
    {
        return $this->entityStore->findBy(NewsletterCampaign::class, [], ['id' => 'DESC'], $limit);
    }

    public function saveCampaign(NewsletterCampaign $campaign): void
    {
        $this->entityStore->save($campaign);
    }

    public function findSubscriberByEmail(string $email): ?NewsletterSubscriber
    {
        $sub = $this->entityStore->findOneBy(NewsletterSubscriber::class, ['email' => strtolower(trim($email))]);
        return $sub instanceof NewsletterSubscriber ? $sub : null;
    }

    public function findSubscriberByToken(string $token): ?NewsletterSubscriber
    {
        $sub = $this->entityStore->findOneBy(NewsletterSubscriber::class, ['token' => trim($token)]);
        return $sub instanceof NewsletterSubscriber ? $sub : null;
    }

    public function saveSubscriber(NewsletterSubscriber $subscriber): void
    {
        $this->entityStore->save($subscriber);
    }

    public function countActiveSubscribers(): int
    {
        return count($this->entityStore->findBy(NewsletterSubscriber::class, ['is_active' => 1]));
    }

    public function resolveRecipients(string $audience, ?int $roleId = null): array
    {
        if ($audience === 'subscribers') {
            $subs = $this->entityStore->findBy(NewsletterSubscriber::class, ['is_active' => 1]);
            return array_map(static fn (NewsletterSubscriber $s): array => [
                'email' => $s->email,
                'name' => $s->name ?? '',
            ], $subs);
        }

        if ($audience === 'role' && $roleId !== null) {
            $users = $this->entityStore->findBy(User::class, [
                'role_id' => $roleId,
                'email' => ['!=', null],
            ]);
            $recipients = [];
            foreach ($users as $user) {
                if ($user instanceof User && !empty($user->email)) {
                    $recipients[] = [
                        'email' => (string)$user->email,
                        'name' => (string)($user->username ?? ''),
                    ];
                }
            }
            return $recipients;
        }

        $users = $this->entityStore->findBy(User::class, [
            'email' => ['!=', null],
        ]);
        $recipients = [];
        foreach ($users as $user) {
            if ($user instanceof User && !empty($user->email)) {
                $recipients[] = [
                    'email' => (string)$user->email,
                    'name' => (string)($user->username ?? ''),
                ];
            }
        }
        return $recipients;
    }
}
