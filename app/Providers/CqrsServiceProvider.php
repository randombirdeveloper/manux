<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Application\Contracts\SessionAuthenticatorInterface;
use App\Core\ServiceProvider;
use App\Cqrs\CommandBus;
use App\Cqrs\Commands\CreatePostCommand;
use App\Cqrs\Commands\CreatePostHandler;
use App\Cqrs\Commands\CreateThreadCommand;
use App\Cqrs\Commands\CreateThreadHandler;
use App\Cqrs\Commands\AcceptSolutionCommand;
use App\Cqrs\Commands\AcceptSolutionHandler;
use App\Cqrs\Commands\DeleteThreadCommand;
use App\Cqrs\Commands\DeleteThreadHandler;
use App\Cqrs\Commands\LoginUserCommand;
use App\Cqrs\Commands\LoginUserHandler;
use App\Cqrs\Commands\RegisterUserCommand;
use App\Cqrs\Commands\RegisterUserHandler;
use App\Cqrs\Commands\RecordThreadViewCommand;
use App\Cqrs\Commands\RecordThreadViewHandler;
use App\Cqrs\Commands\UpdateThreadCommand;
use App\Cqrs\Commands\UpdateThreadHandler;
use App\Cqrs\Outbox\OutboxDispatcher;
use App\Infrastructure\Http\PhpSessionAuthenticator;
use App\I18n\Translator;
use App\Settings\SettingsSchemaManager;
use App\Validation\Validator;

final class CqrsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->container->singleton(SessionAuthenticatorInterface::class, function () {
            return new PhpSessionAuthenticator();
        });

        $this->container->singleton(CommandBus::class, function () {
            $entities = $this->container->get(EntityStoreInterface::class);
            $validator = new Validator($entities);
            $outbox = new OutboxDispatcher($entities);
            $translator = $this->container->get(Translator::class);
            $authorization = $this->container->get(PrincipalAuthorizationInterface::class);
            $session = $this->container->get(SessionAuthenticatorInterface::class);

            $bus = new CommandBus($this->container, $entities);
            $bus->register(CreateThreadCommand::class, new CreateThreadHandler($entities, $validator, $outbox));
            $bus->register(AcceptSolutionCommand::class, new AcceptSolutionHandler($entities, $outbox, $translator));
            $bus->register(CreatePostCommand::class, new CreatePostHandler($entities, $validator));
            $bus->register(UpdateThreadCommand::class, new UpdateThreadHandler($entities, $validator, $authorization, $outbox, $translator));
            $bus->register(DeleteThreadCommand::class, new DeleteThreadHandler($entities, $authorization, $outbox, $translator));
            $bus->register(RegisterUserCommand::class, new RegisterUserHandler($entities, $validator, new SettingsSchemaManager(), $session, $outbox, $translator));
            $bus->register(LoginUserCommand::class, new LoginUserHandler($entities, $validator, $session));
            $bus->register(RecordThreadViewCommand::class, new RecordThreadViewHandler($entities, $translator));

            return $bus;
        });
    }
}
