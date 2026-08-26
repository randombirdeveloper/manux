<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Core\Config;
use App\Http\Psr7Response;
use App\I18n\Translator;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

class ExceptionHandler
{
    private Translator $translator;

    public function __construct(?Translator $translator = null)
    {
        $this->translator = $translator ?? new Translator();
    }

    public function handle(Throwable $exception, ?ServerRequestInterface $request = null): Psr7Response
    {
        $statusCode = 500;
        $headers = [];

        if ($exception instanceof HttpException) {
            $statusCode = $exception->getStatusCode();
            $headers = $exception->getHeaders();
        } else {
            $code = (int) $exception->getCode();
            if ($code >= 400 && $code <= 599) {
                $statusCode = $code;
            }
        }

        $isDebug = (bool) Config::get('app.debug', false);

        if ($this->shouldReturnJson($request)) {
            return $this->renderJsonResponse($exception, $statusCode, $headers, $isDebug);
        }

        return $this->renderHtmlResponse($exception, $statusCode, $headers, $isDebug);
    }

    private function shouldReturnJson(?ServerRequestInterface $request): bool
    {
        if ($request === null) {
            return isset($_SERVER['REQUEST_URI']) && str_contains($_SERVER['REQUEST_URI'], '/api/');
        }

        $path = $request->getUri()?->getPath() ?? '';
        if (str_starts_with($path, '/api/')) {
            return true;
        }

        $accept = $request->getHeaderLine('Accept');
        if (str_contains($accept, 'application/json') || str_contains($accept, 'application/problem+json')) {
            return true;
        }

        return false;
    }

    private function renderJsonResponse(Throwable $exception, int $statusCode, array $extraHeaders, bool $isDebug): Psr7Response
    {
        $title = $this->getLocalizedTitle($statusCode);
        $detail = $isDebug || $statusCode < 500 ? $exception->getMessage() : $this->translator->trans('messages.server_error');

        $problemDetails = [
            'success' => false,
            'message' => $detail,
            'error' => $detail,
            'type' => 'https://tools.ietf.org/html/rfc7807',
            'title' => $title,
            'status' => $statusCode,
            'detail' => $detail,
            'timestamp' => date(DATE_ATOM),
        ];

        if ($exception instanceof ValidationException) {
            $problemDetails['invalid_params'] = $exception->getErrors();
            $problemDetails['errors'] = $exception->getErrors();
        }

        if ($isDebug) {
            $problemDetails['exception'] = get_class($exception);
            $problemDetails['file'] = $exception->getFile();
            $problemDetails['line'] = $exception->getLine();
            $problemDetails['trace'] = explode("\n", $exception->getTraceAsString());
        }

        $headers = array_merge(['Content-Type' => 'application/problem+json'], $extraHeaders);

        return new Psr7Response(
            $statusCode,
            $headers,
            json_encode($problemDetails, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        );
    }

    private function renderHtmlResponse(Throwable $exception, int $statusCode, array $extraHeaders, bool $isDebug): Psr7Response
    {
        if ($statusCode === 404 && !$isDebug) {
            $uri = $_SERVER['REQUEST_URI'] ?? '';
            $adminBasePath = '/' . (function_exists('admin_prefix') ? admin_prefix() : 'admin');
            $isAdminRequest = str_starts_with($uri, $adminBasePath) || str_contains($uri, $adminBasePath);
            $templateEngine = new \App\View\TemplateEngine();
            try {
                $templateName = $isAdminRequest ? 'admin/errors/404' : 'errors/404';
                $html = $templateEngine->render($templateName, [
                    'pageTitle' => $isAdminRequest ? __('admin.login.not_found_title') : __('messages.not_found_404'),
                ], null);
                $headers = array_merge(['Content-Type' => 'text/html; charset=UTF-8'], $extraHeaders);
                return new Psr7Response(404, $headers, $html);
            } catch (\Throwable) {
                // Fallback to default card below
            }
        }

        // Detect language from query parameter, session, or cookie
        $requestedLang = $_GET['lang'] ?? $_SESSION['locale'] ?? $_COOKIE['locale'] ?? 'tr';
        $currentLocale = strtolower((string) $requestedLang);
        if (!in_array($currentLocale, ['tr', 'en', 'de'], true)) {
            $currentLocale = 'tr';
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['locale'] = $currentLocale;
        }

        // Set locale on current Translator instance before generating text
        $this->translator->setLocale($currentLocale);

        if (function_exists('app')) {
            try {
                $container = app()->getContainer();
                if ($container->has(Translator::class)) {
                    $container->get(Translator::class)->setLocale($currentLocale);
                }
            } catch (\Throwable) {
                // Ignore if container is not bound
            }
        }

        $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $queryParams = $_GET;
        
        $queryParams['lang'] = 'tr';
        $trUrl = htmlspecialchars($uriPath . '?' . http_build_query($queryParams), ENT_QUOTES, 'UTF-8');
        
        $queryParams['lang'] = 'en';
        $enUrl = htmlspecialchars($uriPath . '?' . http_build_query($queryParams), ENT_QUOTES, 'UTF-8');
        
        $queryParams['lang'] = 'de';
        $deUrl = htmlspecialchars($uriPath . '?' . http_build_query($queryParams), ENT_QUOTES, 'UTF-8');

        $title = htmlspecialchars($this->getLocalizedTitle($statusCode), ENT_QUOTES, 'UTF-8');
        $message = htmlspecialchars($isDebug || $statusCode < 500 ? $exception->getMessage() : $this->translator->trans('messages.server_error'), ENT_QUOTES, 'UTF-8');
        $requestUri = htmlspecialchars($_SERVER['REQUEST_URI'] ?? '/', ENT_QUOTES, 'UTF-8');
        $timestamp = date('Y-m-d H:i:s T');
        $correlationId = 'ERR-' . strtoupper(substr(md5($exception->getFile() . $exception->getLine() . $message . time()), 0, 8));
        $redirectHomeUrl = function_exists('route') ? route('admin.dashboard') : ('/' . (function_exists('admin_prefix') ? admin_prefix() : 'admin'));

        $rawPayload = "Status: {$statusCode}\nTitle: {$title}\nMessage: {$message}\nFile: " . $exception->getFile() . ":" . $exception->getLine() . "\nClass: " . get_class($exception) . "\nTimestamp: {$timestamp}\nURI: {$requestUri}\n\nStack Trace:\n" . $exception->getTraceAsString();
        $rawPayloadHtml = htmlspecialchars($rawPayload, ENT_QUOTES, 'UTF-8');

        // Localized Dictionary Strings
        $txtTechnicalDetails = htmlspecialchars($this->translator->trans('admin.error_page.technical_details'), ENT_QUOTES, 'UTF-8');
        $txtFile = htmlspecialchars($this->translator->trans('admin.error_page.file'), ENT_QUOTES, 'UTF-8');
        $txtTimestamp = htmlspecialchars($this->translator->trans('admin.error_page.timestamp'), ENT_QUOTES, 'UTF-8');
        $txtStatusCode = htmlspecialchars($this->translator->trans('admin.error_page.status_code'), ENT_QUOTES, 'UTF-8');
        $txtRequestUri = htmlspecialchars($this->translator->trans('admin.error_page.request_uri'), ENT_QUOTES, 'UTF-8');
        $txtCopyDetails = htmlspecialchars($this->translator->trans('admin.error_page.copy_details'), ENT_QUOTES, 'UTF-8');
        $txtCopied = htmlspecialchars($this->translator->trans('admin.error_page.copied'), ENT_QUOTES, 'UTF-8');
        $txtRefresh = htmlspecialchars($this->translator->trans('admin.error_page.refresh'), ENT_QUOTES, 'UTF-8');
        $txtBackToHome = htmlspecialchars($this->translator->trans('admin.error_page.back_to_home'), ENT_QUOTES, 'UTF-8');
        $txtPreviousPage = htmlspecialchars($this->translator->trans('admin.error_page.previous_page'), ENT_QUOTES, 'UTF-8');
        $txtCustomizerTitle = htmlspecialchars($this->translator->trans('admin.error_page.customizer_title'), ENT_QUOTES, 'UTF-8');
        $txtAppearanceMode = htmlspecialchars($this->translator->trans('admin.error_page.appearance_mode'), ENT_QUOTES, 'UTF-8');
        $txtDarkMode = htmlspecialchars($this->translator->trans('admin.error_page.dark_mode'), ENT_QUOTES, 'UTF-8');
        $txtLightMode = htmlspecialchars($this->translator->trans('admin.error_page.light_mode'), ENT_QUOTES, 'UTF-8');
        $txtColorPalette = htmlspecialchars($this->translator->trans('admin.error_page.color_palette'), ENT_QUOTES, 'UTF-8');
        $txtHandlerTag = htmlspecialchars($this->translator->trans('admin.error_page.handler_tag'), ENT_QUOTES, 'UTF-8');
        $txtStatusServer = htmlspecialchars($this->translator->trans('admin.error_page.status_server', ['status' => $statusCode]), ENT_QUOTES, 'UTF-8');

        $debugHtml = '';
        if ($isDebug) {
            $file = htmlspecialchars($exception->getFile(), ENT_QUOTES, 'UTF-8');
            $line = $exception->getLine();
            $trace = htmlspecialchars($exception->getTraceAsString(), ENT_QUOTES, 'UTF-8');
            $class = htmlspecialchars(get_class($exception), ENT_QUOTES, 'UTF-8');
            $rawTracePayload = "Class: {$class}\nFile: {$file}:{$line}\n\nStack Trace:\n" . $exception->getTraceAsString();
            $rawTracePayloadHtml = htmlspecialchars($rawTracePayload, ENT_QUOTES, 'UTF-8');

            $debugHtml = "
            <div class='rounded-xl bg-dark-bg/90 border border-dark-border p-4 text-left space-y-3 shadow-inner relative'>
                <div id='raw-trace-payload' class='hidden'>{$rawTracePayloadHtml}</div>
                <div class='flex items-center justify-between border-b border-dark-border/80 pb-2.5 flex-wrap gap-2'>
                    <div class='flex items-center gap-2'>
                        <button type='button' id='btn-toggle-trace' class='text-xs font-bold text-white flex items-center gap-2 cursor-pointer hover:text-brand-primary transition-colors'>
                            <i class='fa-solid fa-chevron-down text-[10px] text-dark-muted transition-transform duration-200' id='trace-chevron'></i>
                            <span>{$txtTechnicalDetails}</span>
                        </button>
                    </div>
                    <div class='flex items-center gap-2 shrink-0'>
                        <button type='button' id='btn-copy-trace' data-original-text='{$txtCopyDetails}' data-copied-text='{$txtCopied}' class='h-7 px-2.5 rounded-lg bg-dark-surface border border-dark-border text-[11px] font-semibold text-dark-muted hover:text-white transition-all flex items-center gap-1.5 shadow-sm active:scale-95 cursor-pointer theme-brand-border'>
                            <i class='fa-solid fa-copy text-[10px]' id='copy-trace-icon'></i>
                            <span id='copy-trace-text'>{$txtCopyDetails}</span>
                        </button>
                        <div class='h-7 px-2.5 rounded-lg bg-rose-500/10 text-rose-400 border border-rose-500/20 text-[11px] font-mono font-semibold flex items-center gap-1.5 shadow-sm'>
                            <i class='fa-solid fa-triangle-exclamation text-[10px] text-rose-400'></i>
                            <span>{$class}</span>
                        </div>
                    </div>
                </div>

                <div id='trace-container' class='space-y-2 font-mono text-xs'>
                    <div class='text-dark-muted flex items-center gap-1.5 overflow-x-auto text-[11px] py-1'>
                        <i class='fa-solid fa-folder-open text-amber-400 text-[10px]'></i>
                        <span>{$txtFile}:</span>
                        <code class='text-slate-200 font-bold'>{$file}:{$line}</code>
                    </div>

                    <div class='max-h-64 overflow-y-auto overflow-x-auto p-3 rounded-lg bg-black/40 border border-dark-border/60 text-[11px] leading-relaxed text-slate-300 font-mono select-text custom-scrollbar'>
                        <pre class='m-0 whitespace-pre-wrap break-all'>{$trace}</pre>
                    </div>
                </div>
            </div>";
        }

        $flagImg = $currentLocale === 'en' ? 'us' : ($currentLocale === 'de' ? 'de' : 'tr');

        $html = "<!DOCTYPE html>
<html lang='{$currentLocale}' class='dark'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>{$title} - " . (defined('APP_NAME') ? APP_NAME : 'Manux') . "</title>

    <!-- Google Font: Outfit -->
    <link rel='preconnect' href='https://fonts.googleapis.com'>
    <link rel='preconnect' href='https://fonts.gstatic.com' crossorigin>
    <link href='https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&display=swap' rel='stylesheet'>

    <!-- FontAwesome 6 Icons -->
    <link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css' crossorigin='anonymous' referrerpolicy='no-referrer' />

    <!-- Tailwind CSS CDN -->
    <script src='https://cdn.tailwindcss.com'></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: { outfit: ['Outfit', 'sans-serif'] },
                    colors: {
                        brand: { DEFAULT: '#eb1536', hover: '#be123c', 600: '#eb1536', 700: '#be123c' },
                        dark: { bg: '#040507', surface: '#0a0b0e', border: '#181a22', muted: '#94a3b8' }
                    }
                }
            }
        }
    </script>

    <!-- Extracted External CSS Stylesheet -->
    <link rel='stylesheet' href='/assets/css/error-page.css'>

    <!-- Inline Theme Preference Bootstrapper -->
    <script>
    (function() {
        try {
            var mode = localStorage.getItem('theme_mode') || 'dark';
            var accent = localStorage.getItem('theme_accent') || 'crimson';
            var root = document.documentElement;
            if (mode === 'light') { root.classList.remove('dark'); root.classList.add('light'); }
            else { root.classList.remove('light'); root.classList.add('dark'); }
        } catch(e) {}
    })();
    </script>
</head>
<body class='bg-dark-bg text-white font-outfit min-h-screen flex items-center justify-center p-4 selection:bg-brand-600 selection:text-white relative overflow-x-hidden'>

    <!-- Interactive Canvas Particles Background -->
    <canvas id='particles-canvas' class='fixed inset-0 pointer-events-none z-0'></canvas>

    <!-- Ambient Background Lighting -->
    <div class='fixed inset-0 pointer-events-none overflow-hidden z-0'>
        <div class='absolute -top-40 -left-40 w-96 h-96 rounded-full blur-3xl transition-colors duration-500' style='background: var(--brand-muted-bg, rgba(235, 21, 54, 0.15));'></div>
        <div class='absolute -bottom-40 -right-40 w-96 h-96 bg-emerald-600/10 rounded-full blur-3xl'></div>
    </div>

    <!-- Hidden Raw Error Payload for Copying -->
    <div id='raw-error-payload' class='hidden'>{$rawPayloadHtml}</div>

    <!-- Main Standalone Card Container -->
    <div class='error-card-container w-full max-w-2xl bg-dark-surface/90 border border-dark-border rounded-2xl shadow-2xl p-6 sm:p-8 backdrop-blur-xl relative z-10 space-y-6 text-center sm:text-left'>

        <!-- Header: Brand Title, Status Badge & Flagged Custom Language Select -->
        <div class='flex flex-wrap items-center justify-between gap-3 border-b border-dark-border pb-4'>
            <div class='flex items-center gap-2.5 mx-auto sm:mx-0'>
                <div class='w-10 h-10 rounded-xl theme-brand-bg flex items-center justify-center text-white text-xl shadow-lg transition-all duration-300'>
                    <i class='fa-solid fa-triangle-exclamation'></i>
                </div>
                <div class='text-left'>
                    <span class='text-lg font-black tracking-wider uppercase block leading-tight text-white'>MANUX</span>
                    <span class='text-[9px] font-bold tracking-widest uppercase block theme-brand-text'>{$txtHandlerTag}</span>
                </div>
            </div>

            <div class='flex items-center gap-2 mx-auto sm:mx-0'>
                <!-- Status Badge -->
                <div class='px-3 py-1.5 rounded-xl bg-dark-bg border border-dark-border flex items-center gap-2 shadow-inner'>
                    <span class='w-2 h-2 rounded-full animate-pulse theme-brand-bg'></span>
                    <span class='text-xs font-bold font-mono tracking-wide text-white'>{$txtStatusServer}</span>
                </div>

                <!-- Custom Language Dropdown Select with Flags -->
                <div class='relative' id='error-language-container'>
                    <button type='button' id='error-lang-toggle' class='px-2.5 py-1.5 rounded-xl border border-dark-border bg-dark-bg hover:bg-dark-hover text-white text-xs font-semibold flex items-center gap-2 transition-all cursor-pointer' title='Language / Dil'>
                        <img src='https://flagcdn.com/w40/{$flagImg}.png' class='w-4 h-3 object-cover rounded-sm shadow-sm' alt='Flag' />
                        <span class='uppercase font-bold text-[11px]'>{$currentLocale}</span>
                        <i class='fa-solid fa-chevron-down text-[10px] text-dark-muted'></i>
                    </button>
                    <div id='error-lang-dropdown' class='hidden absolute right-0 top-10 w-36 z-50 bg-dark-surface border border-dark-border rounded-xl shadow-2xl p-1.5 space-y-1 backdrop-blur-md'>
                        <a href='{$trUrl}' class='flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-xs font-medium text-white hover:bg-dark-hover transition-colors no-underline'>
                            <img src='https://flagcdn.com/w40/tr.png' class='w-4 h-3 object-cover rounded-sm shadow-sm' alt='TR' />
                            <span>Türkçe (TR)</span>
                        </a>
                        <a href='{$enUrl}' class='flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-xs font-medium text-white hover:bg-dark-hover transition-colors no-underline'>
                            <img src='https://flagcdn.com/w40/us.png' class='w-4 h-3 object-cover rounded-sm shadow-sm' alt='EN' />
                            <span>English (EN)</span>
                        </a>
                        <a href='{$deUrl}' class='flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-xs font-medium text-white hover:bg-dark-hover transition-colors no-underline'>
                            <img src='https://flagcdn.com/w40/de.png' class='w-4 h-3 object-cover rounded-sm shadow-sm' alt='DE' />
                            <span>Deutsch (DE)</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Exception Title & Message -->
        <div class='space-y-3 text-left'>
            <div class='flex items-center justify-between gap-3 flex-wrap'>
                <h1 class='text-xl sm:text-2xl font-extrabold text-white tracking-tight leading-snug m-0'>{$title}</h1>
                <div class='flex items-center gap-2 shrink-0'>
                    <!-- ID Badge with Fingerprint Icon -->
                    <div class='h-8 px-3 rounded-lg bg-dark-bg border border-dark-border text-xs font-mono text-dark-muted font-semibold flex items-center gap-1.5 shadow-inner'>
                        <i class='fa-solid fa-fingerprint text-[11px] theme-brand-text'></i>
                        <span>ID: {$correlationId}</span>
                    </div>

                    <!-- Functional Copy Button -->
                    <button type='button' id='btn-copy-error' data-original-text='{$txtCopyDetails}' data-copied-text='{$txtCopied}' class='h-8 px-3 rounded-lg bg-dark-surface border border-dark-border text-xs font-semibold text-dark-muted hover:text-white transition-all flex items-center gap-1.5 shadow-md active:scale-95 cursor-pointer theme-brand-border'>
                        <i class='fa-solid fa-copy text-[11px]' id='copy-icon'></i>
                        <span id='copy-text'>{$txtCopyDetails}</span>
                    </button>
                </div>
            </div>

            <div class='p-4 sm:p-5 rounded-xl bg-dark-bg/90 border border-dark-border/90 text-sm font-mono text-slate-200 leading-relaxed break-all shadow-inner'>
                {$message}
            </div>
        </div>

        <!-- Stack Trace Accordion -->
        {$debugHtml}

        <!-- Correlation Meta Info -->
        <div class='grid grid-cols-1 sm:grid-cols-3 gap-3 text-[11px] text-dark-muted text-left'>
            <div class='flex items-center gap-2.5 min-w-0 p-3 rounded-xl bg-dark-bg/60 border border-dark-border/80 shadow-sm'>
                <div class='w-8 h-8 rounded-lg bg-rose-500/10 border border-rose-500/20 flex items-center justify-center text-rose-400 text-xs shrink-0'>
                    <i class='fa-regular fa-clock'></i>
                </div>
                <div class='min-w-0 flex-1 overflow-hidden'>
                    <span class='block text-[9px] uppercase font-bold text-dark-muted/70 leading-none mb-1'>{$txtTimestamp}</span>
                    <span class='font-mono text-slate-300 text-[11px] font-semibold truncate block' title='{$timestamp}'>{$timestamp}</span>
                </div>
            </div>
            <div class='flex items-center gap-2.5 min-w-0 p-3 rounded-xl bg-dark-bg/60 border border-dark-border/80 shadow-sm'>
                <div class='w-8 h-8 rounded-lg bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-400 text-xs shrink-0'>
                    <i class='fa-solid fa-server'></i>
                </div>
                <div class='min-w-0 flex-1 overflow-hidden'>
                    <span class='block text-[9px] uppercase font-bold text-dark-muted/70 leading-none mb-1'>{$txtStatusCode}</span>
                    <span class='font-mono text-slate-300 text-[11px] font-semibold block'>{$statusCode}</span>
                </div>
            </div>
            <div class='flex items-center gap-2.5 min-w-0 p-3 rounded-xl bg-dark-bg/60 border border-dark-border/80 shadow-sm'>
                <div class='w-8 h-8 rounded-lg bg-indigo-500/10 border border-indigo-500/20 flex items-center justify-center text-indigo-400 text-xs shrink-0'>
                    <i class='fa-solid fa-link'></i>
                </div>
                <div class='min-w-0 flex-1 overflow-hidden'>
                    <span class='block text-[9px] uppercase font-bold text-dark-muted/70 leading-none mb-1'>{$txtRequestUri}</span>
                    <span class='font-mono text-slate-300 text-[11px] font-semibold truncate block' title='{$requestUri}'>{$requestUri}</span>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class='grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1'>
            <button onclick='window.location.reload()' class='action-btn-retouched border-glow-hover py-3 px-4 rounded-xl bg-dark-bg border border-dark-border hover:border-dark-muted text-white font-semibold text-xs transition-all flex items-center justify-center gap-2 cursor-pointer shadow-md'>
                <i class='fa-solid fa-rotate-right text-dark-muted'></i>
                <span>{$txtRefresh}</span>
            </button>
            <a href='{$redirectHomeUrl}' class='action-btn-retouched group py-3 px-4 rounded-xl theme-brand-bg theme-brand-bg-hover text-white font-semibold text-xs transition-all shadow-lg flex items-center justify-center gap-2 no-underline cursor-pointer'>
                <i class='fa-solid fa-house'></i>
                <span>{$txtBackToHome}</span>
            </a>
            <button onclick='window.history.back()' class='action-btn-retouched border-glow-hover py-3 px-4 rounded-xl bg-dark-bg border border-dark-border hover:border-dark-muted text-white font-semibold text-xs transition-all flex items-center justify-center gap-2 cursor-pointer shadow-md'>
                <i class='fa-solid fa-arrow-left text-dark-muted'></i>
                <span>{$txtPreviousPage}</span>
            </button>
        </div>
    </div>

    <!-- Floating Theme Customizer Widget (Bottom-Right) -->
    <button type='button' id='theme-customizer-toggle' title='{$txtCustomizerTitle}' class='fixed bottom-6 right-6 z-50 w-12 h-12 rounded-2xl theme-brand-bg text-white flex items-center justify-center text-xl transition-all hover:scale-110 active:scale-95 shadow-2xl border border-white/20 cursor-pointer'>
        <i class='fa-solid fa-palette'></i>
    </button>

    <!-- Theme Customizer Panel -->
    <div id='theme-customizer-panel' class='hidden fixed bottom-20 right-6 z-50 w-80 bg-dark-surface border border-dark-border rounded-2xl p-5 space-y-5 shadow-2xl backdrop-blur-xl text-left'>
        <div class='flex items-center justify-between border-b border-dark-border pb-3'>
            <h3 class='text-sm font-bold text-white uppercase tracking-wider flex items-center gap-2 m-0'>
                <i class='fa-solid fa-sliders theme-brand-text'></i>
                <span>{$txtCustomizerTitle}</span>
            </h3>
            <button type='button' id='theme-customizer-close' class='text-dark-muted hover:text-white text-sm p-1 transition-colors cursor-pointer'>
                <i class='fa-solid fa-xmark'></i>
            </button>
        </div>

        <!-- Appearance Mode -->
        <div class='space-y-2'>
            <label class='block text-xs font-bold uppercase tracking-wider text-dark-muted'>{$txtAppearanceMode}</label>
            <div class='grid grid-cols-2 gap-2'>
                <button type='button' data-theme-mode='dark' class='px-3 py-2 rounded-xl border border-dark-border bg-dark-bg text-white text-xs font-semibold flex items-center justify-center gap-2 transition-all cursor-pointer hover:border-brand-primary'>
                    <i class='fa-solid fa-moon theme-brand-text'></i>
                    <span>{$txtDarkMode}</span>
                </button>
                <button type='button' data-theme-mode='light' class='px-3 py-2 rounded-xl border border-dark-border bg-dark-bg text-white text-xs font-semibold flex items-center justify-center gap-2 transition-all cursor-pointer hover:border-brand-primary'>
                    <i class='fa-solid fa-sun text-amber-500'></i>
                    <span>{$txtLightMode}</span>
                </button>
            </div>
        </div>

        <!-- Color Accent Palettes -->
        <div class='space-y-2'>
            <label class='block text-xs font-bold uppercase tracking-wider text-dark-muted'>{$txtColorPalette}</label>
            <div class='grid grid-cols-4 gap-2.5'>
                <button type='button' data-theme-accent='crimson' title='Crimson' class='h-10 rounded-xl bg-rose-600 border-2 border-transparent hover:scale-105 transition-all flex items-center justify-center text-white text-xs font-bold cursor-pointer'>
                    <i class='fa-solid fa-check opacity-0 check-icon'></i>
                </button>
                <button type='button' data-theme-accent='emerald' title='Emerald' class='h-10 rounded-xl bg-emerald-600 border-2 border-transparent hover:scale-105 transition-all flex items-center justify-center text-white text-xs font-bold cursor-pointer'>
                    <i class='fa-solid fa-check opacity-0 check-icon'></i>
                </button>
                <button type='button' data-theme-accent='indigo' title='Indigo' class='h-10 rounded-xl bg-indigo-600 border-2 border-transparent hover:scale-105 transition-all flex items-center justify-center text-white text-xs font-bold cursor-pointer'>
                    <i class='fa-solid fa-check opacity-0 check-icon'></i>
                </button>
                <button type='button' data-theme-accent='amber' title='Amber' class='h-10 rounded-xl bg-amber-500 border-2 border-transparent hover:scale-105 transition-all flex items-center justify-center text-white text-xs font-bold cursor-pointer'>
                    <i class='fa-solid fa-check opacity-0 check-icon'></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Extracted External JS Script -->
    <script src='/assets/js/error-page.js'></script>
</body>
</html>";

        $headers = array_merge(['Content-Type' => 'text/html; charset=UTF-8'], $extraHeaders);

        return new Psr7Response($statusCode, $headers, $html);
    }

    private function getLocalizedTitle(int $statusCode): string
    {
        return match ($statusCode) {
            404 => $this->translator->trans('messages.not_found'),
            401 => $this->translator->trans('errors.unauthorized') !== 'errors.unauthorized' ? $this->translator->trans('errors.unauthorized') : 'Unauthorized',
            403 => $this->translator->trans('errors.forbidden') !== 'errors.forbidden' ? $this->translator->trans('errors.forbidden') : 'Forbidden',
            429 => $this->translator->trans('messages.too_many_requests'),
            422 => $this->translator->trans('errors.validation_failed') !== 'errors.validation_failed' ? $this->translator->trans('errors.validation_failed') : 'Unprocessable Entity',
            default => $this->translator->trans('messages.server_error'),
        };
    }
}

