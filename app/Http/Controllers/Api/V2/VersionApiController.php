<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V2;

use App\Core\Config;
use App\Http\Psr7Request;
use App\Http\Psr7Response;

final class VersionApiController
{
    public function show(Psr7Request $request): Psr7Response
    {
        $apiConfig = (array)(Config::get('api') ?? \App\Core\ConfigLoader::loadFile(\App\Core\Path::apiConfig()));
        $payload = json_encode([
            'version' => Config::get('api.v2.version', $apiConfig['v2']['version']),
            'status' => __('messages.active'),
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        return new Psr7Response(200, ['Content-Type' => 'application/json; charset=UTF-8'], $payload);
    }
}
