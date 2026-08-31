<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\WebPushManagerInterface;
use App\Infrastructure\Services\DefaultWebPushManager;
use App\Http\Psr7Response;
use Psr\Http\Message\ServerRequestInterface;

final class WebPushApiController extends ApiController
{
    private WebPushManagerInterface $manager;

    public function __construct(?WebPushManagerInterface $manager = null)
    {
        $this->manager = $manager ?? (function_exists('app') && app()->has(WebPushManagerInterface::class) ? app(WebPushManagerInterface::class) : new DefaultWebPushManager());
    }

    public function key(ServerRequestInterface $request): Psr7Response
    {
        if (!$this->manager->isEnabled()) {
            return $this->jsonError(__('plugins.web_push.disabled'), 503);
        }
        return $this->jsonResponse([
            'public_key' => $this->manager->getPublicKey(),
        ]);
    }

    public function subscribe(ServerRequestInterface $request): Psr7Response
    {
        if (!$this->manager->isEnabled()) {
            return $this->jsonError(__('plugins.web_push.disabled'), 503);
        }
        $userId = (int)$request->getAttribute('auth_user_id', 0);
        $body = $request->getParsedBody();

        $success = $this->manager->subscribe($userId, is_array($body) ? $body : []);
        if (!$success) {
            return $this->jsonError(__('errors.bad_request'), 400);
        }

        return $this->jsonResponse([
            'message' => __('plugins.web_push.subscribed'),
        ]);
    }

    public function unsubscribe(ServerRequestInterface $request): Psr7Response
    {
        if (!$this->manager->isEnabled()) {
            return $this->jsonError(__('plugins.web_push.disabled'), 503);
        }
        $userId = (int)$request->getAttribute('auth_user_id', 0);
        $body = (array)$request->getParsedBody();
        $endpoint = (string)($body['endpoint'] ?? '');

        $this->manager->unsubscribe($userId, $endpoint);

        return $this->jsonResponse([
            'message' => __('plugins.web_push.unsubscribed'),
        ]);
    }

    public function manifest(ServerRequestInterface $request): Psr7Response
    {
        $manifest = $this->manager->getManifest();
        $json = json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        return new Psr7Response(200, [
            'Content-Type' => 'application/manifest+json; charset=utf-8',
        ], is_string($json) ? $json : '{}');
    }

    public function serviceWorker(ServerRequestInterface $request): Psr7Response
    {
        $script = $this->manager->getServiceWorkerScript();

        return new Psr7Response(200, [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Service-Worker-Allowed' => '/',
        ], $script);
    }
}
