<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Core\Container;
use App\I18n\Translator;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class LocaleMiddleware implements MiddlewareInterface
{
    private array $supportedLocales = ['en', 'tr', 'de'];
    private string $defaultLocale = 'en';

    public function __construct(array $supportedLocales = ['en', 'tr', 'de'], string $defaultLocale = 'en')
    {
        $this->supportedLocales = $supportedLocales;
        $this->defaultLocale = $defaultLocale;
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $locale = $this->detectLocale($request);

        $container = Container::getInstance();
        if ($container->has(Translator::class)) {
            /** @var Translator $translator */
            $translator = $container->get(Translator::class);
            $translator->setLocale($locale);
        }

        $request = $request->withAttribute('locale', $locale);

        $response = $handler->handle($request);
        return $response->withHeader('Content-Language', $locale);
    }

    public function detectLocale(ServerRequestInterface $request): string
    {
        $queryParams = $request->getQueryParams();
        if (!empty($queryParams['lang']) && in_array($queryParams['lang'], $this->supportedLocales, true)) {
            return (string)$queryParams['lang'];
        }
        if (!empty($queryParams['locale']) && in_array($queryParams['locale'], $this->supportedLocales, true)) {
            return (string)$queryParams['locale'];
        }

        $headerLocale = $request->getHeaderLine('X-App-Locale');
        if (!empty($headerLocale) && in_array($headerLocale, $this->supportedLocales, true)) {
            return $headerLocale;
        }

        $acceptLang = $request->getHeaderLine('Accept-Language');
        if (!empty($acceptLang)) {
            foreach (explode(',', $acceptLang) as $part) {
                $langCode = strtolower(trim(explode(';', $part)[0]));
                $shortCode = substr($langCode, 0, 2);
                if (in_array($shortCode, $this->supportedLocales, true)) {
                    return $shortCode;
                }
            }
        }

        $cookies = $request->getCookieParams();
        if (!empty($cookies['app_locale']) && in_array($cookies['app_locale'], $this->supportedLocales, true)) {
            return (string)$cookies['app_locale'];
        }

        return $this->defaultLocale;
    }
}
