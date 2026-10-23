<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Entities\UserPrivacySetting;
use App\Domain\Repositories\UserPrivacySettingRepositoryInterface;
use App\Enums\ExternalListPlatform;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Services\ExternalMediaListAccountService;

final class ExternalMediaAccountApiController extends ApiController
{
    private ExternalMediaListAccountService $service;
    private ?UserPrivacySettingRepositoryInterface $privacySettings;

    public function __construct(
        ?ExternalMediaListAccountService $service = null,
        ?UserPrivacySettingRepositoryInterface $privacySettings = null
    ) {
        $this->service = $service ?? ($this->resolveOptionalService(ExternalMediaListAccountService::class)
            ?: new ExternalMediaListAccountService());
        $this->privacySettings = $privacySettings ?? $this->resolveOptionalService(UserPrivacySettingRepositoryInterface::class);
    }

    public function userLists(Psr7Request $request, string $id = ''): Psr7Response
    {
        $targetUserId = (int)($id !== '' ? $id : ($request->getAttribute('id') ?? 0));
        if ($targetUserId <= 0) {
            return $this->jsonError('validation.required', 422, ['field' => 'id']);
        }

        $currentUserId = $this->resolveUserId($request);
        $isSelf = $currentUserId > 0 && $currentUserId === $targetUserId;
        $privacy = $this->privacySettings !== null ? $this->privacySettings->getByUserId($targetUserId) : new UserPrivacySetting();

        if (!$isSelf && !$privacy->canViewProfile(false, false, false)) {
            return $this->jsonError('errors.forbidden', 403);
        }

        $accounts = $this->service->getUserExternalAccounts($targetUserId);

        return $this->jsonResponse([
            'user_id' => $targetUserId,
            'platforms' => array_keys($accounts),
            'accounts' => $accounts,
        ]);
    }

    public function link(Psr7Request $request): Psr7Response
    {
        $currentUserId = $this->resolveUserId($request);
        if ($currentUserId <= 0) {
            return $this->jsonError('errors.unauthorized', 401);
        }

        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $providerRaw = trim((string)($body['provider'] ?? ''));
        $username = trim((string)($body['username'] ?? ''));

        $platform = ExternalListPlatform::tryFromInput($providerRaw);
        if ($platform === null) {
            return $this->jsonError('validation.invalid', 422, ['field' => 'provider']);
        }
        if ($username === '') {
            return $this->jsonError('validation.required', 422, ['field' => 'username']);
        }

        $result = $this->service->linkAccount($currentUserId, $platform, $username);
        if (empty($result['success'])) {
            return $this->jsonError('errors.validation_failed', 400);
        }

        return $this->jsonResponse([
            'message' => __('theme.profile.external_account_linked'),
            'provider' => $platform->value,
            'account' => $result['account'],
            'accounts' => $result['accounts'],
        ]);
    }

    public function sync(Psr7Request $request): Psr7Response
    {
        $currentUserId = $this->resolveUserId($request);
        if ($currentUserId <= 0) {
            return $this->jsonError('errors.unauthorized', 401);
        }

        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $providerRaw = isset($body['provider']) ? trim((string)$body['provider']) : null;

        $result = $this->service->syncAccounts($currentUserId, $providerRaw);
        if (empty($result['success'])) {
            return $this->jsonError('plugins.mal.link_required', 400);
        }

        return $this->jsonResponse([
            'message' => __('theme.profile.external_account_synced'),
            'accounts' => $result['accounts'],
        ]);
    }

    public function unlink(Psr7Request $request): Psr7Response
    {
        $currentUserId = $this->resolveUserId($request);
        if ($currentUserId <= 0) {
            return $this->jsonError('errors.unauthorized', 401);
        }

        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $providerRaw = trim((string)($body['provider'] ?? ''));
        $platform = ExternalListPlatform::tryFromInput($providerRaw);

        if ($platform === null) {
            return $this->jsonError('validation.invalid', 422, ['field' => 'provider']);
        }

        $this->service->unlinkAccount($currentUserId, $platform);

        return $this->jsonResponse([
            'message' => __('theme.profile.external_account_unlinked'),
            'provider' => $platform->value,
            'accounts' => $this->service->getUserExternalAccounts($currentUserId),
        ]);
    }

    private function resolveUserId(Psr7Request $request): int
    {
        $attr = $request->getAttribute('user_id');
        if ($attr !== null && (int)$attr > 0) {
            return (int)$attr;
        }
        return function_exists('current_user_id') ? (int)(current_user_id() ?? 0) : 0;
    }
}
