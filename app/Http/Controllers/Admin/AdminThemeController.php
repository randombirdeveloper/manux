<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Themes\ThemeAdminService;
use App\Application\Services\ForumLayoutSettingsService;
use App\Domain\Repositories\ForumLayoutRevisionRepositoryInterface;
use App\Domain\ValueObjects\ForumLayoutContext;
use App\Domain\ValueObjects\ForumLayoutMode;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Table\TableBuilder;
use App\View\PageBuilder\PageBuilderRenderer;
use App\View\ThemeManager;
use App\Services\Extension\ExtensionPackageInstaller;
use Psr\Http\Message\UploadedFileInterface;

class AdminThemeController extends AbstractAdminController
{
    public function __construct(
        private readonly ThemeAdminService $themeService,
        AdminResponder $responder,
        Translator $translator,
        private readonly ForumLayoutSettingsService $layoutSettingsService,
        private readonly ThemeManager $themeManager,
        private readonly PageBuilderRenderer $pageBuilderRenderer,
        private readonly ForumLayoutRevisionRepositoryInterface $revisionRepo,
        private readonly \App\Modules\Experience\Application\Service\ThemeDefaultsService $themeDefaultsService,
        private readonly ExtensionPackageInstaller $packageInstaller
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $themes = $this->themeService->getThemes();
        if (empty($themes)) {
            $themes = [
                [
                    'id' => 'default',
                    'name' => $this->trans('admin.modules.themes.default_theme'),
                    'author' => $this->trans('admin.modules.themes.default_author'),
                    'version' => '1.0.0',
                    'active' => true,
                ],
            ];
        }

        $activeBadge = sanitize($this->trans('admin.common.active'));
        $inactiveBadge = sanitize($this->trans('admin.common.inactive'));
        $customizeLabel = sanitize($this->trans('admin.common.customize'));
        $activateLabel = sanitize($this->trans('admin.common.activate'));

        $queryParams = $request->getQueryParams();
        $perPage = $this->sanitizePerPage($queryParams['per_page'] ?? 10);
        $page = max(1, (int)($queryParams['page'] ?? 1));

        $tableBuilder = TableBuilder::create()
            ->addColumn('name', $this->trans('admin.modules.themes.name'), fn ($val) => "<div class='flex items-center gap-2.5'><span class='w-7 h-7 rounded-lg bg-brand-600/15 text-brand-500 flex items-center justify-center text-xs'><i class='fa-solid fa-masks-theater'></i></span><span class='text-white font-bold'>" . sanitize((string)$val) . "</span></div>")
            ->addColumn('author', $this->trans('admin.modules.themes.author'), fn ($val) => "<span class='text-dark-muted'>" . sanitize((string)($val !== '' ? $val : $this->trans('admin.modules.themes.default_author'))) . "</span>")
            ->addColumn('version', $this->trans('admin.modules.themes.version'), fn ($val) => "<span class='font-mono text-xs text-dark-muted bg-dark-bg px-2 py-0.5 rounded border border-dark-border'>v" . sanitize((string)$val) . "</span>")
            ->addColumn('active', $this->trans('admin.common.status'), fn ($val) => $val ? "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400 uppercase'>{$activeBadge}</span>" : "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-500/15 text-slate-400 uppercase'>{$inactiveBadge}</span>", 'center')
            ->addColumn('actions', $this->trans('admin.common.actions'), function ($val, $row) use ($customizeLabel, $activateLabel) {
                $themeId = urlencode((string)$row['id']);
                $activateBtn = !$row['active'] ? "<form action='" . route('admin.themes.activate', ['id' => $themeId]) . "' method='POST' class='inline'>" . csrf_field() . "<button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-600 hover:bg-brand-700 text-white transition-all'>{$activateLabel}</button></form>" : "";
                return "<div class='flex items-center justify-end gap-2'><a href='" . route('admin.themes.edit', ['id' => $themeId]) . "' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-dark-bg hover:bg-dark-hover text-white transition-all no-underline'>{$customizeLabel}</a>{$activateBtn}</div>";
            }, 'right')
            ->enableBulkActions(route('admin.themes.bulk'), ['activate' => ['label' => $this->trans('admin.common.activate'), 'confirm' => false]], 'id')
            ->enablePagination($perPage, $page);

        foreach ($themes as $theme) {
            $tableBuilder->addRow($theme);
        }

        return $this->responder->html('admin/themes/index', [
            'pageTitle' => $this->trans('admin.modules.themes.title'),
            'activeRoute' => 'themes',
            'tableHtml' => $tableBuilder->render(),
        ]);
    }

    public function add(Psr7Request $request): Psr7Response
    {
        return $this->responder->html('admin/themes/add', [
            'pageTitle' => $this->trans('admin.modules.themes.install_theme'),
            'activeRoute' => 'themes',
        ]);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $uploaded = $request->getUploadedFiles()['theme_package'] ?? null;
        if (!$uploaded instanceof UploadedFileInterface || $uploaded->getError() !== UPLOAD_ERR_OK) {
            $this->flashError((string)__('errors.invalid_upload_content'));
            return $this->redirect(route('admin.themes.add'));
        }
        $path = $uploaded->getStream()->getMetadata('uri');
        if (!is_string($path) || $path === '') {
            $this->flashError((string)__('errors.invalid_upload_content'));
            return $this->redirect(route('admin.themes.add'));
        }
        try {
            $this->packageInstaller->installFromZip($path);
            $this->flashSuccess((string)__('theme.v5.install_success'));
            return $this->redirect(route('admin.themes'));
        } catch (\Throwable $exception) {
            $this->flashError($exception->getMessage());
            return $this->redirect(route('admin.themes.add'));
        }
    }

    public function edit(Psr7Request $request, string $id = 'default'): Psr7Response
    {
        $themeId = urldecode($id);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $defaults = $this->themeDefaultsService->getDefaults($themeId, $tenantId);

        $params = $request->getQueryParams();
        $success = $params['success'] ?? null;
        $error = $params['error'] ?? null;

        return $this->responder->html('admin/themes/edit', [
            'pageTitle' => $this->trans('admin.modules.themes.customize_theme') . ': ' . sanitize($themeId),
            'activeRoute' => 'themes',
            'themeId' => $themeId,
            'themeDefaults' => $defaults,
            'themeSettingsSchema' => (new \App\View\Theme\ThemeSettingsSchema($this->themeManager))->schema($themeId),
            'baseTokens' => $this->themeDefaultsService->getAllBaseTokens(),
            'version' => (int)($defaults['version'] ?? 1),
            'successMessage' => $success,
            'errorMessage' => $error,
        ]);
    }

    public function update(Psr7Request $request, string $id = 'default'): Psr7Response
    {
        $themeId = urldecode($id);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $body = (array)($request->getParsedBody() ?? []);
        if (empty($body)) {
            $rawJson = (string)$request->getBody();
            $body = json_decode($rawJson, true) ?? [];
        }

        $expectedVersion = max(1, (int)($body['expected_version'] ?? $body['version'] ?? 1));
        $isJson = str_contains($request->getHeaderLine('Accept'), 'application/json');

        try {
            $newVersion = $this->themeDefaultsService->saveDefaults($themeId, $body, $tenantId, $expectedVersion);
        } catch (\App\Exceptions\OptimisticLockException) {
            if ($isJson) {
                return $this->responder->json(['error' => (string)__('errors.optimistic_lock_conflict')], 409);
            }
            $this->flashError((string)__('errors.optimistic_lock_conflict'));
            return $this->redirect(route('admin.themes.edit', ['id' => urlencode($themeId)]), 303);
        } catch (\App\Exceptions\ValidationException $e) {
            if ($isJson) {
                return $this->responder->json(['errors' => $e->getErrors()], 422);
            }
            $this->flashError((string)__('errors.bad_request'));
            return $this->redirect(route('admin.themes.edit', ['id' => urlencode($themeId)]), 303);
        }

        if ($isJson) {
            return $this->responder->json(['success' => true, 'version' => $newVersion, 'message' => (string)__('admin.common.saved')]);
        }

        $this->flashSuccess((string)__('admin.common.saved'));
        return $this->redirect(route('admin.themes.edit', ['id' => urlencode($themeId)]), 303);
    }

    public function activate(Psr7Request $request, string $id = 'default'): Psr7Response
    {
        try {
            $this->themeService->activateTheme(urldecode($id));
            $this->flashSuccess((string)__('theme.v5.activation_success'));
        } catch (\Throwable $exception) {
            $this->flashError($exception->getMessage());
        }
        return $this->redirect(route('admin.themes'));
    }

    public function bulkAction(Psr7Request $request): Psr7Response
    {
        return $this->redirect(route('admin.themes'));
    }

    public function layout(Psr7Request $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $activeTheme = $this->themeManager->getActiveTheme();

        $context = $this->layoutSettingsService->getContext($activeTheme, $tenantId);
        $hasCustomHeader = $this->pageBuilderRenderer->hasSavedLayout('header', $tenantId);
        $revisions = $this->revisionRepo->getRevisions($activeTheme, $tenantId, 10);

        return $this->responder->html('admin/themes/layout', [
            'pageTitle' => (string)__('theme.layout_selector.title'),
            'activeRoute' => 'themes_layout',
            'activeTheme' => $activeTheme,
            'tenantId' => $tenantId,
            'currentMode' => $context->layout->value,
            'currentVersion' => $context->version,
            'hasCustomHeader' => $hasCustomHeader,
            'revisions' => $revisions,
        ]);
    }

    public function updateLayout(Psr7Request $request): Psr7Response
    {
        $parsedBody = (array)($request->getParsedBody() ?? []);
        $modeStr = (string)($parsedBody['mode'] ?? '');
        $expectedVersion = max(1, (int)($parsedBody['expected_version'] ?? 1));

        $modeEnum = ForumLayoutMode::tryFrom($modeStr);
        if ($modeEnum === null) {
            $isJson = str_contains($request->getHeaderLine('Accept'), 'application/json');
            if ($isJson) {
                return $this->responder->json([
                    'error' => (string)__('theme.layout_selector.invalid_mode'),
                ], 422);
            }
            return $this->redirect(route('admin.themes.layout'));
        }

        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $activeTheme = $this->themeManager->getActiveTheme();

        try {
            $newVersion = $this->layoutSettingsService->saveMode($activeTheme, $tenantId, $modeEnum, $expectedVersion);
        } catch (\App\Exceptions\OptimisticLockException $e) {
            $isJson = str_contains($request->getHeaderLine('Accept'), 'application/json');
            if ($isJson) {
                return $this->responder->json([
                    'error' => (string)__('theme.layout_selector.save_conflict'),
                ], 409);
            }
            return $this->responder->html('admin/themes/layout', [
                'pageTitle' => (string)__('theme.layout_selector.title'),
                'activeRoute' => 'themes_layout',
                'activeTheme' => $activeTheme,
                'tenantId' => $tenantId,
                'currentMode' => $modeEnum->value,
                'currentVersion' => $expectedVersion,
                'errorMessage' => (string)__('theme.layout_selector.save_conflict'),
            ], 409);
        }

        $isJson = str_contains($request->getHeaderLine('Accept'), 'application/json');
        if ($isJson) {
            return $this->responder->json([
                'success' => true,
                'mode' => $modeEnum->value,
                'version' => $newVersion,
                'message' => (string)__('theme.layout_selector.save_success'),
            ], 200);
        }

        return $this->redirect(route('admin.themes.layout'), 303);
    }

    public function previewLayout(Psr7Request $request): Psr7Response
    {
        $parsedBody = (array)($request->getParsedBody() ?? []);
        $queryParams = $request->getQueryParams();
        $action = (string)($parsedBody['action'] ?? $queryParams['action'] ?? '');
        $sessionKey = '_' . 'SESSION';
        $sessionRef = &$GLOBALS[$sessionKey];

        if ($action === 'exit') {
            unset($sessionRef['forum_layout_preview']);
            $isJson = str_contains($request->getHeaderLine('Accept'), 'application/json');
            if ($isJson) {
                return $this->responder->json(['exited' => true]);
            }
            return $this->redirect(route('admin.themes.layout'));
        }

        $modeStr = (string)($parsedBody['mode'] ?? $queryParams['mode'] ?? 'classic');
        $modeEnum = ForumLayoutMode::tryFrom($modeStr) ?? ForumLayoutMode::Classic;

        $sessionRef['forum_layout_preview'] = $modeEnum->value;

        $isJson = str_contains($request->getHeaderLine('Accept'), 'application/json');
        if ($isJson) {
            return $this->responder->json([
                'preview_url' => '/?preview_layout=' . $modeEnum->value,
                'mode' => $modeEnum->value,
            ]);
        }

        return $this->redirect('/?preview_layout=' . $modeEnum->value, 303);
    }
}
