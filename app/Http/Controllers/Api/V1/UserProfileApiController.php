<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Auth\EmailChangeService;
use App\Application\Auth\PasswordPolicyService;
use App\Modules\IdentityAccess\Application\Service\UserSessionService;
use App\Domain\Entities\User;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Exceptions\OptimisticLockException;
use App\Http\Psr7Response;
use App\I18n\Translator;
use DateTimeImmutable;
use Psr\Http\Message\ServerRequestInterface;

class UserProfileApiController extends ApiController
{
    private UserRepositoryInterface $userRepo;
    private EmailChangeService $emailChangeService;
    private PasswordPolicyService $passwordPolicy;
    private ?UserSessionService $sessionService;
    private Translator $translator;

    public function __construct(
        ?UserRepositoryInterface $userRepo = null,
        ?EmailChangeService $emailChangeService = null,
        ?PasswordPolicyService $passwordPolicy = null,
        ?UserSessionService $sessionService = null,
        ?Translator $translator = null
    ) {
        parent::__construct();
        $this->userRepo = $userRepo ?? app(UserRepositoryInterface::class);
        $this->emailChangeService = $emailChangeService ?? app(EmailChangeService::class);
        $this->passwordPolicy = $passwordPolicy ?? app(PasswordPolicyService::class);
        $this->sessionService = $sessionService ?? (function_exists('app') && app()->has(UserSessionService::class) ? app(UserSessionService::class) : null);
        $this->translator = $translator ?? app(Translator::class);
    }

    public function patchProfile(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $user = $this->userRepo->find($userId);
        if (!$user instanceof User) {
            return $this->jsonError($this->translator->trans('messages.user_not_found'), 404);
        }

        $data = $this->parseInput($request);
        $result = (new UserProfilePatchAction($this->userRepo, $this->translator))->execute($user, $data);
        if (isset($result['error'])) {
            return $this->jsonError((string)$result['error'], (int)$result['status']);
        }

        return $this->jsonResponse($result);
    }

    public function updatePassword(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $user = $this->userRepo->find($userId);
        if (!$user instanceof User) {
            return $this->jsonError($this->translator->trans('messages.user_not_found'), 404);
        }

        $data = $this->parseInput($request);
        $currentPassword = (string)($data['current_password'] ?? '');
        $newPassword = (string)($data['new_password'] ?? ($data['password'] ?? ''));
        $confirmPassword = (string)($data['new_password_confirmation'] ?? ($data['password_confirmation'] ?? ''));

        if (!password_verify($currentPassword, $user->password_hash)) {
            return $this->jsonError($this->translator->trans('members.invalid_current_password'), 422);
        }

        $errors = $this->passwordPolicy->validate($newPassword, $confirmPassword);
        if (!empty($errors)) {
            $first = reset($errors);
            return $this->jsonError((string)$first, 422);
        }

        $user->password_hash = password_hash($newPassword, PASSWORD_ARGON2ID);
        $user->updated_at = date('Y-m-d H:i:s');
        $user->version = (int)$user->version + 1;
        $this->userRepo->save($user);

        if ($this->sessionService !== null) {
            $currentSessionHash = hash('sha256', (string)session_id());
            $this->sessionService->revokeOtherSessions($userId, $currentSessionHash);
        }

        return $this->jsonResponse([
            'success' => true,
            'message' => $this->translator->trans('members.password_updated_successfully'),
        ]);
    }

    public function requestEmailChange(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $user = $this->userRepo->find($userId);
        if (!$user instanceof User) {
            return $this->jsonError($this->translator->trans('messages.user_not_found'), 404);
        }

        $data = $this->parseInput($request);
        $newEmail = (string)($data['email'] ?? '');
        $currentPassword = (string)($data['current_password'] ?? '');

        $result = $this->emailChangeService->requestEmailChange($user, $newEmail, $currentPassword);
        if (!$result['success']) {
            return $this->jsonError((string)$result['error'], 422);
        }

        return $this->jsonResponse($result);
    }

    public function resendEmailChange(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $user = $this->userRepo->find($userId);
        if (!$user instanceof User) {
            return $this->jsonError($this->translator->trans('messages.user_not_found'), 404);
        }

        $result = $this->emailChangeService->resendConfirmation($user);
        if (!$result['success']) {
            return $this->jsonError((string)$result['error'], 429);
        }

        return $this->jsonResponse($result);
    }

    public function cancelEmailChange(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $result = $this->emailChangeService->cancelPendingChange($userId);

        return $this->jsonResponse($result);
    }

    public function removeAvatar(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $user = $this->userRepo->find($userId);
        if (!$user instanceof User) {
            return $this->jsonError($this->translator->trans('messages.user_not_found'), 404);
        }

        $user->avatar = null;
        $user->updated_at = date('Y-m-d H:i:s');
        $this->userRepo->save($user);

        if (session_status() === PHP_SESSION_ACTIVE || !headers_sent()) {
            if (session_status() !== PHP_SESSION_ACTIVE) {
                @session_start();
            }
            $_SESSION['avatar'] = '';
            if (isset($_SESSION['user']) && is_array($_SESSION['user'])) {
                $_SESSION['user']['avatar'] = '';
            }
        }

        $this->invalidateProfileCache($userId);

        return $this->jsonResponse([
            'success' => true,
            'message' => $this->translator->trans('theme.profile.avatar_removed'),
        ]);
    }

    public function removeCover(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $user = $this->userRepo->find($userId);
        if (!$user instanceof User) {
            return $this->jsonError($this->translator->trans('messages.user_not_found'), 404);
        }

        $user->cover_type = 'gradient';
        $user->cover_gradient = 'sunset_blaze';
        $user->cover_image = null;
        $user->updated_at = date('Y-m-d H:i:s');
        $this->userRepo->save($user);

        $this->invalidateProfileCache($userId);

        return $this->jsonResponse([
            'success' => true,
            'cover_type' => 'gradient',
            'cover_gradient' => 'sunset_blaze',
            'message' => $this->translator->trans('theme.profile.cover_removed'),
        ]);
    }

    private function parseInput(ServerRequestInterface $request): array
    {
        $body = json_decode((string)$request->getBody(), true);
        if (is_array($body)) {
            return $body;
        }

        $parsed = $request->getParsedBody();
        return is_array($parsed) ? $parsed : [];
    }

    private function invalidateProfileCache(int $userId): void
    {
        if ($userId <= 0) {
            return;
        }

        $cache = function_exists('app') && app()->has(\App\Cache\HybridCacheManager::class)
            ? app(\App\Cache\HybridCacheManager::class)
            : (function_exists('app') && app()->has(\Psr\SimpleCache\CacheInterface::class) ? app(\Psr\SimpleCache\CacheInterface::class) : null);

        if ($cache !== null) {
            $cache->delete("user_profile_aggregates_{$userId}");
        }
    }
}
