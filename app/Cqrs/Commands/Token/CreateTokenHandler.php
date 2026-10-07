<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Token;

use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\PersonalAccessTokenEntity;
use App\Domain\Repositories\TokenRepositoryInterface;
use App\Exceptions\ValidationException;
use App\Validation\Validator;

class CreateTokenHandler implements CommandHandlerInterface
{
    private TokenRepositoryInterface $tokens;
    private Validator $validator;

    public function __construct(?TokenRepositoryInterface $tokens = null, ?Validator $validator = null)
    {
        $this->tokens = $tokens ?? app(TokenRepositoryInterface::class);
        $this->validator = $validator ?? new Validator();
    }

    public function handle(object $command): array
    {
        if (!$command instanceof CreateTokenCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . CreateTokenCommand::class);
        }

        $errors = $this->validator->validate([
            'name' => $command->name,
            'user_id' => $command->userId,
        ], [
            'name' => 'required|min:1|max:255',
            'user_id' => 'required',
        ]);

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }

        $plainToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $plainToken);

        $token = new PersonalAccessTokenEntity();
        $token->user_id = $command->userId;
        $token->name = $command->name;
        $token->token_hash = $tokenHash;
        $token->abilities_json = (string)json_encode($command->abilities, JSON_UNESCAPED_UNICODE);

        $this->tokens->save($token);

        return [
            'token' => $token,
            'plain_token' => $plainToken,
        ];
    }
}
