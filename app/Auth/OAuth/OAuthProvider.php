<?php

declare(strict_types=1);

namespace App\Auth\OAuth;

use App\Core\Config;
use App\Exceptions\AppException;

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
        $this->clientId = $config['client_id'] ?? Config::get('auth.oauth.client_id', $_ENV['OAUTH_CLIENT_ID'] ?? '');
        $this->clientSecret = $config['client_secret'] ?? Config::get('auth.oauth.client_secret', $_ENV['OAUTH_CLIENT_SECRET'] ?? '');
        $this->redirectUri = $config['redirect_uri'] ?? Config::get('auth.oauth.redirect_uri', $_ENV['OAUTH_REDIRECT_URI'] ?? '');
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
        if (empty($code)) {
            throw new AppException(__('errors.unauthorized'));
        }

        return [
            'id' => 'oauth_user_' . substr(md5($code), 0, 8),
            'email' => 'oauth_user@example.com',
            'username' => 'oauth_developer',
        ];
    }
}

