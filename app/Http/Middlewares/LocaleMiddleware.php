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
    private array $supportedLocales;
    private string $defaultLocale;

    public function __construct(?array $supportedLocales = null, ?string $defaultLocale = null)
    {
        $manager = \App\I18n\LanguageManager::getInstance();
        $this->supportedLocales = $supportedLocales ?? $manager->getSupportedLocales();
        $this->defaultLocale = $defaultLocale ?? $manager->getDefaultLocale();
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }

        $locale = $this->detectLocale($request);

        $path = $request->getUri()->getPath();
        $trimmedPath = trim($path, '/');
        $segments = explode('/', $trimmedPath);
        $firstSegment = strtolower($segments[0] ?? '');
        $hasPathPrefix = $firstSegment !== '' && in_array($firstSegment, $this->supportedLocales, true);

        $queryParams = $request->getQueryParams();
        $isExplicitSwitch = (!empty($queryParams['lang']) && in_array($queryParams['lang'], $this->supportedLocales, true))
            || (!empty($queryParams['locale']) && in_array($queryParams['locale'], $this->supportedLocales, true))
            || $hasPathPrefix;

        if (session_status() === PHP_SESSION_ACTIVE || isset($_SESSION)) {
            $_SESSION['locale'] = $locale;
            $_SESSION['lang'] = $locale;
        }

        $container = Container::getInstance();
        if ($container->has(Translator::class)) {
            $translator = $container->get(Translator::class);
            $translator->setLocale($locale);
        }

        \App\Domain\LocaleContext::set($locale);

        $request = $request->withAttribute('locale', $locale);

        $response = $handler->handle($request);

        $cookies = $request->getCookieParams();
        if ($isExplicitSwitch || (!empty($cookies['app_locale']) && $cookies['app_locale'] !== $locale)) {
            $response = $response->withAddedHeader(
                'Set-Cookie',
                "app_locale={$locale}; Path=/; Max-Age=2592000; SameSite=Lax"
            );
            if (!headers_sent()) {
                @setcookie('app_locale', $locale, [
                    'expires' => time() + 2592000,
                    'path' => '/',
                    'samesite' => 'Lax',
                    'httponly' => false,
                ]);
            }
            $_COOKIE['app_locale'] = $locale;
            $_COOKIE['locale'] = $locale;
        }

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

        $path = $request->getUri()->getPath();
        $trimmedPath = trim($path, '/');
        $segments = explode('/', $trimmedPath);
        $firstSegment = strtolower($segments[0] ?? '');
        if ($firstSegment !== '' && in_array($firstSegment, $this->supportedLocales, true)) {
            return $firstSegment;
        }

        $cookies = $request->getCookieParams();
        if (!empty($cookies['app_locale']) && in_array($cookies['app_locale'], $this->supportedLocales, true)) {
            return (string)$cookies['app_locale'];
        }
        if (!empty($cookies['locale']) && in_array($cookies['locale'], $this->supportedLocales, true)) {
            return (string)$cookies['locale'];
        }

        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }

        if (!empty($_SESSION['locale']) && is_string($_SESSION['locale']) && in_array($_SESSION['locale'], $this->supportedLocales, true)) {
            return (string)$_SESSION['locale'];
        }
        if (!empty($_SESSION['lang']) && is_string($_SESSION['lang']) && in_array($_SESSION['lang'], $this->supportedLocales, true)) {
            return (string)$_SESSION['lang'];
        }

        if (!empty($_COOKIE['app_locale']) && in_array($_COOKIE['app_locale'], $this->supportedLocales, true)) {
            return (string)$_COOKIE['app_locale'];
        }
        if (!empty($_COOKIE['locale']) && in_array($_COOKIE['locale'], $this->supportedLocales, true)) {
            return (string)$_COOKIE['locale'];
        }

        $lowerPath = strtolower($trimmedPath);
        if (str_contains($lowerPath, 'sifremi-unuttum') || str_contains($lowerPath, 'giris') || str_contains($lowerPath, 'yer-imleri') || str_contains($lowerPath, 'takip-edilenler') || str_starts_with($lowerPath, 'yonetim') || str_starts_with($lowerPath, 'konu/') || str_starts_with($lowerPath, 'kategori/')) {
            return 'tr';
        }
        if (str_contains($lowerPath, 'passwort-vergessen') || str_contains($lowerPath, 'anmelden') || str_starts_with($lowerPath, 'thema/') || str_starts_with($lowerPath, 'kategorie/')) {
            return 'de';
        }
        if (str_contains($lowerPath, 'forgot-password') || str_contains($lowerPath, 'login') || str_starts_with($lowerPath, 'thread/') || str_starts_with($lowerPath, 'category/')) {
            return 'en';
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

        return $this->defaultLocale;
    }
}
