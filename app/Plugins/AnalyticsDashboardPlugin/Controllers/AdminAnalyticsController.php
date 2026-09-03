<?php

declare(strict_types=1);

namespace App\Plugins\AnalyticsDashboardPlugin\Controllers;

use App\Http\Controllers\Admin\AbstractAdminController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Plugins\AnalyticsDashboardPlugin\Services\AnalyticsDashboardService;

final class AdminAnalyticsController extends AbstractAdminController
{
    public function __construct(
        private readonly AnalyticsDashboardService $analytics,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        return $this->render('admin/analytics/index', [
            'pageTitle' => $this->trans('admin.analytics.title'),
            'activeRoute' => 'analytics',
            'analyticsDataUrl' => route('admin.analytics.data'),
            'analyticsCsvUrl' => route('admin.analytics.csv'),
        ]);
    }

    public function data(Psr7Request $request): Psr7Response
    {
        return $this->json(['success' => true, 'data' => $this->analytics->snapshot((int)($request->getQueryParams()['days'] ?? 30))]);
    }

    public function csv(Psr7Request $request): Psr7Response
    {
        $snapshot = $this->analytics->snapshot((int)($request->getQueryParams()['days'] ?? 30));
        $stream = fopen('php://temp', 'w+');
        if ($stream === false) {
            return $this->errorJson('errors.server_error', 500);
        }
        fputcsv($stream, ['date', 'users', 'threads', 'posts'], ',', '"', "\\");
        foreach ($snapshot['traffic']['timeline'] as $row) {
            fputcsv($stream, [$row['date'], $row['users'], $row['threads'], $row['posts']], ',', '"', "\\");
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);
        return new Psr7Response(200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="forum-analytics.csv"',
        ], is_string($csv) ? $csv : '');
    }
}
