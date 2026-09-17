<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ValidationException;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Modules\Experience\Domain\Repository\TranslationOverrideRepositoryInterface;
use App\View\ThemeManager;

class TranslationOverrideApiController extends ApiController
{
    public function __construct(
        private readonly TranslationOverrideRepositoryInterface $repository,
        private readonly ThemeManager $themeManager
    ) {
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $params = $request->getQueryParams();
        $locale = strtolower(trim((string)($params['locale'] ?? 'en')));
        $theme = (string)($params['theme'] ?? $this->themeManager->getActiveTheme());
        $tenant = $this->tenantId($request);

        $allowedLocales = $this->allowedLocales();
        if (!in_array($locale, $allowedLocales, true)) {
            $locale = $allowedLocales[0] ?? 'en';
        }

        $overrides = $this->repository->getOverrides($locale, $theme, $tenant);

        return $this->jsonResponse([
            'locale' => $locale,
            'theme' => $theme,
            'overrides' => $overrides,
        ]);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        if ($userId <= 0) {
            throw new \App\Exceptions\ForbiddenException((string)__('auth.forbidden'));
        }

        $data = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];
        $locale = strtolower(trim((string)($data['locale'] ?? 'en')));
        $key = trim((string)($data['translation_key'] ?? ''));
        $value = (string)($data['value_text'] ?? '');
        $theme = trim((string)($data['theme_name'] ?? $this->themeManager->getActiveTheme()));
        $tenant = $this->tenantId($request);

        $allowedLocales = $this->allowedLocales();
        if (!in_array($locale, $allowedLocales, true)) {
            throw new ValidationException(['locale' => [__('validation.in', ['attribute' => 'locale'])]]);
        }

        if ($key === '' || !preg_match('/^[a-zA-Z0-9_\.\-]+$/', $key)) {
            throw new ValidationException(['translation_key' => [__('validation.required', ['field' => 'translation_key'])]]);
        }

        $this->repository->saveOverride($locale, $key, $value, $theme, $tenant, $userId);

        return $this->jsonResponse([
            'message' => __('messages.success'),
            'translation_key' => $key,
            'value_text' => $value,
        ]);
    }

    public function delete(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        if ($userId <= 0) {
            throw new \App\Exceptions\ForbiddenException((string)__('auth.forbidden'));
        }

        $data = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];
        $params = $request->getQueryParams();
        $locale = strtolower(trim((string)($data['locale'] ?? ($params['locale'] ?? 'en'))));
        $key = trim((string)($data['translation_key'] ?? ($params['translation_key'] ?? '')));
        $theme = trim((string)($data['theme_name'] ?? ($params['theme_name'] ?? $this->themeManager->getActiveTheme())));
        $tenant = $this->tenantId($request);

        $allowedLocales = $this->allowedLocales();
        if (!in_array($locale, $allowedLocales, true)) {
            throw new ValidationException(['locale' => [__('validation.in', ['attribute' => 'locale'])]]);
        }

        if ($key === '') {
            throw new ValidationException(['translation_key' => [__('validation.required', ['field' => 'translation_key'])]]);
        }

        $this->repository->deleteOverride($locale, $key, $theme, $tenant);

        return $this->jsonResponse([
            'message' => __('messages.success'),
            'status' => 'deleted',
        ]);
    }

    public function reset(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        if ($userId <= 0) {
            throw new \App\Exceptions\ForbiddenException((string)__('auth.forbidden'));
        }

        $data = json_decode((string)$request->getBody(), true) ?? [];
        $theme = (string)($data['theme_name'] ?? $this->themeManager->getActiveTheme());
        $locale = isset($data['locale']) ? strtolower(trim((string)$data['locale'])) : null;
        $tenant = $this->tenantId($request);

        $allowedLocales = $this->allowedLocales();
        if ($locale !== null && !in_array($locale, $allowedLocales, true)) {
            throw new ValidationException(['locale' => [__('validation.in', ['attribute' => 'locale'])]]);
        }

        $this->repository->resetOverrides($theme, $tenant, $locale);

        return $this->jsonResponse([
            'message' => __('messages.success'),
            'status' => 'reset',
        ]);
    }

    private function allowedLocales(): array
    {
        return supported_locales();
    }

    private function tenantId(Psr7Request $request): string
    {
        return (string)$request->getAttribute('tenant_id', 'default');
    }
}
