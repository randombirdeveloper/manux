<?php

declare(strict_types=1);

namespace Tests\Unit\Auth;

use App\Application\Data\HttpResponse;
use App\Auth\OAuth\OAuthProvider;
use App\Exceptions\OAuthAuthenticationException;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\HttpClientFake;

final class OAuthFailureTest extends TestCase
{
    public function testOAuthProviderFailsWhenTokenEndpointReturnsNon200(): void
    {
        $client = new HttpClientFake([
            new HttpResponse(400, '{"error":"invalid_grant"}'),
        ]);

        $oauth = new OAuthProvider([
            'client_id' => 'client_123',
            'client_secret' => 'secret_456',
            'redirect_uri' => 'http://localhost/callback',
        ], $client);

        $this->expectException(OAuthAuthenticationException::class);
        $oauth->fetchUserFromCode('bad_code');
    }

    public function testOAuthProviderFailsWhenTokenDataHasNoAccessToken(): void
    {
        $client = new HttpClientFake([
            new HttpResponse(200, '{"scope":"user"}'),
        ]);

        $oauth = new OAuthProvider([
            'client_id' => 'client_123',
            'client_secret' => 'secret_456',
            'redirect_uri' => 'http://localhost/callback',
        ], $client);

        $this->expectException(OAuthAuthenticationException::class);
        $oauth->fetchUserFromCode('any_code');
    }

    public function testOAuthProviderFailsWhenUserInfoReturnsNon200(): void
    {
        $client = new HttpClientFake([
            new HttpResponse(200, '{"access_token":"token_abc"}'),
            new HttpResponse(401, '{"message":"Bad credentials"}'),
        ]);

        $oauth = new OAuthProvider([
            'client_id' => 'client_123',
            'client_secret' => 'secret_456',
            'redirect_uri' => 'http://localhost/callback',
        ], $client);

        $this->expectException(OAuthAuthenticationException::class);
        $oauth->fetchUserFromCode('any_code');
    }

    public function testOAuthProviderFailsWhenUserInfoIsNotArray(): void
    {
        $client = new HttpClientFake([
            new HttpResponse(200, '{"access_token":"token_abc"}'),
            new HttpResponse(200, 'invalid json'),
        ]);

        $oauth = new OAuthProvider([
            'client_id' => 'client_123',
            'client_secret' => 'secret_456',
            'redirect_uri' => 'http://localhost/callback',
        ], $client);

        $this->expectException(OAuthAuthenticationException::class);
        $oauth->fetchUserFromCode('any_code');
    }
}
