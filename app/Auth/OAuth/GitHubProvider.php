<?php

declare(strict_types=1);

namespace App\Auth\OAuth;

class GitHubProvider extends OAuthProvider
{
    public function __construct(string $clientId = 'github_client_123', string $clientSecret = 'github_secret_456', string $redirectUri = 'http://localhost:8000/auth/github/callback')
    {
        parent::__construct([
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri' => $redirectUri,
            'authorize_url' => 'https://github.com/login/oauth/authorize',
            'token_url' => 'https://github.com/login/oauth/access_token',
            'user_info_url' => 'https://api.github.com/user',
        ]);
    }
}
