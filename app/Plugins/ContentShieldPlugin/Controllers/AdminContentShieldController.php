<?php

declare(strict_types=1);

namespace App\Plugins\ContentShieldPlugin\Controllers;

use App\Http\Response;
use App\Plugins\ContentShieldPlugin\Domain\ShieldCategory;
use App\Plugins\ContentShieldPlugin\Domain\ShieldRepositoryInterface;
use App\Plugins\ContentShieldPlugin\Domain\ShieldRule;
use App\Plugins\ContentShieldPlugin\Domain\ShieldWhitelistEntry;
use App\View\TemplateEngine;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class AdminContentShieldController
{
    private ShieldRepositoryInterface $repository;
    private TemplateEngine $view;

    public function __construct(
        ?ShieldRepositoryInterface $repository = null,
        ?TemplateEngine $view = null
    ) {
        $this->repository = $repository ?? app(ShieldRepositoryInterface::class);
        $this->view = $view ?? app(TemplateEngine::class);
    }

    public function index(ServerRequestInterface $request): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $stats = $this->repository->getIncidentStats($tenantId);
        $incidents = $this->repository->findIncidents($tenantId, 50, 0);
        $rulesCount = $this->repository->countRules($tenantId);
        $categories = $this->repository->findCategories($tenantId);

        $html = $this->view->render('plugin.content_shield::admin/index', [
            'stats' => $stats,
            'incidents' => $incidents,
            'rulesCount' => $rulesCount,
            'categoriesCount' => count($categories),
            'pageTitle' => (string)__('content_shield.admin_title'),
            'activeRoute' => 'content_shield',
        ], 'layouts/admin');

        return Response::html($html);
    }

    public function rules(ServerRequestInterface $request): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $rules = $this->repository->findAllRules($tenantId, 200, 0);
        $categories = $this->repository->findCategories($tenantId);

        $html = $this->view->render('plugin.content_shield::admin/rules', [
            'rules' => $rules,
            'categories' => $categories,
            'pageTitle' => (string)__('content_shield.rules_title'),
            'activeRoute' => 'content_shield',
        ], 'layouts/admin');

        return Response::html($html);
    }

    public function storeRule(ServerRequestInterface $request): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];

        $categoryId = (int)($body['category_id'] ?? 1);
        $matchType = (string)($body['match_type'] ?? 'normalized');
        $patternsInput = trim((string)($body['patterns'] ?? ''));

        $lines = preg_split('/[\r\n,]+/', $patternsInput, -1, PREG_SPLIT_NO_EMPTY);
        if (is_array($lines)) {
            foreach ($lines as $line) {
                $p = trim($line);
                if ($p !== '') {
                    $rule = new ShieldRule(
                        tenantId: $tenantId,
                        categoryId: $categoryId,
                        pattern: $p,
                        matchType: $matchType,
                        isActive: true
                    );
                    $this->repository->saveRule($rule);
                }
            }
        }

        return Response::redirect(route('admin.content_shield.rules') . '?success=rules_saved');
    }

    public function destroyRule(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $id = (int)($vars['id'] ?? 0);

        $this->repository->deleteRule($id, $tenantId);

        if ($request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest') {
            return Response::json(['success' => true]);
        }

        return Response::redirect(route('admin.content_shield.rules') . '?success=rule_deleted');
    }

    public function whitelist(ServerRequestInterface $request): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $whitelist = $this->repository->findWhitelist($tenantId);

        $html = $this->view->render('plugin.content_shield::admin/whitelist', [
            'whitelist' => $whitelist,
            'pageTitle' => (string)__('content_shield.whitelist_title'),
            'activeRoute' => 'content_shield',
        ], 'layouts/admin');

        return Response::html($html);
    }

    public function storeWhitelist(ServerRequestInterface $request): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];

        $wordsInput = trim((string)($body['words'] ?? ''));
        $reason = trim((string)($body['reason'] ?? ''));

        $words = preg_split('/[\r\n,]+/', $wordsInput, -1, PREG_SPLIT_NO_EMPTY);
        if (is_array($words)) {
            foreach ($words as $w) {
                $word = mb_strtolower(trim($w), 'UTF-8');
                if ($word !== '') {
                    $entry = new ShieldWhitelistEntry(
                        tenantId: $tenantId,
                        word: $word,
                        reason: $reason !== '' ? $reason : null
                    );
                    $this->repository->saveWhitelistEntry($entry);
                }
            }
        }

        return Response::redirect(route('admin.content_shield.whitelist') . '?success=whitelist_saved');
    }

    public function destroyWhitelist(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $id = (int)($vars['id'] ?? 0);

        $this->repository->deleteWhitelistEntry($id, $tenantId);

        if ($request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest') {
            return Response::json(['success' => true]);
        }

        return Response::redirect(route('admin.content_shield.whitelist') . '?success=entry_deleted');
    }

    public function sandbox(ServerRequestInterface $request): ResponseInterface
    {
        $html = $this->view->render('plugin.content_shield::admin/sandbox', [
            'pageTitle' => (string)__('content_shield.sandbox_title'),
            'activeRoute' => 'content_shield',
        ], 'layouts/admin');

        return Response::html($html);
    }

    public function dismissIncident(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $id = (int)($vars['id'] ?? 0);

        $this->repository->updateIncidentStatus($id, 'dismissed', $tenantId);

        if ($request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest') {
            return Response::json(['success' => true]);
        }

        return Response::redirect(route('admin.content_shield.index') . '?success=dismissed');
    }

    public function confirmIncident(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $id = (int)($vars['id'] ?? 0);

        $this->repository->updateIncidentStatus($id, 'confirmed', $tenantId);

        if ($request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest') {
            return Response::json(['success' => true]);
        }

        return Response::redirect(route('admin.content_shield.index') . '?success=confirmed');
    }
}
