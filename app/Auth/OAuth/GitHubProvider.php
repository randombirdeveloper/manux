<?php

declare(strict_types=1);

namespace App\Auth\OAuth;

use App\Application\Contracts\HttpClientInterface;
use App\Core\Config;

class GitHubProvider extends OAuthProvider
{
    public function __construct(
        ?string $clientId = null,
        ?string $clientSecret = null,
        ?string $redirectUri = null,
        ?HttpClientInterface $httpClient = null
    ) {
        parent::__construct([
            'client_id' => $clientId ?? Config::get('auth.oauth.github.client_id', $_ENV['GITHUB_CLIENT_ID'] ?? ''),
            'client_secret' => $clientSecret ?? Config::get('auth.oauth.github.client_secret', $_ENV['GITHUB_CLIENT_SECRET'] ?? ''),
            'redirect_uri' => $redirectUri ?? Config::get('auth.oauth.github.redirect_uri', $_ENV['GITHUB_REDIRECT_URI'] ?? ''),
            'authorize_url' => 'https://github.com/login/oauth/authorize',
            'token_url' => 'https://github.com/login/oauth/access_token',
            'user_info_url' => 'https://api.github.com/user',
        ], $httpClient);
    }
}
