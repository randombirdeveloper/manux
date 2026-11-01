<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Application\Auth\EmailChangeService;
use App\Modules\IdentityAccess\Application\Service\UserSessionService;
use App\Application\Services\UserSettingsDataProvider;
use App\Domain\Entities\User;
use App\Domain\Entities\UserPrivacySetting;
use App\Domain\Repositories\UserFriendshipRepositoryInterface;
use App\Domain\Repositories\UserPreferenceRepositoryInterface;
use App\Domain\Repositories\UserPrivacySettingRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\Experience\Domain\Repository\UserThemePreferenceRepositoryInterface;
use App\Services\ProfileGradientPresets;
use App\View\TemplateEngine;

final class UserSettingsWebController
{
    public function __construct(
        private readonly UserSettingsDataProvider $dataProvider,
        private readonly TemplateEngine $view,
        private readonly Translator $translator,
        private readonly ?UserRepositoryInterface $userRepo = null,
        private readonly ?UserPrivacySettingRepositoryInterface $privacyRepo = null,
        private readonly ?UserThemePreferenceRepositoryInterface $themePrefRepo = null,
        private readonly ?UserFriendshipRepositoryInterface $friendshipRepo = null,
        private readonly ?UserSessionService $sessionService = null,
        private readonly ?EmailChangeService $emailChangeService = null,
        private readonly ?UserPreferenceRepositoryInterface $prefRepo = null
    ) {
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $userId = $this->resolveUserId();
        if ($userId <= 0) {
            $returnTo = urlencode((string)($request->getServerParams()['REQUEST_URI'] ?? route('user.settings.index')));
            return redirect(route('login') . '?return_to=' . $returnTo);
        }

        return redirect(route('user.settings.general'));
    }

    public function general(Psr7Request $request): Psr7Response
    {
        $userId = $this->resolveUserId();
        if ($userId <= 0) {
            $returnTo = urlencode((string)($request->getServerParams()['REQUEST_URI'] ?? route('user.settings.general')));
            return redirect(route('login') . '?return_to=' . $returnTo);
        }

        $sidebarData = $this->dataProvider->getSidebarData($userId);
        $user = $sidebarData['user'];
        if (!$user instanceof User) {
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8'], $this->view->render('errors/404', ['message' => $this->translator->trans('messages.not_found_404')], 'layouts/main'));
        }

        $title = $this->translator->trans('theme.profile_nav.general_info');

        $html = $this->view->render('user/settings/general', array_merge($sidebarData, [
            'title' => $title,
            'pageTitle' => $title,
            'activeTab' => 'general',
            'user' => $user,
            'activePendingEmail' => $sidebarData['activePendingEmail'],
        ]), 'layouts/profile');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function appearance(Psr7Request $request): Psr7Response
    {
        $userId = $this->resolveUserId();
        if ($userId <= 0) {
            $returnTo = urlencode((string)($request->getServerParams()['REQUEST_URI'] ?? route('user.settings.appearance')));
            return redirect(route('login') . '?return_to=' . $returnTo);
        }

        $sidebarData = $this->dataProvider->getSidebarData($userId);
        $user = $sidebarData['user'];
        if (!$user instanceof User) {
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8'], $this->view->render('errors/404', ['message' => $this->translator->trans('messages.not_found_404')], 'layouts/main'));
        }

        $coverPresets = ProfileGradientPresets::all();
        $coverType = $user->cover_type !== '' ? $user->cover_type : 'gradient';
        $coverGradient = $user->cover_gradient !== '' ? $user->cover_gradient : 'sunset_blaze';
        $coverUrl = \App\Core\UploadPathConfig::getCoverUrl($user->cover_image);
        $avatarUrl = \App\Core\UploadPathConfig::getAvatarUrl($user->avatar);

        $title = $this->translator->trans('theme.profile_nav.appearance');

        $html = $this->view->render('user/settings/appearance', array_merge($sidebarData, [
            'title' => $title,
            'pageTitle' => $title,
            'activeTab' => 'appearance',
            'user' => $user,
            'coverPresets' => $coverPresets,
            'coverType' => $coverType,
            'coverGradient' => $coverGradient,
            'coverUrl' => $coverUrl,
            'avatarUrl' => $avatarUrl,
        ]), 'layouts/profile');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function security(Psr7Request $request): Psr7Response
    {
        $userId = $this->resolveUserId();
        if ($userId <= 0) {
            $returnTo = urlencode((string)($request->getServerParams()['REQUEST_URI'] ?? route('user.settings.security')));
            return redirect(route('login') . '?return_to=' . $returnTo);
        }

        $sidebarData = $this->dataProvider->getSidebarData($userId);
        $user = $sidebarData['user'];
        if (!$user instanceof User) {
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8'], $this->view->render('errors/404', ['message' => $this->translator->trans('messages.not_found_404')], 'layouts/main'));
        }

        $sessionService = $this->sessionService ?? (function_exists('app') && app()->has(UserSessionService::class) ? app(UserSessionService::class) : null);
        $currentHash = hash('sha256', (string)session_id());
        $sessions = $sessionService !== null ? $sessionService->getActiveSessions($userId, $currentHash) : [];

        $title = $this->translator->trans('theme.profile_nav.security');

        $html = $this->view->render('user/settings/security', array_merge($sidebarData, [
            'title' => $title,
            'pageTitle' => $title,
            'activeTab' => 'security',
            'user' => $user,
            'sessions' => $sessions,
        ]), 'layouts/profile');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function privacy(Psr7Request $request): Psr7Response
    {
        $userId = $this->resolveUserId();
        if ($userId <= 0) {
            $returnTo = urlencode((string)($request->getServerParams()['REQUEST_URI'] ?? route('user.settings.privacy')));
            return redirect(route('login') . '?return_to=' . $returnTo);
        }

        $sidebarData = $this->dataProvider->getSidebarData($userId);
        $user = $sidebarData['user'];
        if (!$user instanceof User) {
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8'], $this->view->render('errors/404', ['message' => $this->translator->trans('messages.not_found_404')], 'layouts/main'));
        }

        $privacyRepo = $this->privacyRepo ?? (function_exists('app') && app()->has(UserPrivacySettingRepositoryInterface::class) ? app(UserPrivacySettingRepositoryInterface::class) : null);
        $privacy = $privacyRepo !== null ? $privacyRepo->getByUserId($userId) : new UserPrivacySetting();

        $title = $this->translator->trans('theme.profile_nav.privacy');

        $html = $this->view->render('user/settings/privacy', array_merge($sidebarData, [
            'title' => $title,
            'pageTitle' => $title,
            'activeTab' => 'privacy',
            'user' => $user,
            'privacy' => $privacy,
        ]), 'layouts/profile');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function preferences(Psr7Request $request): Psr7Response
    {
        $userId = $this->resolveUserId();
        if ($userId <= 0) {
            $returnTo = urlencode((string)($request->getServerParams()['REQUEST_URI'] ?? route('user.settings.preferences')));
            return redirect(route('login') . '?return_to=' . $returnTo);
        }

        $sidebarData = $this->dataProvider->getSidebarData($userId);
        $user = $sidebarData['user'];
        if (!$user instanceof User) {
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8'], $this->view->render('errors/404', ['message' => $this->translator->trans('messages.not_found_404')], 'layouts/main'));
        }

        $themePrefRepo = $this->themePrefRepo ?? (function_exists('app') && app()->has(UserThemePreferenceRepositoryInterface::class) ? app(UserThemePreferenceRepositoryInterface::class) : null);
        $themePref = $themePrefRepo !== null ? $themePrefRepo->getPreferences($userId) : [];

        $tenantId = (string)($request->getAttribute('tenant_id') ?? (function_exists('config') ? config('app.tenant_id', 'default') : 'default'));
        $prefRepo = $this->prefRepo ?? (function_exists('app') && app()->has(UserPreferenceRepositoryInterface::class) ? app(UserPreferenceRepositoryInterface::class) : null);
        $preferences = $prefRepo !== null ? $prefRepo->findByUser($userId, $tenantId) : null;

        $title = $this->translator->trans('theme.profile_nav.appearance_preferences');

        $html = $this->view->render('user/settings/preferences', array_merge($sidebarData, [
            'title' => $title,
            'pageTitle' => $title,
            'activeTab' => 'preferences',
            'user' => $user,
            'themePref' => $themePref,
            'preferences' => $preferences,
        ]), 'layouts/profile');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function friends(Psr7Request $request): Psr7Response
    {
        $userId = $this->resolveUserId();
        if ($userId <= 0) {
            $returnTo = urlencode((string)($request->getServerParams()['REQUEST_URI'] ?? route('user.settings.friends')));
            return redirect(route('login') . '?return_to=' . $returnTo);
        }

        $sidebarData = $this->dataProvider->getSidebarData($userId);
        $user = $sidebarData['user'];
        if (!$user instanceof User) {
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8'], $this->view->render('errors/404', ['message' => $this->translator->trans('messages.not_found_404')], 'layouts/main'));
        }

        $friendshipRepo = $this->friendshipRepo ?? (function_exists('app') && app()->has(UserFriendshipRepositoryInterface::class) ? app(UserFriendshipRepositoryInterface::class) : null);
        $friends = $friendshipRepo !== null ? $friendshipRepo->getFriends($userId, 100) : [];
        $pendingRequests = $friendshipRepo !== null ? $friendshipRepo->getPendingRequests($userId) : ($sidebarData['pendingRequests'] ?? []);

        $title = $this->translator->trans('theme.profile_nav.friends');

        $html = $this->view->render('user/settings/friends', array_merge($sidebarData, [
            'title' => $title,
            'pageTitle' => $title,
            'activeTab' => 'friends',
            'user' => $user,
            'friends' => $friends,
            'pendingRequests' => $pendingRequests,
        ]), 'layouts/profile');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function showEmailConfirm(Psr7Request $request, array $vars = []): Psr7Response
    {
        $token = (string)($vars['token'] ?? ($request->getAttribute('token') ?? ''));
        $emailService = $this->emailChangeService ?? app(EmailChangeService::class);

        $verification = $emailService->verifyTokenForView($token);

        $html = $this->view->render('user/settings/email_confirm', [
            'token' => $token,
            'status' => $verification['status'],
            'pending' => $verification['pending'],
            'targetUser' => $verification['user'],
            'title' => $this->translator->trans('members.confirm_email_change_title'),
        ], 'layouts/main');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function confirmEmailChange(Psr7Request $request, array $vars = []): Psr7Response
    {
        $token = (string)($vars['token'] ?? ($request->getAttribute('token') ?? ''));
        $emailService = $this->emailChangeService ?? app(EmailChangeService::class);

        $locale = function_exists('current_locale') ? current_locale() : 'tr';
        $result = $emailService->confirmEmailChange($token, $locale);

        $html = $this->view->render('user/settings/email_confirm_result', [
            'token' => $token,
            'result' => $result,
            'title' => $this->translator->trans('members.confirm_email_change_title'),
        ], 'layouts/main');

        return new Psr7Response($result['success'] ? 200 : 422, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    private function resolveUserId(): int
    {
        if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['user_id'])) {
            return (int)$_SESSION['user_id'];
        }

        return (int)($_SESSION['user_id'] ?? 0);
    }
}
