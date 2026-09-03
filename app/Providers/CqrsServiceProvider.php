<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Application\Contracts\RealtimeStreamProviderInterface;
use App\Application\Contracts\SessionAuthenticatorInterface;
use App\Core\ServiceProvider;
use App\Cqrs\CommandBus;
use App\Cqrs\Commands\AcceptSolutionCommand;
use App\Cqrs\Commands\AcceptSolutionHandler;
use App\Cqrs\Commands\CreatePostCommand;
use App\Cqrs\Commands\CreatePostHandler;
use App\Cqrs\Commands\CreateThreadCommand;
use App\Cqrs\Commands\CreateThreadHandler;
use App\Cqrs\Commands\DeleteThreadCommand;
use App\Cqrs\Commands\DeleteThreadHandler;
use App\Cqrs\Commands\LoginUserCommand;
use App\Cqrs\Commands\LoginUserHandler;
use App\Cqrs\Commands\Reaction\AddPostReactionCommand;
use App\Cqrs\Commands\Reaction\AddPostReactionHandler;
use App\Cqrs\Commands\Reaction\RemovePostReactionCommand;
use App\Cqrs\Commands\Reaction\RemovePostReactionHandler;
use App\Cqrs\Commands\RecordThreadViewCommand;
use App\Cqrs\Commands\RecordThreadViewHandler;
use App\Cqrs\Commands\RegisterUserCommand;
use App\Cqrs\Commands\RegisterUserHandler;
use App\Cqrs\Commands\UpdateThreadCommand;
use App\Cqrs\Commands\UpdateThreadHandler;
use App\Cqrs\Outbox\OutboxDispatcher;
use App\Cqrs\Queries\GetThreadDetailHandler;
use App\Cqrs\Queries\GetThreadDetailQuery;
use App\Cqrs\Queries\GetThreadListHandler;
use App\Cqrs\Queries\GetThreadListQuery;
use App\Cqrs\Queries\Reaction\GetPostReactionSummaryHandler;
use App\Cqrs\Queries\Reaction\GetPostReactionSummaryQuery;
use App\Cqrs\Queries\Reaction\ListPostReactorsHandler;
use App\Cqrs\Queries\Reaction\ListPostReactorsQuery;
use App\Cqrs\QueryBus;
use App\Database\Connection;
use App\Domain\Repositories\PostReactionRepositoryInterface;
use App\I18n\Translator;
use App\Infrastructure\Http\PhpSessionAuthenticator;
use App\Settings\SettingsSchemaManager;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Application\Transaction\TransactionManagerInterface;
use App\Shared\Domain\Clock\ClockInterface;
use App\Shared\Infrastructure\Clock\SystemClock;
use App\Shared\Infrastructure\Persistence\DatabaseTransactionManager;
use App\Validation\Validator;

final class CqrsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->container->singleton(SessionAuthenticatorInterface::class, function () {
            return new PhpSessionAuthenticator();
        });

        $this->container->singleton(ClockInterface::class, function () {
            return new SystemClock();
        });

        $this->container->singleton(TransactionManagerInterface::class, function () {
            $connection = $this->container->get(Connection::class);
            $store = $this->container->has(EntityStoreInterface::class) ? $this->container->get(EntityStoreInterface::class) : null;
            return new DatabaseTransactionManager($connection, $store);
        });

        $this->container->singleton(CommandBus::class, function () {
            $entities = $this->container->get(EntityStoreInterface::class);
            $validator = new Validator($entities);
            $outbox = new OutboxDispatcher($entities);
            $translator = $this->container->get(Translator::class);
            $authorization = $this->container->get(PrincipalAuthorizationInterface::class);
            $session = $this->container->get(SessionAuthenticatorInterface::class);
            $txManager = $this->container->get(TransactionManagerInterface::class);

            $bus = new CommandBus($this->container, $entities, null, $txManager);
            $bus->register(CreateThreadCommand::class, new CreateThreadHandler($entities, $validator, $outbox));
            $bus->register(AcceptSolutionCommand::class, new AcceptSolutionHandler($entities, $outbox, $translator));
            $bus->register(CreatePostCommand::class, new CreatePostHandler($entities, $validator));
            $bus->register(UpdateThreadCommand::class, new UpdateThreadHandler($entities, $validator, $authorization, $outbox, $translator));
            $bus->register(DeleteThreadCommand::class, new DeleteThreadHandler($entities, $authorization, $outbox, $translator));
            $bus->register(RegisterUserCommand::class, new RegisterUserHandler($entities, $validator, new SettingsSchemaManager(), $session, $outbox, $translator));
            $bus->register(LoginUserCommand::class, new LoginUserHandler($entities, $validator, $session));
            $bus->register(RecordThreadViewCommand::class, new RecordThreadViewHandler($entities, $translator));

            if ($this->container->has(PostReactionRepositoryInterface::class)) {
                $reactionRepo = $this->container->get(PostReactionRepositoryInterface::class);
                $streamProvider = $this->container->has(RealtimeStreamProviderInterface::class)
                    ? $this->container->get(RealtimeStreamProviderInterface::class)
                    : null;
                $bus->register(AddPostReactionCommand::class, new AddPostReactionHandler($reactionRepo, $entities, $streamProvider));
                $bus->register(RemovePostReactionCommand::class, new RemovePostReactionHandler($reactionRepo, $entities, $streamProvider));
            }

            return $bus;
        });

        $this->container->singleton(CommandBusInterface::class, function () {
            return $this->container->get(CommandBus::class);
        });

        $this->container->singleton(QueryBus::class, function () {
            $entities = $this->container->get(EntityStoreInterface::class);
            $bus = new QueryBus($this->container);
            $bus->register(GetThreadListQuery::class, new GetThreadListHandler($entities));
            $bus->register(GetThreadDetailQuery::class, new GetThreadDetailHandler($entities));

            if ($this->container->has(PostReactionRepositoryInterface::class)) {
                $reactionRepo = $this->container->get(PostReactionRepositoryInterface::class);
                $bus->register(GetPostReactionSummaryQuery::class, new GetPostReactionSummaryHandler($reactionRepo));
                $bus->register(ListPostReactorsQuery::class, new ListPostReactorsHandler($reactionRepo));
            }

            return $bus;
        });

        $this->container->singleton(QueryBusInterface::class, function () {
            return $this->container->get(QueryBus::class);
        });
    }
}
