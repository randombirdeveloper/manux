<?php

declare(strict_types=1);

namespace App\Auth\OAuth;

use App\Application\Contracts\HttpClientInterface;
use App\Core\Config;

class DiscordProvider extends OAuthProvider
{
    public function __construct(
        ?string $clientId = null,
        ?string $clientSecret = null,
        ?string $redirectUri = null,
        ?HttpClientInterface $httpClient = null
    ) {
        parent::__construct([
            'client_id' => $clientId ?? Config::get('auth.oauth.discord.client_id', $_ENV['DISCORD_CLIENT_ID'] ?? ''),
            'client_secret' => $clientSecret ?? Config::get('auth.oauth.discord.client_secret', $_ENV['DISCORD_CLIENT_SECRET'] ?? ''),
            'redirect_uri' => $redirectUri ?? Config::get('auth.oauth.discord.redirect_uri', $_ENV['DISCORD_REDIRECT_URI'] ?? ''),
            'authorize_url' => 'https://discord.com/api/oauth2/authorize',
            'token_url' => 'https://discord.com/api/oauth2/token',
            'user_info_url' => 'https://discord.com/api/users/@me',
            'scope' => 'identify email',
        ], $httpClient);
    }
}
