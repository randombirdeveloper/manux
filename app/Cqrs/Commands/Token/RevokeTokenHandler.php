<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Token;

use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\PersonalAccessTokenEntity;
use App\Domain\Repositories\TokenRepositoryInterface;
use App\Exceptions\NotFoundException;

class RevokeTokenHandler implements CommandHandlerInterface
{
    private TokenRepositoryInterface $tokens;

    public function __construct(?TokenRepositoryInterface $tokens = null)
    {
        $this->tokens = $tokens ?? app(TokenRepositoryInterface::class);
    }

    public function handle(object $command): bool
    {
        assert($command instanceof RevokeTokenCommand);

        $token = $this->tokens->find($command->tokenId);
        if ($token === null) {
            throw new NotFoundException(__('errors.not_found'));
        }

        assert($token instanceof PersonalAccessTokenEntity);

        $token->revoked_at = date('Y-m-d H:i:s');
        $this->tokens->save($token);

        return true;
    }
}
