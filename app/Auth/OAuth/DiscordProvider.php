<?php

declare(strict_types=1);

namespace App\Auth\OAuth;

class DiscordProvider extends OAuthProvider
{
    public function __construct(string $clientId = 'discord_client_123', string $clientSecret = 'discord_secret_456', string $redirectUri = 'http://localhost:8000/auth/discord/callback')
    {
        parent::__construct([
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri' => $redirectUri,
            'authorize_url' => 'https://discord.com/api/oauth2/authorize',
            'token_url' => 'https://discord.com/api/oauth2/token',
            'user_info_url' => 'https://discord.com/api/users/@me',
        ]);
    }
}
