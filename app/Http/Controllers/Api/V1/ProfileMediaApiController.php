<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Auth\RbacEngine;
use App\Domain\Entities\User;
use App\Domain\Enums\AvatarPreset;
use App\Domain\Enums\BannerSplashPreset;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use Psr\Http\Message\ServerRequestInterface;

class ProfileMediaApiController extends ApiController
{
    private UserRepositoryInterface $users;
    private Translator $translator;
    private RbacEngine $rbac;

    public function __construct(
        ?UserRepositoryInterface $users = null,
        ?Translator $translator = null,
        ?RbacEngine $rbac = null
    ) {
        parent::__construct();
        $this->users = $users ?? $this->resolveService(UserRepositoryInterface::class);
        $this->translator = $translator ?? $this->resolveService(Translator::class);
        $this->rbac = $rbac ?? $this->resolveService(RbacEngine::class);
    }

    public function updateCover(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        if ($userId <= 0) {
            return $this->jsonError($this->translator->trans('auth.unauthorized'), 401);
        }

        $user = $this->users->find($userId);
        if (!$user instanceof User) {
            return $this->jsonError($this->translator->trans('messages.user_not_found'), 404);
        }

        $data = $this->parseInputData($request);
        $coverType = (string)($data['cover_type'] ?? 'gradient');
        $coverGradient = (string)($data['cover_gradient'] ?? 'sunset_blaze');

        if ($coverType === 'gradient') {
            if (!\App\Services\ProfileGradientPresets::has($coverGradient)) {
                $coverGradient = \App\Services\ProfileGradientPresets::defaultKey();
            }
            $user->cover_type = 'gradient';
            $user->cover_gradient = $coverGradient;
        } elseif ($coverType === 'image') {
            $user->cover_type = 'image';
        }

        $this->users->save($user);

        return $this->jsonResponse([
            'success' => true,
            'message' => $this->translator->trans('theme.profile.cover_updated'),
            'cover_type' => $user->cover_type,
            'cover_gradient' => $user->cover_gradient,
            'cover_css' => \App\Services\ProfileGradientPresets::getCss($user->cover_gradient),
            'cover_url' => \App\Core\UploadPathConfig::getCoverUrl($user->cover_image),
        ]);
    }

    public function uploadAvatar(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        if ($userId <= 0) {
            return $this->jsonError($this->translator->trans('auth.unauthorized'), 401);
        }

        $user = $this->users->find($userId);
        if (!$user instanceof User) {
            return $this->jsonError($this->translator->trans('messages.user_not_found'), 404);
        }

        if ($user->role_id === null || !$this->rbac->roleHasPermission((int)$user->role_id, 'profile.upload_avatar')) {
            return $this->jsonError($this->translator->trans('permissions.profile.avatar_upload_denied'), 403);
        }

        $fileData = $this->extractUploadedFileContent($request, 'avatar');
        if ($fileData === null || !in_array($fileData[1], ['jpg', 'jpeg', 'png', 'webp', 'avif', 'gif'], true)) {
            return $this->jsonError($this->translator->trans('theme.profile.upload_error'), 422);
        }
        if ($fileData[2] > 2 * 1024 * 1024) {
            return $this->jsonError($this->translator->trans('theme.profile.max_size_avatar'), 422);
        }
        try {
            \App\Security\FileUploadSanitizer::inspectBinaryContent($fileData[0], $fileData[1]);
        } catch (\Throwable) {
            return $this->jsonError($this->translator->trans('theme.profile.upload_error'), 422);
        }

        $filename = $this->storeMediaFile($fileData[0], $fileData[1], \App\Core\UploadPathConfig::getAvatarDiskPath(), 'avatar', $userId);
        if ($filename === null) {
            return $this->jsonError($this->translator->trans('theme.profile.upload_error'), 500);
        }

        $user->avatar = $filename;
        $this->users->save($user);

        if (session_status() === PHP_SESSION_ACTIVE || !headers_sent()) {
            if (session_status() !== PHP_SESSION_ACTIVE) {
                @session_start();
            }
            $_SESSION['avatar'] = \App\Core\UploadPathConfig::getAvatarUrl($filename);
        }

        return $this->jsonResponse([
            'success' => true,
            'message' => $this->translator->trans('theme.profile.avatar_updated'),
            'filename' => $filename,
            'avatar_url' => \App\Core\UploadPathConfig::getAvatarUrl($filename),
        ]);
    }

    public function uploadCoverImage(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        if ($userId <= 0) {
            return $this->jsonError($this->translator->trans('auth.unauthorized'), 401);
        }

        $user = $this->users->find($userId);
        if (!$user instanceof User) {
            return $this->jsonError($this->translator->trans('messages.user_not_found'), 404);
        }

        if ($user->role_id === null || !$this->rbac->roleHasPermission((int)$user->role_id, 'profile.upload_cover')) {
            return $this->jsonError($this->translator->trans('permissions.profile.cover_upload_denied'), 403);
        }

        $fileData = $this->extractUploadedFileContent($request, 'cover');
        if ($fileData === null || !in_array($fileData[1], ['jpg', 'jpeg', 'png', 'webp', 'avif', 'gif'], true)) {
            return $this->jsonError($this->translator->trans('theme.profile.upload_error'), 422);
        }
        if ($fileData[2] > 5 * 1024 * 1024) {
            return $this->jsonError($this->translator->trans('theme.profile.max_size_cover'), 422);
        }
        try {
            \App\Security\FileUploadSanitizer::inspectBinaryContent($fileData[0], $fileData[1]);
        } catch (\Throwable) {
            return $this->jsonError($this->translator->trans('theme.profile.upload_error'), 422);
        }

        $filename = $this->storeMediaFile($fileData[0], $fileData[1], \App\Core\UploadPathConfig::getCoverDiskPath(), 'cover', $userId);
        if ($filename === null) {
            return $this->jsonError($this->translator->trans('theme.profile.upload_error'), 500);
        }

        $user->cover_type = 'image';
        $user->cover_image = $filename;
        $this->users->save($user);

        return $this->jsonResponse([
            'success' => true,
            'message' => $this->translator->trans('theme.profile.cover_updated'),
            'cover_type' => 'image',
            'filename' => $filename,
            'cover_url' => \App\Core\UploadPathConfig::getCoverUrl($filename),
        ]);
    }

    public function selectPresetAvatar(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        if ($userId <= 0) {
            return $this->jsonError($this->translator->trans('auth.unauthorized'), 401);
        }
        $user = $this->users->find($userId);
        if (!$user instanceof User) {
            return $this->jsonError($this->translator->trans('messages.user_not_found'), 404);
        }
        $data = $this->parseInputData($request);
        $slug = (string)($data['preset'] ?? ($data['slug'] ?? ($data['avatar_preset'] ?? '')));
        if (!AvatarPreset::has($slug)) {
            return $this->jsonError($this->translator->trans('validation.in', ['field' => 'preset']), 422);
        }
        $filename = 'preset:' . $slug;
        $user->avatar = $filename;
        $this->users->save($user);
        $avatarUrl = \App\Core\UploadPathConfig::getAvatarUrl($filename);
        if (session_status() === PHP_SESSION_ACTIVE || !headers_sent()) {
            if (session_status() !== PHP_SESSION_ACTIVE) {
                @session_start();
            }
            $_SESSION['avatar'] = $avatarUrl;
        }
        return $this->jsonResponse([
            'success' => true,
            'message' => $this->translator->trans('theme.profile.avatar_updated'),
            'filename' => $filename,
            'avatar_url' => $avatarUrl,
        ]);
    }

    public function selectPresetCover(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        if ($userId <= 0) {
            return $this->jsonError($this->translator->trans('auth.unauthorized'), 401);
        }
        $user = $this->users->find($userId);
        if (!$user instanceof User) {
            return $this->jsonError($this->translator->trans('messages.user_not_found'), 404);
        }
        $data = $this->parseInputData($request);
        $slug = (string)($data['preset'] ?? ($data['slug'] ?? ($data['cover_preset'] ?? '')));
        if (!BannerSplashPreset::has($slug)) {
            return $this->jsonError($this->translator->trans('validation.in', ['field' => 'preset']), 422);
        }
        $filename = 'preset:' . $slug;
        $user->cover_type = 'image';
        $user->cover_image = $filename;
        $this->users->save($user);
        $coverUrl = \App\Core\UploadPathConfig::getCoverUrl($filename);
        return $this->jsonResponse([
            'success' => true,
            'message' => $this->translator->trans('theme.profile.cover_updated'),
            'cover_type' => 'image',
            'filename' => $filename,
            'cover_url' => $coverUrl,
        ]);
    }

    public function presets(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->currentUserId($request);
        $canUploadAvatar = false;
        $canUploadCover = false;
        if ($userId > 0) {
            $user = $this->users->find($userId);
            if ($user instanceof User && $user->role_id !== null) {
                $canUploadAvatar = $this->rbac->roleHasPermission((int)$user->role_id, 'profile.upload_avatar');
                $canUploadCover = $this->rbac->roleHasPermission((int)$user->role_id, 'profile.upload_cover');
            }
        }
        return $this->jsonResponse([
            'permissions' => [
                'can_upload_avatar' => $canUploadAvatar,
                'can_upload_cover' => $canUploadCover,
            ],
            'avatars' => [
                'all' => AvatarPreset::allPresets(),
                'male' => AvatarPreset::byGender('male'),
                'female' => AvatarPreset::byGender('female'),
                'other' => AvatarPreset::byGender('other'),
            ],
            'banners' => BannerSplashPreset::allPresets(),
        ]);
    }

    private function storeMediaFile(string $content, string $ext, string $diskDir, string $prefix, int $userId): ?string
    {
        if (!is_dir($diskDir)) {
            @mkdir($diskDir, 0755, true);
        }
        $filename = $prefix . '_' . $userId . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $targetPath = $diskDir . '/' . $filename;
        return (file_put_contents($targetPath, $content, LOCK_EX) !== false) ? $filename : null;
    }

    private function extractUploadedFileContent(ServerRequestInterface $request, string $field): ?array
    {
        $files = $request->getUploadedFiles();
        $uploaded = $files[$field] ?? ($files[$field . '_image'] ?? ($files['file'] ?? null));
        if ($uploaded instanceof \Psr\Http\Message\UploadedFileInterface && $uploaded->getError() === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo((string)$uploaded->getClientFilename(), PATHINFO_EXTENSION));
            $content = (string)$uploaded->getStream();
            return [$content, $ext, strlen($content)];
        }

        $data = $this->parseInputData($request);
        $base64 = $data['content_base64'] ?? ($data[$field . '_base64'] ?? ($data[$field] ?? null));
        if (is_string($base64) && $base64 !== '') {
            $content = base64_decode($base64, true);
            if ($content !== false && $content !== '') {
                $ext = strtolower(pathinfo((string)($data['filename'] ?? ($field . '.png')), PATHINFO_EXTENSION));
                return [$content, $ext, strlen($content)];
            }
        }
        return null;
    }

    private function parseInputData(ServerRequestInterface $request): array
    {
        $body = json_decode((string)$request->getBody(), true);
        return is_array($body) ? $body : (is_array($p = $request->getParsedBody()) ? $p : []);
    }
}
