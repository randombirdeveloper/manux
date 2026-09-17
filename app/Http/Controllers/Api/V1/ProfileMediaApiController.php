<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Entities\User;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use Psr\Http\Message\ServerRequestInterface;

class ProfileMediaApiController extends ApiController
{
    private UserRepositoryInterface $users;
    private Translator $translator;

    public function __construct(
        ?UserRepositoryInterface $users = null,
        ?Translator $translator = null
    ) {
        parent::__construct();
        $this->users = $users ?? app(UserRepositoryInterface::class);
        $this->translator = $translator ?? app(Translator::class);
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

        $fileData = $this->extractUploadedFileContent($request, 'avatar');
        if ($fileData === null) {
            return $this->jsonError($this->translator->trans('theme.profile.upload_error'), 422);
        }

        [$content, $ext, $size] = $fileData;

        if ($size > 2 * 1024 * 1024) {
            return $this->jsonError($this->translator->trans('theme.profile.max_size_avatar'), 422);
        }

        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            return $this->jsonError($this->translator->trans('theme.profile.upload_error'), 422);
        }

        try {
            \App\Security\FileUploadSanitizer::inspectBinaryContent($content, $ext);
        } catch (\Throwable) {
            return $this->jsonError($this->translator->trans('theme.profile.upload_error'), 422);
        }

        $diskDir = \App\Core\UploadPathConfig::getAvatarDiskPath();
        if (!is_dir($diskDir)) {
            @mkdir($diskDir, 0755, true);
        }

        $filename = 'avatar_' . $userId . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $targetPath = $diskDir . '/' . $filename;

        if (file_put_contents($targetPath, $content, LOCK_EX) === false) {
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

        $fileData = $this->extractUploadedFileContent($request, 'cover');
        if ($fileData === null) {
            return $this->jsonError($this->translator->trans('theme.profile.upload_error'), 422);
        }

        [$content, $ext, $size] = $fileData;

        if ($size > 5 * 1024 * 1024) {
            return $this->jsonError($this->translator->trans('theme.profile.max_size_cover'), 422);
        }

        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            return $this->jsonError($this->translator->trans('theme.profile.upload_error'), 422);
        }

        try {
            \App\Security\FileUploadSanitizer::inspectBinaryContent($content, $ext);
        } catch (\Throwable) {
            return $this->jsonError($this->translator->trans('theme.profile.upload_error'), 422);
        }

        $diskDir = \App\Core\UploadPathConfig::getCoverDiskPath();
        if (!is_dir($diskDir)) {
            @mkdir($diskDir, 0755, true);
        }

        $filename = 'cover_' . $userId . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $targetPath = $diskDir . '/' . $filename;

        if (file_put_contents($targetPath, $content, LOCK_EX) === false) {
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

    private function extractUploadedFileContent(ServerRequestInterface $request, string $field): ?array
    {
        $files = $request->getUploadedFiles();
        $uploaded = $files[$field] ?? ($files[$field . '_image'] ?? ($files['file'] ?? null));

        if ($uploaded instanceof \Psr\Http\Message\UploadedFileInterface && $uploaded->getError() === UPLOAD_ERR_OK) {
            $clientFilename = (string)$uploaded->getClientFilename();
            $ext = strtolower(pathinfo($clientFilename, PATHINFO_EXTENSION));
            $content = (string)$uploaded->getStream();
            return [$content, $ext, strlen($content)];
        }

        $data = $this->parseInputData($request);
        $base64 = $data['content_base64'] ?? ($data[$field . '_base64'] ?? ($data[$field] ?? null));
        if (is_string($base64) && $base64 !== '') {
            $content = base64_decode($base64, true);
            if ($content !== false && $content !== '') {
                $rawFilename = (string)($data['filename'] ?? ($field . '.png'));
                $ext = strtolower(pathinfo($rawFilename, PATHINFO_EXTENSION));
                return [$content, $ext, strlen($content)];
            }
        }

        return null;
    }

    private function parseInputData(ServerRequestInterface $request): array
    {
        $body = json_decode((string)$request->getBody(), true);
        if (is_array($body)) {
            return $body;
        }

        $parsed = $request->getParsedBody();
        return is_array($parsed) ? $parsed : [];
    }
}
