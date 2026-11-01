<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Application\Contracts\EntityStoreInterface;
use App\Cqrs\Commands\Conversation\SendMessageCommand;
use App\Cqrs\Commands\Conversation\SendMessageHandler;
use App\Cqrs\Commands\Conversation\StartConversationCommand;
use App\Cqrs\Commands\Conversation\StartConversationHandler;
use App\Domain\Entities\Conversation;
use App\Domain\Entities\ConversationMessage;
use App\Domain\Entities\User;
use App\Modules\Messaging\Domain\Repository\ConversationMessageRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\ConversationRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use PHPUnit\Framework\TestCase;

class CqrsConversationCommandHandlerTest extends TestCase
{
    private ConversationRepositoryInterface $convRepo;
    private UserRepositoryInterface $userRepo;
    private ConversationMessageRepositoryInterface $msgRepo;

    protected function setUp(): void
    {
        $this->convRepo = new class () implements ConversationRepositoryInterface {
            public array $items = [];
            private int $autoId = 1;

            public function find(int $id): ?Conversation
            {
                return $this->items[$id] ?? null;
            }

            public function findAll(): array
            {
                return array_values($this->items);
            }

            public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
            {
                return array_values($this->items);
            }

            public function findOneBy(array $criteria): ?Conversation
            {
                $all = $this->findAll();
                return $all[0] ?? null;
            }

            public function save(object $entity): void
            {
                assert($entity instanceof Conversation);
                if ($entity->id === null) {
                    $entity->id = $this->autoId++;
                }
                $this->items[$entity->id] = $entity;
            }

            public function delete(object $entity): void
            {
                assert($entity instanceof Conversation);
                unset($this->items[$entity->id]);
            }

            public function findByUser(int $userId, int $limit = 20, int $offset = 0): array
            {
                return array_values(array_filter($this->items, fn (Conversation $c) => $c->creator_id === $userId));
            }

            public function findByParticipants(int $userOneId, int $userTwoId): ?Conversation
            {
                return $this->findOneBy([]);
            }
        };

        $this->userRepo = new class () implements UserRepositoryInterface {
            public array $users = [];

            public function find(int $id): ?User
            {
                return $this->users[$id] ?? null;
            }

            public function findAll(): array
            {
                return array_values($this->users);
            }

            public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
            {
                return array_values($this->users);
            }

            public function findOneBy(array $criteria): ?User
            {
                return $this->findAll()[0] ?? null;
            }

            public function save(object $entity): void
            {
                assert($entity instanceof User);
                $this->users[$entity->id ?? 1] = $entity;
            }

            public function delete(object $entity): void
            {
                assert($entity instanceof User);
                unset($this->users[$entity->id ?? 1]);
            }

            public function findByEmail(string $email): ?User
            {
                return null;
            }

            public function findByUsername(string $username): ?User
            {
                return null;
            }

            public function count(array $criteria = []): int
            {
                return count($this->users);
            }
        };

        $user = new User();
        $user->id = 2;
        $user->username = 'alice';
        $this->userRepo->save($user);

        $this->msgRepo = new class () implements ConversationMessageRepositoryInterface {
            public array $messages = [];
            private int $autoId = 1;
            public function find(int $id): ?ConversationMessage
            {
                return $this->messages[$id] ?? null;
            }
            public function findAll(): array
            {
                return array_values($this->messages);
            }
            public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
            {
                $res = [];
                foreach ($this->messages as $m) {
                    $match = true;
                    foreach ($criteria as $k => $v) {
                        if (($m->{$k} ?? null) !== $v) {
                            $match = false;
                            break;
                        }
                    }
                    if ($match) {
                        $res[] = $m;
                    }
                }
                return $res;
            }
            public function findOneBy(array $criteria): ?ConversationMessage
            {
                return $this->findBy($criteria)[0] ?? null;
            }
            public function save(ConversationMessage $message): void
            {
                if (empty($message->id)) {
                    $message->id = $this->autoId++;
                }
                $this->messages[$message->id] = $message;
            }
            public function findByConversation(int $conversationId, int $limit = 50, int $offset = 0): array
            {
                return $this->findBy(['conversation_id' => $conversationId]);
            }
            public function markAsRead(int $conversationId, int $userId): void
            {
            }
        };
    }

    public function testStartConversationSuccessfully(): void
    {
        $handler = new StartConversationHandler($this->convRepo, $this->userRepo, $this->msgRepo);
        $command = new StartConversationCommand(1, 2, 'Project Collaboration', 'Hello Alice!');

        $conv = $handler->handle($command);

        $this->assertInstanceOf(Conversation::class, $conv);
        $this->assertSame('Project Collaboration', $conv->title);
        $this->assertSame(1, $conv->creator_id);
    }

    public function testStartConversationRecipientNotFound(): void
    {
        $handler = new StartConversationHandler($this->convRepo, $this->userRepo, $this->msgRepo);
        $command = new StartConversationCommand(1, 999, 'Hello', 'Message');

        $this->expectException(NotFoundException::class);
        $handler->handle($command);
    }

    public function testSendMessageSuccessfully(): void
    {
        $startHandler = new StartConversationHandler($this->convRepo, $this->userRepo, $this->msgRepo);
        $conv = $startHandler->handle(new StartConversationCommand(1, 2, 'Chat', 'Initial message'));

        $sendHandler = new SendMessageHandler($this->convRepo, $this->msgRepo);
        $msg = $sendHandler->handle(new SendMessageCommand((int)$conv->id, 1, 'Follow-up message'));

        $this->assertInstanceOf(ConversationMessage::class, $msg);
        $this->assertSame('Follow-up message', $msg->message);
        $this->assertSame((int)$conv->id, $msg->conversation_id);
    }

    public function testSendMessageValidationFailure(): void
    {
        $sendHandler = new SendMessageHandler($this->convRepo, $this->msgRepo);

        $this->expectException(ValidationException::class);
        $sendHandler->handle(new SendMessageCommand(1, 1, ''));
    }
}
