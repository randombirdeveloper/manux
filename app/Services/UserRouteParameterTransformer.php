<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Routing\Contracts\RouteParameterTransformerInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use Throwable;

final class UserRouteParameterTransformer implements RouteParameterTransformerInterface
{
    private ?UserRepositoryInterface $userRepository;

    public function __construct(?UserRepositoryInterface $userRepository = null)
    {
        $this->userRepository = $userRepository;
    }

    public function transform(string $pathTemplate, array $params): string
    {
        if (isset($params['slug'])) {
            [$parsedUsername, $parsedId] = UserSlugService::parse((string)$params['slug']);
            if ($parsedUsername !== null && $parsedId !== null) {
                $pathTemplate = str_replace(['{username}', '{id}'], [rawurlencode($parsedUsername), (string)$parsedId], $pathTemplate);
            }
        }

        if (isset($params['username']) && !isset($params['id'])) {
            [$parsedUsername, $parsedId] = UserSlugService::parse((string)$params['username']);
            if ($parsedUsername !== null && $parsedId !== null) {
                $pathTemplate = str_replace(['{username}', '{id}'], [rawurlencode($parsedUsername), (string)$parsedId], $pathTemplate);
            }
        }

        if (str_contains($pathTemplate, '{id}') && isset($params['username'])) {
            $foundId = null;
            $repo = $this->getUserRepository();
            if ($repo !== null) {
                try {
                    $userObj = $repo->findByUsername((string)$params['username']);
                    if ($userObj !== null && !empty($userObj->id)) {
                        $foundId = (int)$userObj->id;
                    }
                } catch (Throwable $e) {
                    if (function_exists('app') && app()->has(\Psr\Log\LoggerInterface::class)) {
                        app(\Psr\Log\LoggerInterface::class)->debug($e->getMessage());
                    }
                }
            }
            if ($foundId !== null) {
                $pathTemplate = str_replace('{id}', (string)$foundId, $pathTemplate);
            } else {
                $pathTemplate = str_replace('{id}', '0', $pathTemplate);
            }
        }

        if (str_contains($pathTemplate, '{username}') && isset($params['id']) && is_numeric($params['id'])) {
            $foundUsername = null;
            $repo = $this->getUserRepository();
            if ($repo !== null) {
                try {
                    $userObj = $repo->find((int)$params['id']);
                    if ($userObj !== null && !empty($userObj->username)) {
                        $foundUsername = (string)$userObj->username;
                    }
                } catch (Throwable $e) {
                    if (function_exists('app') && app()->has(\Psr\Log\LoggerInterface::class)) {
                        app(\Psr\Log\LoggerInterface::class)->debug($e->getMessage());
                    }
                }
            }
            if ($foundUsername !== null) {
                $pathTemplate = str_replace('{username}', rawurlencode(UserSlugService::slugify($foundUsername)), $pathTemplate);
            }
        }

        return $pathTemplate;
    }

    private function getUserRepository(): ?UserRepositoryInterface
    {
        if ($this->userRepository !== null) {
            return $this->userRepository;
        }

        if (function_exists('app') && app()->has(UserRepositoryInterface::class)) {
            return app(UserRepositoryInterface::class);
        }

        return null;
    }
}
