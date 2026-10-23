<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Core\Config;
use App\View\ThemeManager;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class HttpPreloadMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly ?ThemeManager $themeManager = null,
        private readonly array $customPreloads = [],
        private readonly mixed $earlyHintsEmitter = null
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $method = strtoupper($request->getMethod());
        $isReadRequest = in_array($method, ['GET', 'HEAD'], true);

        if ($isReadRequest && $this->earlyHintsEmitter !== null && is_callable($this->earlyHintsEmitter)) {
            $earlyLinks = $this->collectPreloadLinks();
            if (!empty($earlyLinks)) {
                ($this->earlyHintsEmitter)($earlyLinks, $request);
            }
        }

        $response = $handler->handle($request);

        if (!$isReadRequest) {
            return $response;
        }

        if ($response->getStatusCode() !== 200) {
            return $response;
        }

        $contentType = $response->getHeaderLine('Content-Type');
        if ($contentType !== '' && !str_contains(strtolower($contentType), 'text/html')) {
            return $response;
        }

        $links = $this->collectPreloadLinks();

        if (!empty($links)) {
            $existing = $response->getHeaderLine('Link');
            $headerValue = $existing !== '' ? $existing . ', ' . implode(', ', $links) : implode(', ', $links);
            $response = $response->withHeader('Link', $headerValue);
        }

        return $response;
    }

    public function collectPreloadLinks(): array
    {
        $links = [];

        $tm = $this->themeManager ?? (function_exists('app') && app()->has(ThemeManager::class) ? app(ThemeManager::class) : (class_exists(ThemeManager::class) ? new ThemeManager() : null));
        if ($tm !== null) {
            $cssAsset = $tm->themeAsset('assets/css/style.css');
            if ($cssAsset !== '') {
                $links[] = "<{$cssAsset}>; rel=preload; as=style";
            }

            $jsAsset = $tm->themeAsset('assets/js/core/app.js');
            if ($jsAsset !== '') {
                $links[] = "<{$jsAsset}>; rel=preload; as=script";
            }
        }

        $configLinks = (array)Config::get('app.preload_links', []);
        $allPreloads = array_merge($this->customPreloads, $configLinks);

        foreach ($allPreloads as $preload) {
            if (is_string($preload) && $preload !== '') {
                $links[] = $preload;
            } elseif (is_array($preload) && !empty($preload['url']) && !empty($preload['as'])) {
                $link = "<{$preload['url']}>; rel=preload; as={$preload['as']}";
                if (!empty($preload['type'])) {
                    $link .= "; type={$preload['type']}";
                }
                if (!empty($preload['crossorigin']) || $preload['as'] === 'font') {
                    $link .= '; crossorigin';
                }
                if (!empty($preload['nopush'])) {
                    $link .= '; nopush';
                }
                $links[] = $link;
            }
        }

        return $links;
    }
}
