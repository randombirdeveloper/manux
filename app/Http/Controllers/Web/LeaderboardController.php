<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Application\Gamification\LeaderboardQueryService;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\View\TemplateEngine;

final class LeaderboardController
{
    public function __construct(
        private readonly LeaderboardQueryService $queryService,
        private readonly TemplateEngine $view,
        private readonly Translator $translator
    ) {
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $params = $request->getQueryParams();
        $period = (string)($params['period'] ?? 'all_time');

        $leaderboard = $this->queryService->getLeaderboard($period, 50);

        $html = $this->view->render('gamification/leaderboard', [
            'leaderboard' => $leaderboard,
            'period' => $period,
            'title' => $this->translator->trans('gamification.leaderboard.title'),
        ]);

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }
}
