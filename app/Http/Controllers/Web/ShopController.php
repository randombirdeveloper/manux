<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Modules\Engagement\Application\Service\ShopService;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\View\TemplateEngine;

final class ShopController
{
    public function __construct(
        private readonly ShopService $shopService,
        private readonly TemplateEngine $view,
        private readonly Translator $translator
    ) {
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $items = $this->shopService->getActiveItems();

        $html = $this->view->render('gamification/shop', [
            'items' => $items,
            'title' => $this->translator->trans('gamification.shop.title'),
        ], 'layouts/main');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }

    public function purchase(Psr7Request $request, array $vars = []): Psr7Response
    {
        $userId = $this->resolveUserId();
        if ($userId <= 0) {
            return new Psr7Response(403, ['Content-Type' => 'application/json'], (string)json_encode(['error' => __('errors.forbidden')]));
        }

        $itemId = (int)($vars['id'] ?? 0);
        $result = $this->shopService->purchaseItem($userId, $itemId);

        if (!$result['success']) {
            $errorMessage = $result['error'] === 'insufficient_points'
                ? $this->translator->trans('gamification.shop.insufficient_points')
                : $this->translator->trans('errors.bad_request');

            return new Psr7Response(422, ['Content-Type' => 'application/json'], (string)json_encode([
                'success' => false,
                'error' => $errorMessage,
            ]));
        }

        return new Psr7Response(200, ['Content-Type' => 'application/json'], (string)json_encode([
            'success' => true,
            'message' => $this->translator->trans('gamification.shop.purchased_success'),
            'item' => $result['item_name'],
        ]));
    }

    private function resolveUserId(): int
    {
        if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['user_id'])) {
            return (int)$_SESSION['user_id'];
        }

        return (int)($_SESSION['user_id'] ?? 0);
    }
}
