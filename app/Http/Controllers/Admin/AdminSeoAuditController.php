<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Seo\SitemapPublisher;

final class AdminSeoAuditController extends AbstractAdminController
{
    private SitemapPublisher $sitemapPublisher;

    public function __construct(
        AdminResponder $responder,
        Translator $translator,
        ?SitemapPublisher $sitemapPublisher = null
    ) {
        parent::__construct($responder, $translator);
        if ($sitemapPublisher !== null) {
            $this->sitemapPublisher = $sitemapPublisher;
        } elseif (function_exists('app') && app()->has(SitemapPublisher::class)) {
            $this->sitemapPublisher = app(SitemapPublisher::class);
        } else {
            $this->sitemapPublisher = new SitemapPublisher();
        }
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $tenantId = (int)($request->getAttribute('tenant_id') ?? 1);
        $auditData = $this->collectAuditData($tenantId);

        $accept = $request->getHeaderLine('Accept');
        $format = $request->getQueryParams()['format'] ?? '';

        if (str_contains($accept, 'application/json') || $format === 'json') {
            return $this->json($auditData);
        }

        return $this->render('admin/seo/audit', [
            'title' => $this->trans('seo.audit.technical_status'),
            'audit' => $auditData,
        ]);
    }

    public function runAudit(Psr7Request $request): Psr7Response
    {
        $tenantId = (int)($request->getAttribute('tenant_id') ?? 1);
        $data = $this->collectAuditData($tenantId);

        return $this->json([
            'success' => true,
            'issues_count' => count($data['issues']),
            'data' => $data,
        ]);
    }

    private function collectAuditData(int $tenantId): array
    {
        $issues = [];

        $sitemapExists = $this->sitemapPublisher->exists($tenantId, 'sitemap.xml');
        $sitemapFile = $this->sitemapPublisher->getFilePath($tenantId, 'sitemap.xml');
        $mtime = file_exists($sitemapFile) ? filemtime($sitemapFile) : false;
        $sitemapLastMod = ($sitemapExists && $mtime !== false) ? date('c', $mtime) : null;

        if (!$sitemapExists) {
            $issues[] = [
                'severity' => 'warning',
                'category' => 'sitemap',
                'message' => $this->trans('seo.sitemap_not_ready'),
            ];
        }

        return [
            'tenant_id' => $tenantId,
            'last_checked' => date('c'),
            'sitemap' => [
                'exists' => $sitemapExists,
                'last_modified' => $sitemapLastMod,
            ],
            'issues' => $issues,
            'status' => empty($issues) ? 'healthy' : 'warning',
        ];
    }
}
