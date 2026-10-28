<?php

declare(strict_types=1);

namespace App\Auth\OAuth;

use App\Application\Contracts\HttpClientInterface;
use App\Core\Config;

class GoogleProvider extends OAuthProvider
{
    public function __construct(
        ?string $clientId = null,
        ?string $clientSecret = null,
        ?string $redirectUri = null,
        ?HttpClientInterface $httpClient = null
    ) {
        parent::__construct([
            'client_id' => $clientId ?? Config::get('auth.oauth.google.client_id', $_ENV['GOOGLE_CLIENT_ID'] ?? ''),
            'client_secret' => $clientSecret ?? Config::get('auth.oauth.google.client_secret', $_ENV['GOOGLE_CLIENT_SECRET'] ?? ''),
            'redirect_uri' => $redirectUri ?? Config::get('auth.oauth.google.redirect_uri', $_ENV['GOOGLE_REDIRECT_URI'] ?? ''),
            'authorize_url' => 'https://accounts.google.com/o/oauth2/v2/auth',
            'token_url' => 'https://oauth2.googleapis.com/token',
            'user_info_url' => 'https://www.googleapis.com/oauth2/v3/userinfo',
            'scope' => 'openid email profile',
        ], $httpClient);
    }
}
