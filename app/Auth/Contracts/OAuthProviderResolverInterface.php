<?php

declare(strict_types=1);

namespace App\Auth\Contracts;

use App\Auth\OAuth\OAuthProvider;

interface OAuthProviderResolverInterface
{
    public function resolve(string $provider): ?OAuthProvider;
}
