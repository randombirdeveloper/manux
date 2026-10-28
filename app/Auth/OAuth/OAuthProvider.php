<?php

declare(strict_types=1);

namespace App\Auth\OAuth;

use App\Application\Contracts\HttpClientInterface;
use App\Core\Config;
use App\Exceptions\AppException;
use App\Exceptions\OAuthAuthenticationException;

class OAuthProvider
{
    protected string $clientId;
    protected string $clientSecret;
    protected string $redirectUri;
    protected string $authorizeUrl;
    protected string $tokenUrl;
    protected string $userInfoUrl;
    protected string $scope;
    protected HttpClientInterface $httpClient;

    public function __construct(array $config = [], ?HttpClientInterface $httpClient = null)
    {
        $this->clientId = $config['client_id'] ?? Config::get('auth.oauth.client_id', (string)($_ENV['OAUTH_CLIENT_ID'] ?? ''));
        $this->clientSecret = $config['client_secret'] ?? Config::get('auth.oauth.client_secret', (string)($_ENV['OAUTH_CLIENT_SECRET'] ?? ''));
        $this->redirectUri = $config['redirect_uri'] ?? Config::get('auth.oauth.redirect_uri', (string)($_ENV['OAUTH_REDIRECT_URI'] ?? ''));
        $this->authorizeUrl = $config['authorize_url'] ?? 'https://github.com/login/oauth/authorize';
        $this->tokenUrl = $config['token_url'] ?? 'https://github.com/login/oauth/access_token';
        $this->userInfoUrl = $config['user_info_url'] ?? 'https://api.github.com/user';
        $this->scope = $config['scope'] ?? 'user:email';
        $this->httpClient = $httpClient ?? app(HttpClientInterface::class);
    }

    public function getAuthorizationUrl(string $state, ?string $codeChallenge = null): string
    {
        $params = [
            'client_id' => $this->clientId,
            'redirect_uri' => $this->redirectUri,
            'scope' => $this->scope,
            'state' => $state,
            'response_type' => 'code',
        ];

        if ($codeChallenge !== null) {
            $params['code_challenge'] = $codeChallenge;
            $params['code_challenge_method'] = 'S256';
        }

        return $this->authorizeUrl . '?' . http_build_query($params);
    }

    public function fetchUserFromCode(string $code, ?string $codeVerifier = null): array
    {
        if ($code === '') {
            throw new AppException(__('errors.unauthorized'));
        }

        $postData = [
            'grant_type' => 'authorization_code',
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'code' => $code,
            'redirect_uri' => $this->redirectUri,
        ];

        if ($codeVerifier !== null) {
            $postData['code_verifier'] = $codeVerifier;
        }

        $tokenResponse = $this->httpClient->request(
            'POST',
            $this->tokenUrl,
            [
                'Content-Type: application/x-www-form-urlencoded',
                'Accept: application/json',
                'User-Agent: Manux-Forum',
            ],
            http_build_query($postData),
            5
        );

        if (!$tokenResponse->isSuccessful()) {
            throw new OAuthAuthenticationException(__('errors.oauth_failed'));
        }

        $tokenData = json_decode($tokenResponse->body, true);
        $accessToken = is_array($tokenData) ? ($tokenData['access_token'] ?? null) : null;

        if (!is_string($accessToken) || $accessToken === '') {
            throw new OAuthAuthenticationException(__('errors.oauth_failed'));
        }

        $userResponse = $this->httpClient->request(
            'GET',
            $this->userInfoUrl,
            [
                'Authorization: Bearer ' . $accessToken,
                'Accept: application/json',
                'User-Agent: Manux-Forum',
            ],
            '',
            5
        );

        if (!$userResponse->isSuccessful()) {
            throw new OAuthAuthenticationException(__('errors.oauth_failed'));
        }

        $userData = json_decode($userResponse->body, true);
        if (!is_array($userData)) {
            throw new OAuthAuthenticationException(__('errors.oauth_failed'));
        }

        return [
            'id' => (string)($userData['id'] ?? $userData['sub'] ?? ''),
            'email' => (string)($userData['email'] ?? ''),
            'username' => (string)($userData['login'] ?? $userData['username'] ?? $userData['name'] ?? ''),
            'email_verified' => (bool)($userData['email_verified'] ?? $userData['verified'] ?? false),
        ];
    }
}
