<?php

declare(strict_types=1);

namespace App\Auth\OAuth;

class GoogleProvider extends OAuthProvider
{
    public function __construct(string $clientId = 'google_client_123', string $clientSecret = 'google_secret_456', string $redirectUri = 'http://localhost:8000/auth/google/callback')
    {
        parent::__construct([
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri' => $redirectUri,
            'authorize_url' => 'https://accounts.google.com/o/oauth2/v2/auth',
            'token_url' => 'https://oauth2.googleapis.com/token',
            'user_info_url' => 'https://www.googleapis.com/oauth2/v3/userinfo',
        ]);
    }
}
