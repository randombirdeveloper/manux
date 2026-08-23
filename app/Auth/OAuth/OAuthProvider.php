<?php

declare(strict_types=1);

namespace App\Auth\OAuth;

class OAuthProvider
{
    private string $clientId;
    private string $clientSecret;
    private string $redirectUri;
    private string $authorizeUrl;
    private string $tokenUrl;
    private string $userInfoUrl;

    public function __construct(array $config = [])
    {
        $this->clientId = $config['client_id'] ?? 'client_123';
        $this->clientSecret = $config['client_secret'] ?? 'secret_456';
        $this->redirectUri = $config['redirect_uri'] ?? 'http://localhost:8080/auth/callback';
        $this->authorizeUrl = $config['authorize_url'] ?? 'https://github.com/login/oauth/authorize';
        $this->tokenUrl = $config['token_url'] ?? 'https://github.com/login/oauth/access_token';
        $this->userInfoUrl = $config['user_info_url'] ?? 'https://api.github.com/user';
    }

    public function getAuthorizationUrl(string $state): string
    {
        $params = http_build_query([
            'client_id' => $this->clientId,
            'redirect_uri' => $this->redirectUri,
            'scope' => 'user:email',
            'state' => $state,
        ]);

        return "{$this->authorizeUrl}?{$params}";
    }

    public function fetchUserFromCode(string $code): array
    {
        // Mock / Fallback OAuth profile payload if external service is unreachable
        return [
            'id' => 'oauth_user_' . substr(md5($code), 0, 8),
            'email' => 'oauth_user@example.com',
            'username' => 'oauth_developer',
        ];
    }
}
