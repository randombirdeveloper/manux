<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\View\TemplateEngine;

class AdminLogController extends ApiController
{
    private TemplateEngine $view;
    private Translator $translator;
    private string $logPath;

    public function __construct(?TemplateEngine $view = null, ?Translator $translator = null, ?string $logPath = null)
    {
        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->logPath = $logPath ?? (dirname(__DIR__, 3) . '/storage/logs/app.log');
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $accept = $request->getHeaderLine('Accept');
        if (str_contains($accept, 'application/json')) {
            return $this->logs($request);
        }

        $lines = [];
        if (file_exists($this->logPath)) {
            $lines = array_slice((array)file($this->logPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES), -100);
        }

        $html = $this->view->render('admin/logs/index', [
            'pageTitle' => $this->translator->trans('admin.modules.logs.title'),
            'activeRoute' => 'logs',
            'logLines' => array_reverse($lines),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function logs(Psr7Request $request): Psr7Response
    {
        $lines = [];
        if (file_exists($this->logPath)) {
            $lines = array_slice((array)file($this->logPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES), -100);
        }

        return $this->jsonResponse([
            'logs' => $lines,
        ]);
    }

    public function download(Psr7Request $request): Psr7Response
    {
        $content = file_exists($this->logPath) ? (string)file_get_contents($this->logPath) : '';

        return new Psr7Response(200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="app.log"',
        ], $content);
    }
}
