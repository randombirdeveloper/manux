<?php

declare(strict_types=1);

return [
    'gravatar' => [
        'base_url' => 'https://www.gravatar.com/avatar',
    ],
    'github' => [
        'oauth_authorize_url' => 'https://github.com/login/oauth/authorize',
        'oauth_token_url' => 'https://github.com/login/oauth/access_token',
        'api_user_url' => 'https://api.github.com/user',
    ],
    'google' => [
        'oauth_authorize_url' => 'https://accounts.google.com/o/oauth2/v2/auth',
        'oauth_token_url' => 'https://oauth2.googleapis.com/token',
        'api_userinfo_url' => 'https://openidconnect.googleapis.com/v1/userinfo',
    ],
    'discord' => [
        'oauth_authorize_url' => 'https://discord.com/api/oauth2/authorize',
        'oauth_token_url' => 'https://discord.com/api/oauth2/token',
        'api_user_url' => 'https://discord.com/api/users/@me',
    ],
];
