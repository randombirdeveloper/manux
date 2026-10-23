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
use App\Cqrs\Queries\GetConversationMessagesHandler;
use App\Cqrs\Queries\GetConversationMessagesQuery;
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
use App\Modules\Engagement\Domain\Repository\PostReactionRepositoryInterface;
use App\Modules\Forum\Application\Query\GetForumStatsQuery;
use App\Modules\Forum\Application\Query\GetForumStatsQueryHandler;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadPrefixRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\ConversationMessageRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\NotificationRepositoryInterface;
use App\Modules\Operations\Domain\Repository\AuditLogRepositoryInterface;
use App\Modules\Operations\Domain\Repository\OutboxRepositoryInterface;
use App\I18n\Translator;
use App\Cqrs\Commands\BanUserCommand;
use App\Cqrs\Commands\BanUserHandler;
use App\Cqrs\Commands\LockThreadCommand;
use App\Cqrs\Commands\LockThreadHandler;
use App\Logging\Logger;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Application\Bus\Middleware\AuditMiddleware;
use App\Shared\Application\Bus\Middleware\IdempotencyMiddleware;
use App\Shared\Application\Bus\Middleware\MetricsMiddleware;
use App\Shared\Application\Bus\Middleware\TransactionMiddleware;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Application\Transaction\TransactionManagerInterface;
use App\Shared\Domain\Clock\ClockInterface;
use App\Shared\Infrastructure\Clock\SystemClock;
use App\Infrastructure\Http\PhpSessionAuthenticator;
use App\Settings\SettingsSchemaManager;
use App\Shared\Infrastructure\Persistence\DatabaseTransactionManager;
use App\Validation\Validator;

final class CqrsServiceProvider extends ServiceProvider
{
    public function register(?\Framework\Contracts\Extension\RegistrationContext $context = null): void
    {
        if ($context instanceof \App\Core\Container) {
            $this->container = $context;
        }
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
            $threads = $this->container->get(ThreadRepositoryInterface::class);
            $posts = $this->container->get(PostRepositoryInterface::class);
            $users = $this->container->get(UserRepositoryInterface::class);
            $prefixes = $this->container->has(ThreadPrefixRepositoryInterface::class) ? $this->container->get(ThreadPrefixRepositoryInterface::class) : null;
            $outboxRepo = $this->container->get(OutboxRepositoryInterface::class);
            $auditLogs = $this->container->get(AuditLogRepositoryInterface::class);
            $notifications = $this->container->has(NotificationRepositoryInterface::class) ? $this->container->get(NotificationRepositoryInterface::class) : null;
            $categories = $this->container->has(CategoryRepositoryInterface::class) ? $this->container->get(CategoryRepositoryInterface::class) : null;

            $validator = $this->container->has(Validator::class) ? $this->container->get(Validator::class) : new Validator();
            $outbox = new OutboxDispatcher($outboxRepo);
            $translator = $this->container->get(Translator::class);
            $authorization = $this->container->get(PrincipalAuthorizationInterface::class);
            $session = $this->container->get(SessionAuthenticatorInterface::class);
            $txManager = $this->container->get(TransactionManagerInterface::class);
            $logger = $this->container->has(Logger::class) ? $this->container->get(Logger::class) : null;
            $clock = $this->container->get(ClockInterface::class);

            $bus = new CommandBus($this->container, null, $logger, $txManager);
            $bus->pipe(new IdempotencyMiddleware());
            if ($logger !== null) {
                $bus->pipe(new MetricsMiddleware($logger));
            }
            $bus->pipe(new TransactionMiddleware($txManager));
            $bus->pipe(new AuditMiddleware($auditLogs, $logger, $clock));

            $bus->register(CreateThreadCommand::class, new CreateThreadHandler($threads, $validator, $outbox, $posts, $prefixes));
            $bus->register(AcceptSolutionCommand::class, new AcceptSolutionHandler($posts, $threads, $users, $outbox, $translator, 15, $categories));
            $bus->register(CreatePostCommand::class, new CreatePostHandler($posts, $validator, $threads));
            $bus->register(UpdateThreadCommand::class, new UpdateThreadHandler($threads, $validator, $authorization, $outbox, $translator, $prefixes, $posts));
            $bus->register(DeleteThreadCommand::class, new DeleteThreadHandler($threads, $authorization, $outbox, $translator));
            $bus->register(RegisterUserCommand::class, new RegisterUserHandler($users, $validator, new SettingsSchemaManager(), $session, $outbox, $translator));
            $bus->register(LoginUserCommand::class, new LoginUserHandler($users, $validator, $session));
            $bus->register(RecordThreadViewCommand::class, new RecordThreadViewHandler($threads, $translator));
            $bus->register(LockThreadCommand::class, new LockThreadHandler($threads));
            $bus->register(BanUserCommand::class, new BanUserHandler($users));

            $redirects = $this->container->has(\App\Modules\Forum\Domain\Repository\ThreadRedirectRepositoryInterface::class)
                ? $this->container->get(\App\Modules\Forum\Domain\Repository\ThreadRedirectRepositoryInterface::class)
                : null;
            $bus->register(\App\Cqrs\Commands\MergeThreadsCommand::class, new \App\Cqrs\Commands\MergeThreadsHandler($threads, $posts, $redirects, $outbox));
            $bus->register(\App\Cqrs\Commands\MoveThreadCommand::class, new \App\Cqrs\Commands\MoveThreadHandler($threads, $categories, $outbox));
            $bus->register(\App\Cqrs\Commands\SplitThreadCommand::class, new \App\Cqrs\Commands\SplitThreadHandler($threads, $posts, $outbox));

            $bus->register(\App\Cqrs\Commands\Badge\CreateBadgeCommand::class, \App\Cqrs\Commands\Badge\CreateBadgeHandler::class);
            $bus->register(\App\Cqrs\Commands\Badge\UpdateBadgeCommand::class, \App\Cqrs\Commands\Badge\UpdateBadgeHandler::class);
            $bus->register(\App\Cqrs\Commands\Badge\DeleteBadgeCommand::class, \App\Cqrs\Commands\Badge\DeleteBadgeHandler::class);

            $bus->register(\App\Cqrs\Commands\Category\CreateCategoryCommand::class, \App\Cqrs\Commands\Category\CreateCategoryHandler::class);
            $bus->register(\App\Cqrs\Commands\Category\UpdateCategoryCommand::class, \App\Cqrs\Commands\Category\UpdateCategoryHandler::class);
            $bus->register(\App\Cqrs\Commands\Category\DeleteCategoryCommand::class, \App\Cqrs\Commands\Category\DeleteCategoryHandler::class);

            $bus->register(\App\Cqrs\Commands\Tag\CreateTagCommand::class, \App\Cqrs\Commands\Tag\CreateTagHandler::class);
            $bus->register(\App\Cqrs\Commands\Tag\UpdateTagCommand::class, \App\Cqrs\Commands\Tag\UpdateTagHandler::class);
            $bus->register(\App\Cqrs\Commands\Tag\DeleteTagCommand::class, \App\Cqrs\Commands\Tag\DeleteTagHandler::class);

            $bus->register(\App\Cqrs\Commands\ThreadPrefix\CreateThreadPrefixCommand::class, \App\Cqrs\Commands\ThreadPrefix\CreateThreadPrefixHandler::class);
            $bus->register(\App\Cqrs\Commands\ThreadPrefix\UpdateThreadPrefixCommand::class, \App\Cqrs\Commands\ThreadPrefix\UpdateThreadPrefixHandler::class);
            $bus->register(\App\Cqrs\Commands\ThreadPrefix\DeleteThreadPrefixCommand::class, \App\Cqrs\Commands\ThreadPrefix\DeleteThreadPrefixHandler::class);

            $bus->register(\App\Cqrs\Commands\Notification\MarkNotificationReadCommand::class, \App\Cqrs\Commands\Notification\MarkNotificationReadHandler::class);
            $bus->register(\App\Cqrs\Commands\Notification\MarkAllNotificationsReadCommand::class, \App\Cqrs\Commands\Notification\MarkAllNotificationsReadHandler::class);

            $bus->register(\App\Cqrs\Commands\Bookmark\ToggleBookmarkCommand::class, \App\Cqrs\Commands\Bookmark\ToggleBookmarkHandler::class);
            $bus->register(\App\Cqrs\Commands\Subscription\ToggleSubscriptionCommand::class, \App\Cqrs\Commands\Subscription\ToggleSubscriptionHandler::class);
            $bus->register(\App\Cqrs\Commands\Vote\CastVoteCommand::class, \App\Cqrs\Commands\Vote\CastVoteHandler::class);

            $bus->register(\App\Cqrs\Commands\Conversation\SendMessageCommand::class, \App\Cqrs\Commands\Conversation\SendMessageHandler::class);
            $bus->register(\App\Cqrs\Commands\Conversation\StartConversationCommand::class, \App\Cqrs\Commands\Conversation\StartConversationHandler::class);

            $bus->register(\App\Cqrs\Commands\AutoCloseInactiveThreadsCommand::class, \App\Cqrs\Commands\AutoCloseInactiveThreadsHandler::class);
            $bus->register(\App\Cqrs\Commands\PublishScheduledContentCommand::class, \App\Cqrs\Commands\PublishScheduledContentHandler::class);
            $bus->register(\App\Cqrs\Commands\RateThreadCommand::class, \App\Cqrs\Commands\RateThreadHandler::class);

            $bus->register(\App\Cqrs\Commands\Role\CreateRoleCommand::class, \App\Cqrs\Commands\Role\CreateRoleHandler::class);
            $bus->register(\App\Cqrs\Commands\Role\UpdateRoleCommand::class, \App\Cqrs\Commands\Role\UpdateRoleHandler::class);
            $bus->register(\App\Cqrs\Commands\Role\DeleteRoleCommand::class, \App\Cqrs\Commands\Role\DeleteRoleHandler::class);

            $bus->register(\App\Cqrs\Commands\Settings\UpdateSettingsCommand::class, \App\Cqrs\Commands\Settings\UpdateSettingsHandler::class);
            $bus->register(\App\Cqrs\Commands\Token\CreateTokenCommand::class, \App\Cqrs\Commands\Token\CreateTokenHandler::class);
            $bus->register(\App\Cqrs\Commands\Token\RevokeTokenCommand::class, \App\Cqrs\Commands\Token\RevokeTokenHandler::class);
            $bus->register(\App\Cqrs\Commands\UpdateWikiPostCommand::class, \App\Cqrs\Commands\UpdateWikiPostHandler::class);
            $bus->register(\App\Cqrs\Commands\Queue\ReplayFailedJobCommand::class, \App\Cqrs\Commands\Queue\ReplayFailedJobHandler::class);

            $reactionRepo = $this->container->has(PostReactionRepositoryInterface::class)
                ? $this->container->get(PostReactionRepositoryInterface::class)
                : null;
            $streamProvider = $this->container->has(RealtimeStreamProviderInterface::class)
                ? $this->container->get(RealtimeStreamProviderInterface::class)
                : null;

            if ($reactionRepo !== null) {
                $bus->register(AddPostReactionCommand::class, new AddPostReactionHandler($reactionRepo, $posts, $streamProvider, $notifications));
                $bus->register(RemovePostReactionCommand::class, new RemovePostReactionHandler($reactionRepo, $posts, $streamProvider));
            } else {
                $bus->register(AddPostReactionCommand::class, AddPostReactionHandler::class);
                $bus->register(RemovePostReactionCommand::class, RemovePostReactionHandler::class);
            }

            $evDisp = $this->container->has(\Psr\EventDispatcher\EventDispatcherInterface::class)
                ? $this->container->get(\Psr\EventDispatcher\EventDispatcherInterface::class)
                : null;
            if ($reactionRepo !== null && $evDisp !== null) {
                $bus->register(\App\Cqrs\Commands\Reaction\ReactToPostCommand::class, new \App\Cqrs\Commands\Reaction\ReactToPostHandler($reactionRepo, $evDisp, $txManager, $posts));
            } else {
                $bus->register(\App\Cqrs\Commands\Reaction\ReactToPostCommand::class, \App\Cqrs\Commands\Reaction\ReactToPostHandler::class);
            }

            return $bus;
        });

        $this->container->singleton(CommandBusInterface::class, function () {
            return $this->container->get(CommandBus::class);
        });

        $this->container->singleton(QueryBus::class, function () {
            $threads = $this->container->get(ThreadRepositoryInterface::class);
            $posts = $this->container->get(PostRepositoryInterface::class);
            $bus = new QueryBus($this->container);
            $bus->register(GetThreadListQuery::class, new GetThreadListHandler($threads));

            $reactionRepo = $this->container->has(PostReactionRepositoryInterface::class)
                ? $this->container->get(PostReactionRepositoryInterface::class)
                : null;
            $bus->register(GetThreadDetailQuery::class, new GetThreadDetailHandler($threads, $posts, $reactionRepo));

            if ($this->container->has(ConversationMessageRepositoryInterface::class)) {
                $msgRepo = $this->container->get(ConversationMessageRepositoryInterface::class);
                $bus->register(GetConversationMessagesQuery::class, new GetConversationMessagesHandler($msgRepo));
            }

            if ($reactionRepo !== null) {
                $bus->register(GetPostReactionSummaryQuery::class, new GetPostReactionSummaryHandler($reactionRepo));
                $bus->register(ListPostReactorsQuery::class, new ListPostReactorsHandler($reactionRepo));
            } else {
                $bus->register(GetPostReactionSummaryQuery::class, GetPostReactionSummaryHandler::class);
                $bus->register(ListPostReactorsQuery::class, ListPostReactorsHandler::class);
            }

            $bus->register(\App\Cqrs\Queries\GetAvailableBadgesQuery::class, \App\Cqrs\Queries\GetAvailableBadgesHandler::class);
            $bus->register(\App\Cqrs\Queries\GetCategoryListQuery::class, \App\Cqrs\Queries\GetCategoryListHandler::class);
            $bus->register(\App\Cqrs\Queries\GetPopularTagsQuery::class, \App\Cqrs\Queries\GetPopularTagsHandler::class);
            $bus->register(\App\Cqrs\Queries\GetUserConversationsQuery::class, \App\Cqrs\Queries\GetUserConversationsHandler::class);
            $bus->register(\App\Cqrs\Queries\GetUserNotificationsQuery::class, \App\Cqrs\Queries\GetUserNotificationsHandler::class);
            $users = $this->container->has(UserRepositoryInterface::class) ? $this->container->get(UserRepositoryInterface::class) : null;
            $bus->register(GetForumStatsQuery::class, new GetForumStatsQueryHandler($threads, $posts, $users));

            return $bus;
        });

        $this->container->singleton(QueryBusInterface::class, function () {
            return $this->container->get(QueryBus::class);
        });
    }
}
