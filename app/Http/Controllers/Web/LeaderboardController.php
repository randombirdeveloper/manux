<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Enums\HttpHeader;
use App\Domain\Enums\ViewKind;
use App\Modules\Engagement\Application\Service\LeaderboardQueryService;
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
        $periodParam = (string)($params['period'] ?? 'all_time');
        $period = in_array($periodParam, ['all_time', 'monthly', 'weekly'], true)
            ? $periodParam
            : 'all_time';

        $sortParam = (string)($params['sort'] ?? 'reputation');
        $sort = in_array($sortParam, ['reputation', 'posts', 'threads'], true)
            ? $sortParam
            : 'reputation';

        $leaderboard = $this->queryService->getLeaderboard($period, 50, $sort);

        $wantsJson = str_contains($request->getHeaderLine('Accept'), 'application/json');
        $isExplicitAjax = !empty($params['ajax']) || !empty($params['json']);

        if ($wantsJson || $isExplicitAjax) {
            return new Psr7Response(200, [HttpHeader::ContentType->value => 'application/json; charset=utf-8', HttpHeader::ViewKind->value => ViewKind::Data->value], (string)json_encode([
                'success' => true,
                'period' => $period,
                'sort' => $sort,
                'leaderboard' => $leaderboard,
            ], JSON_UNESCAPED_UNICODE));
        }

        if (class_exists(\App\View\Theme\StyleLoader::class)) {
            \App\View\Theme\StyleLoader::getInstance()->enqueueLeaderboard();
        }

        $html = $this->view->render('gamification/leaderboard', [
            'leaderboard' => $leaderboard,
            'period' => $period,
            'sort' => $sort,
            'title' => $this->translator->trans('gamification.leaderboard.title'),
        ], 'layouts/main');

        return new Psr7Response(200, [HttpHeader::ContentType->value => 'text/html; charset=utf-8', HttpHeader::ViewKind->value => ViewKind::Page->value], $html);
    }
}
