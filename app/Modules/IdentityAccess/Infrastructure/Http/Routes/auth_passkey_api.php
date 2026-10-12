<?php

declare(strict_types=1);

$controller = 'App\\Http\\Controllers\\Api\\V1\\PasskeyApiController';

return [
    'api.v1.post.auth.passkey.register.options' => ['name' => 'api.v1.post.auth.passkey.register.options', 'scope' => 'api', 'methods' => ['POST'], 'path' => '/api/v1/auth/passkey/register/options', 'callback' => [$controller, 'registerOptions'], 'authenticated' => true, 'permission' => null],
    'api.v1.post.auth.passkey.register.verify' => ['name' => 'api.v1.post.auth.passkey.register.verify', 'scope' => 'api', 'methods' => ['POST'], 'path' => '/api/v1/auth/passkey/register/verify', 'callback' => [$controller, 'registerVerify'], 'authenticated' => true, 'permission' => null],
    'api.v1.post.auth.passkey.login.options' => ['name' => 'api.v1.post.auth.passkey.login.options', 'scope' => 'api', 'methods' => ['POST'], 'path' => '/api/v1/auth/passkey/login/options', 'callback' => [$controller, 'loginOptions'], 'authenticated' => false, 'permission' => null],
    'api.v1.post.auth.passkey.login.verify' => ['name' => 'api.v1.post.auth.passkey.login.verify', 'scope' => 'api', 'methods' => ['POST'], 'path' => '/api/v1/auth/passkey/login/verify', 'callback' => [$controller, 'loginVerify'], 'authenticated' => false, 'permission' => null],
    'api.v1.get.auth.passkeys' => ['name' => 'api.v1.get.auth.passkeys', 'scope' => 'api', 'methods' => ['GET'], 'path' => '/api/v1/auth/passkeys', 'callback' => [$controller, 'list'], 'authenticated' => true, 'permission' => null],
    'api.v1.delete.auth.passkeys.id' => ['name' => 'api.v1.delete.auth.passkeys.id', 'scope' => 'api', 'methods' => ['DELETE'], 'path' => '/api/v1/auth/passkeys/{id}', 'callback' => [$controller, 'delete'], 'authenticated' => true, 'permission' => null],
];
