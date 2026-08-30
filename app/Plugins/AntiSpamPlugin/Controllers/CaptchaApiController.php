<?php

declare(strict_types=1);

namespace App\Plugins\AntiSpamPlugin\Controllers;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Plugins\AntiSpamPlugin\Services\Gd2CaptchaGenerator;

class CaptchaApiController extends ApiController
{
    private Gd2CaptchaGenerator $generator;

    public function __construct(?Gd2CaptchaGenerator $generator = null)
    {
        $this->generator = $generator ?? new Gd2CaptchaGenerator();
    }

    public function generate(Psr7Request $request): Psr7Response
    {
        $result = $this->generator->generateCaptcha();

        return $this->jsonResponse([
            'image' => $result['image'],
            'expires_in' => 600,
        ]);
    }

    public function verify(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $code = (string)($body['code'] ?? '');

        $isValid = $this->generator->verify($code);

        if (!$isValid) {
            return $this->errorResponse(__('errors.invalid_captcha'), 422);
        }

        return $this->jsonResponse(['valid' => true]);
    }
}
