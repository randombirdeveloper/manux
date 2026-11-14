<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Core\Config;
use App\Database\QueryProfiler;
use App\Domain\Enums\HtmxHeader;
use App\Http\Psr7Response;
use App\View\Theme\StyleLoader;
use App\View\ViewRenderer;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class DebugToolbarMiddleware implements MiddlewareInterface
{
    private QueryProfiler $profiler;
    private ?bool $forceEnabled;

    public function __construct(?QueryProfiler $profiler = null, ?bool $forceEnabled = null)
    {
        $this->profiler = $profiler ?? QueryProfiler::getInstance();
        $this->forceEnabled = $forceEnabled;
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (!$this->isEnabled($this->forceEnabled)) {
            return $handler->handle($request);
        }

        if ($this->forceEnabled === null && PHP_SAPI !== 'cli') {
            if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
                @session_start();
            }
            $userId = (int)($request->getAttribute('auth_user_id') ?? ($_SESSION['user_id'] ?? 0));
            if (empty($_SESSION['is_admin']) && !\App\Security\SuperAdminGuard::isSuperAdmin($userId)) {
                return $handler->handle($request);
            }
        }

        $method = strtoupper($request->getMethod());
        if ($method === 'HEAD' || str_starts_with($request->getUri()->getPath(), '/api/')) {
            return $handler->handle($request);
        }

        $wasEnabled = $this->profiler->isEnabled();
        $this->profiler->reset();
        $this->profiler->setEnabled(true);

        $styleLoader = StyleLoader::getInstance();
        $styleLoader->enqueueDebugToolbar();

        $request = $request->withAttribute('debug_toolbar_active', true);
        $startTime = microtime(true);

        try {
            $response = $handler->handle($request);
        } finally {
            $this->profiler->setEnabled($wasEnabled);
        }

        $duration = round((microtime(true) - $startTime) * 1000.0, 2);
        $peakMemory = round(memory_get_peak_usage() / 1024 / 1024, 2);

        $queryCount = $this->profiler->getQueryCount();
        $queryDuration = round((float)$this->profiler->getTotalDuration(), 2);
        $slowQueries = $this->profiler->getSlowQueries();
        $nPlusOne = $this->profiler->detectNPlusOne();
        $rawPath = (string)$request->getUri()->getPath();
        $cleanPath = $rawPath === '' ? '/' : $rawPath;
        $routeInfo = $method . ' ' . $cleanPath;

        $toolbarData = [
            'duration' => $duration,
            'peak_memory' => $peakMemory,
            'query_count' => $queryCount,
            'query_duration' => $queryDuration,
            'slow_query_count' => count($slowQueries),
            'n_plus_one_count' => count($nPlusOne),
            'method' => $method,
            'path' => $cleanPath,
            'is_poll' => $this->isPollRequest($request),
        ];

        $toolbarJson = (string)json_encode($toolbarData, JSON_UNESCAPED_SLASHES);

        $statusCode = $response->getStatusCode();
        if ($statusCode >= 300 && $statusCode < 400) {
            return $response
                ->withHeader('X-Debug-Toolbar', $toolbarJson)
                ->withHeader('Cache-Control', 'private, no-cache, no-store, must-revalidate');
        }

        $contentType = strtolower($response->getHeaderLine('Content-Type'));
        if (!str_contains($contentType, 'text/html')) {
            return $response
                ->withHeader('X-Debug-Toolbar', $toolbarJson)
                ->withHeader('Cache-Control', 'private, no-cache, no-store, must-revalidate');
        }

        $body = (string)$response->getBody();
        if ($body === '' || str_contains($body, 'id="manux-debug-toolbar"') || !str_contains($body, '</body>')) {
            return $response
                ->withHeader('X-Debug-Toolbar', $toolbarJson)
                ->withHeader('Cache-Control', 'private, no-cache, no-store, must-revalidate');
        }

        $toolbarHtml = ViewRenderer::capture('themes/default/partials/debug-toolbar.twig', [
            'duration' => $duration,
            'peakMemory' => $peakMemory,
            'queryCount' => $queryCount,
            'queryDuration' => $queryDuration,
            'slowQueryCount' => count($slowQueries),
            'nPlusOneCount' => count($nPlusOne),
            'routeInfo' => $routeInfo,
            'method' => $method,
            'path' => $cleanPath,
        ]);

        $injectedBody = str_replace('</body>', $toolbarHtml . '</body>', $body);
        $headers = $response->getHeaders();
        unset($headers['Content-Length'], $headers['content-length']);

        $newResponse = new Psr7Response($statusCode, $headers);
        $newResponse->getBody()->write($injectedBody);

        return $newResponse
            ->withHeader('X-Debug-Toolbar', $toolbarJson)
            ->withHeader('Cache-Control', 'private, no-cache, no-store, must-revalidate');
    }

    public function isEnabled(?bool $forceEnabled = null): bool
    {
        if ($forceEnabled !== null) {
            return $forceEnabled;
        }

        $appEnv = strtolower(trim((string)($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: Config::get('app.env', 'production'))));
        if (!in_array($appEnv, ['local', 'development', 'testing'], true)) {
            return false;
        }

        $appDebug = $_ENV['APP_DEBUG'] ?? getenv('APP_DEBUG');
        if ($appDebug === null || $appDebug === false || $appDebug === '') {
            $appDebug = Config::get('app.debug', false);
        }

        return filter_var($appDebug, FILTER_VALIDATE_BOOLEAN);
    }

    private function isPollRequest(ServerRequestInterface $request): bool
    {
        if ($request->getHeaderLine('X-Polling') !== '') {
            return true;
        }

        $hxSource = $request->getHeaderLine(HtmxHeader::Source->value);
        if (str_contains(strtolower($hxSource), 'poll')) {
            return true;
        }

        $path = $request->getUri()->getPath();
        if (str_contains($path, '/unread-count') || str_contains($path, '/poll')) {
            return true;
        }

        $queryParams = $request->getQueryParams();
        if (isset($queryParams['poll']) || isset($queryParams['polling'])) {
            return true;
        }

        return false;
    }
}
