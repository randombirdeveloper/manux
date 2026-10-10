<?php

declare(strict_types=1);

namespace App\Plugins\ProfileDecorationPlugin\Controllers;

use App\Domain\Enums\UserRole;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Plugins\ProfileDecorationPlugin\Entities\AvatarFrame;
use App\Plugins\ProfileDecorationPlugin\Services\DecorationService;

class ProfileDecorationApiController extends ApiController
{
    private DecorationService $service;

    public function __construct(?DecorationService $service = null)
    {
        $this->service = $service ?? new DecorationService();
    }

    public function availableFrames(Psr7Request $request): Psr7Response
    {
        $rep = (int)($_SESSION['reputation'] ?? 0);
        $roleId = (int)($_SESSION['role_id'] ?? UserRole::GUEST->value);

        $frames = $this->service->getAvailableFrames($rep, $roleId);
        $data = array_map(static function (AvatarFrame $f): array {
            return [
                'id' => $f->id,
                'name' => $f->name,
                'asset_path' => $f->asset_path,
                'css_class' => $f->css_class,
                'min_reputation' => $f->min_reputation,
            ];
        }, $frames);

        return $this->jsonResponse(['data' => $data]);
    }

    public function equipFrame(Psr7Request $request): Psr7Response
    {
        $currentUserId = $this->authenticatedUserId($request);
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $frameId = !empty($body['frame_id']) ? (int)$body['frame_id'] : null;

        $this->service->equipFrame($currentUserId, $frameId);

        return $this->jsonResponse(['message' => __('plugins.profile_decoration.frame_equipped')]);
    }

    public function setBanner(Psr7Request $request): Psr7Response
    {
        $currentUserId = $this->authenticatedUserId($request);
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $bannerUrl = trim((string)($body['banner_url'] ?? ''));

        $this->service->setBanner($currentUserId, $bannerUrl);

        return $this->jsonResponse(['message' => __('plugins.profile_decoration.banner_updated')]);
    }
}
