<?php

declare(strict_types=1);

namespace App\Infrastructure\OAuth;

use App\Application\Contracts\HttpClientInterface;
use App\Auth\Contracts\OAuthProviderResolverInterface;
use App\Auth\OAuth\DiscordProvider;
use App\Auth\OAuth\GitHubProvider;
use App\Auth\OAuth\GoogleProvider;
use App\Auth\OAuth\OAuthProvider;

final class DefaultOAuthProviderResolver implements OAuthProviderResolverInterface
{
    public function __construct(private readonly HttpClientInterface $httpClient)
    {
    }

    public function resolve(string $provider): ?OAuthProvider
    {
        return match (strtolower(trim($provider))) {
            'github' => new GitHubProvider(httpClient: $this->httpClient),
            'google' => new GoogleProvider(httpClient: $this->httpClient),
            'discord' => new DiscordProvider(httpClient: $this->httpClient),
            default => null,
        };
    }
}
