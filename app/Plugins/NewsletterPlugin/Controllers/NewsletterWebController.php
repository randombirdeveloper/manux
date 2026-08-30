<?php

declare(strict_types=1);

namespace App\Plugins\NewsletterPlugin\Controllers;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Plugins\NewsletterPlugin\Services\NewsletterDispatcher;

class NewsletterWebController extends ApiController
{
    private NewsletterDispatcher $dispatcher;

    public function __construct(?NewsletterDispatcher $dispatcher = null)
    {
        $this->dispatcher = $dispatcher ?? new NewsletterDispatcher();
    }

    public function subscribe(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $email = trim((string)($body['email'] ?? ''));
        $name = !empty($body['name']) ? trim((string)$body['name']) : null;

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return $this->errorResponse(__('validation.email', ['field' => 'email']), 422);
        }

        $sub = $this->dispatcher->subscribe($email, $name);

        return $this->jsonResponse([
            'message' => __('plugins.newsletter.subscribed_success'),
            'email' => $sub->email,
        ], 201);
    }

    public function unsubscribe(Psr7Request $request, string $token): Psr7Response
    {
        $success = $this->dispatcher->unsubscribe($token);

        if (!$success) {
            return $this->errorResponse(__('plugins.newsletter.token_invalid'), 404);
        }

        return $this->jsonResponse(['message' => __('plugins.newsletter.unsubscribed_success')]);
    }
}
