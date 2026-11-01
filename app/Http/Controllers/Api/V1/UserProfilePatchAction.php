<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\CredentialVerificationServiceInterface;
use App\Domain\Entities\User;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\I18n\Translator;
use DateTimeImmutable;

final class UserProfilePatchAction
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepo,
        private readonly Translator $translator,
        private readonly ?CredentialVerificationServiceInterface $credentialVerifier = null
    ) {
    }

    public function execute(User $user, array $data): array
    {
        if (isset($data['version']) && is_numeric($data['version'])) {
            $submittedVersion = (int)$data['version'];
            if ($submittedVersion > 0 && $submittedVersion !== (int)$user->version) {
                return [
                    'error' => $this->translator->trans('messages.concurrency_conflict'),
                    'status' => 409,
                ];
            }
        }

        $updated = false;

        if (isset($data['username'])) {
            $newUsername = trim((string)$data['username']);
            if ($newUsername !== $user->username) {
                $currentPassword = (string)($data['current_password'] ?? '');
                $verifier = $this->credentialVerifier ?? (function_exists('app') && app()->has(CredentialVerificationServiceInterface::class) ? app(CredentialVerificationServiceInterface::class) : null);
                $isPasswordValid = $currentPassword !== '' && ($verifier instanceof CredentialVerificationServiceInterface
                    ? $verifier->verifyPassword($user, $currentPassword)
                    : password_verify($currentPassword, $user->password_hash));

                if (!$isPasswordValid) {
                    return [
                        'error' => $this->translator->trans('members.invalid_current_password'),
                        'status' => 422,
                    ];
                }

                $len = mb_strlen($newUsername, 'UTF-8');
                if ($len < 3 || $len > 100) {
                    return [
                        'error' => $this->translator->trans('validation.username_length'),
                        'status' => 422,
                    ];
                }

                if (preg_match('/^[a-zA-Z0-9_\-\.]+$/', $newUsername) !== 1) {
                    return [
                        'error' => $this->translator->trans('validation.username_invalid_chars'),
                        'status' => 422,
                    ];
                }

                $existing = $this->userRepo->findByUsername($newUsername);
                if ($existing instanceof User && (int)$existing->id !== (int)$user->id) {
                    return [
                        'error' => $this->translator->trans('validation.username_taken'),
                        'status' => 422,
                    ];
                }

                $user->username = $newUsername;
                if (session_status() === PHP_SESSION_ACTIVE || !headers_sent()) {
                    if (session_status() !== PHP_SESSION_ACTIVE) {
                        @session_start();
                    }
                    $_SESSION['username'] = $newUsername;
                    if (isset($_SESSION['user']) && is_array($_SESSION['user'])) {
                        $_SESSION['user']['username'] = $newUsername;
                    }
                }
                $updated = true;
            }
        }

        if (array_key_exists('custom_title', $data)) {
            $title = trim(strip_tags((string)$data['custom_title']));
            if (mb_strlen($title, 'UTF-8') > 100) {
                $title = mb_substr($title, 0, 100, 'UTF-8');
            }
            $user->custom_title = $title !== '' ? $title : null;
            $updated = true;
        }

        if (array_key_exists('signature', $data)) {
            $sig = trim(strip_tags((string)$data['signature']));
            if (mb_strlen($sig, 'UTF-8') > 2000) {
                $sig = mb_substr($sig, 0, 2000, 'UTF-8');
            }
            $user->signature = $sig !== '' ? $sig : null;
            $updated = true;
        }

        if (array_key_exists('birthday', $data)) {
            $bday = trim((string)$data['birthday']);
            if ($bday === '') {
                $user->birthday = null;
                $updated = true;
            } else {
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $bday) !== 1) {
                    return [
                        'error' => $this->translator->trans('validation.birthday_invalid'),
                        'status' => 422,
                    ];
                }

                try {
                    $dateObj = new DateTimeImmutable($bday);
                    $now = new DateTimeImmutable('today');
                    if ($dateObj > $now) {
                        return [
                            'error' => $this->translator->trans('validation.birthday_future'),
                            'status' => 422,
                        ];
                    }
                    $user->birthday = $dateObj->format('Y-m-d');
                    $updated = true;
                } catch (\Throwable) {
                    return [
                        'error' => $this->translator->trans('validation.birthday_invalid'),
                        'status' => 422,
                    ];
                }
            }
        }

        if ($updated) {
            $user->updated_at = date('Y-m-d H:i:s');
            $user->version = (int)$user->version + 1;
            $this->userRepo->save($user);
        }

        return [
            'success' => true,
            'message' => $this->translator->trans('members.profile_updated_successfully'),
            'user' => [
                'id' => (int)$user->id,
                'username' => $user->username,
                'email' => $user->email,
                'custom_title' => (string)($user->custom_title ?? ''),
                'signature' => (string)($user->signature ?? ''),
                'birthday' => (string)($user->birthday ?? ''),
                'version' => (int)$user->version,
            ],
        ];
    }
}
