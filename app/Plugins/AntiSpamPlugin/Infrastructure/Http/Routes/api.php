<?php

declare(strict_types=1);

return [
    'api.v1.get.captcha.generate' => ['name' => 'api.v1.get.captcha.generate', 'callback' => ['App\\Plugins\\AntiSpamPlugin\\Controllers\\CaptchaApiController', 'generate'], 'methods' => ['GET'], 'path' => '/api/v1/captcha/generate'],
    'api.v1.post.captcha.verify' => ['name' => 'api.v1.post.captcha.verify', 'callback' => ['App\\Plugins\\AntiSpamPlugin\\Controllers\\CaptchaApiController', 'verify'], 'methods' => ['POST'], 'path' => '/api/v1/captcha/verify'],
];
