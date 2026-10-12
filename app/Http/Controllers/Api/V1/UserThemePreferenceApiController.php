<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ForbiddenException;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Modules\Experience\Domain\Repository\UserThemePreferenceRepositoryInterface;
use App\View\ThemeCustomizer;
use App\View\ThemeManager;

class UserThemePreferenceApiController extends ApiController
{
    public function __construct(
        private readonly UserThemePreferenceRepositoryInterface $preferences,
        private readonly ThemeManager $themeManager,
        private readonly ThemeCustomizer $themeCustomizer
    ) {
    }

    public function getPreferences(Psr7Request $request): Psr7Response
    {
        try {
            $userId = $this->authenticatedUserId($request);
        } catch (\App\Exceptions\UnauthorizedException $e) {
            return $this->jsonError($e->getMessage(), 401);
        }

        $tenantId = $this->tenantId($request);
        $themeName = (string)($request->getQueryParams()['theme'] ?? $this->themeManager->getActiveTheme());

        $prefs = $this->preferences->getPreferences($userId, $tenantId, $themeName);
        return $this->jsonResponse([
            'theme' => $themeName,
            'preferences' => $prefs,
        ]);
    }

    public function updatePreferences(Psr7Request $request): Psr7Response
    {
        try {
            $userId = $this->authenticatedUserId($request);
        } catch (\App\Exceptions\UnauthorizedException $e) {
            return $this->jsonError($e->getMessage(), 401);
        }

        $tenantId = $this->tenantId($request);
        $body = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];
        $themeName = (string)($body['theme'] ?? $this->themeManager->getActiveTheme());
        $incoming = (array)($body['preferences'] ?? $body);

        $cleanPrefs = [];

        if (array_key_exists('mode', $incoming)) {
            if ($incoming['mode'] === null) {
                $cleanPrefs['mode'] = null;
            } else {
                $mode = (string)$incoming['mode'];
                if (!in_array($mode, ['dark', 'light', 'midnight', 'ocean', 'auto', 'system'], true)) {
                    throw new \App\Exceptions\ValidationException(['mode' => [__('validation.in', ['attribute' => 'mode'])]]);
                }
                $cleanPrefs['mode'] = $mode;
            }
        }

        if (array_key_exists('accent', $incoming)) {
            if ($incoming['accent'] === null) {
                $cleanPrefs['accent'] = null;
            } else {
                $accent = (string)$incoming['accent'];
                if (!in_array($accent, ['crimson', 'emerald', 'indigo', 'amber', 'cyan'], true) && !preg_match('/^#[0-9a-fA-F]{6}$/', $accent)) {
                    throw new \App\Exceptions\ValidationException(['accent' => [__('validation.in', ['attribute' => 'accent'])]]);
                }
                $cleanPrefs['accent'] = $accent;
            }
        }

        if (array_key_exists('density', $incoming)) {
            if ($incoming['density'] === null) {
                $cleanPrefs['density'] = null;
            } else {
                $density = (string)$incoming['density'];
                if (!in_array($density, ['compact', 'normal', 'comfortable'], true)) {
                    throw new \App\Exceptions\ValidationException(['density' => [__('validation.in', ['attribute' => 'density'])]]);
                }
                $cleanPrefs['density'] = $density;
            }
        }

        if (array_key_exists('font_scale', $incoming)) {
            if ($incoming['font_scale'] === null) {
                $cleanPrefs['font_scale'] = null;
            } else {
                $fontScale = (string)$incoming['font_scale'];
                if (!in_array($fontScale, ['sm', 'md', 'lg', 'small', 'medium', 'large'], true) && (!is_numeric($fontScale) || (float)$fontScale < 0.7 || (float)$fontScale > 1.5)) {
                    throw new \App\Exceptions\ValidationException(['font_scale' => [__('validation.in', ['attribute' => 'font_scale'])]]);
                }
                $cleanPrefs['font_scale'] = $fontScale;
            }
        }

        if (array_key_exists('sidebar_position', $incoming)) {
            if ($incoming['sidebar_position'] === null) {
                $cleanPrefs['sidebar_position'] = null;
            } else {
                $sidebarPosition = (string)$incoming['sidebar_position'];
                if (!in_array($sidebarPosition, ['left', 'right', 'hidden', 'none'], true)) {
                    throw new \App\Exceptions\ValidationException(['sidebar_position' => [__('validation.in', ['attribute' => 'sidebar_position'])]]);
                }
                $cleanPrefs['sidebar_position'] = $sidebarPosition;
            }
        }

        if (array_key_exists('avatar_visible', $incoming)) {
            if ($incoming['avatar_visible'] === null) {
                $cleanPrefs['avatar_visible'] = null;
            } else {
                $cleanPrefs['avatar_visible'] = filter_var($incoming['avatar_visible'], FILTER_VALIDATE_BOOLEAN);
            }
        }

        if (array_key_exists('postbit_orientation', $incoming) || array_key_exists('postbit_layout', $incoming)) {
            $rawPostbit = array_key_exists('postbit_orientation', $incoming) ? $incoming['postbit_orientation'] : $incoming['postbit_layout'];
            if ($rawPostbit === null) {
                $cleanPrefs['postbit_orientation'] = null;
            } else {
                $postbitOrientation = (string)$rawPostbit;
                if (!in_array($postbitOrientation, ['horizontal', 'vertical'], true)) {
                    throw new \App\Exceptions\ValidationException(['postbit_orientation' => [__('validation.in', ['attribute' => 'postbit_orientation'])]]);
                }
                $customizations = $this->themeCustomizer->getCustomizations($themeName, $tenantId);
                $allowOverride = !isset($customizations['postbit']['user_override_allowed']) || $customizations['postbit']['user_override_allowed'] === '1' || $customizations['postbit']['user_override_allowed'] === true;
                if ($allowOverride) {
                    $cleanPrefs['postbit_orientation'] = $postbitOrientation;
                }
            }
        }

        if (array_key_exists('layout_mode', $incoming) || array_key_exists('layout', $incoming)) {
            $rawLayout = array_key_exists('layout_mode', $incoming) ? $incoming['layout_mode'] : $incoming['layout'];
            if ($rawLayout === null) {
                $cleanPrefs['layout_mode'] = null;
            } else {
                $layoutMode = (string)$rawLayout;
                if (!in_array($layoutMode, ['classic', 'sidebar'], true)) {
                    throw new \App\Exceptions\ValidationException(['layout_mode' => [__('validation.in', ['attribute' => 'layout_mode'])]]);
                }
                $cleanPrefs['layout_mode'] = $layoutMode;
            }
        }

        if (array_key_exists('font_preset', $incoming)) {
            if ($incoming['font_preset'] === null) {
                $cleanPrefs['font_preset'] = null;
            } else {
                $fontPreset = (string)$incoming['font_preset'];
                if (!in_array($fontPreset, ['modern', 'jakarta', 'editorial'], true)) {
                    throw new \App\Exceptions\ValidationException(['font_preset' => [__('validation.in', ['attribute' => 'font_preset'])]]);
                }
                $cleanPrefs['font_preset'] = $fontPreset;
            }
        }

        $this->preferences->savePreferences($userId, $cleanPrefs, $tenantId, $themeName);

        return $this->jsonResponse([
            'theme' => $themeName,
            'preferences' => $this->preferences->getPreferences($userId, $tenantId, $themeName),
            'message' => __('messages.success'),
        ]);
    }

    private function tenantId(Psr7Request $request): string
    {
        return (string)$request->getAttribute('tenant_id', 'default');
    }
}
