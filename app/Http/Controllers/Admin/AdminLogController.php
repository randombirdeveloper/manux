<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Logs\LogReaderService;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;

class AdminLogController extends AbstractAdminController
{
    public function __construct(
        private readonly LogReaderService $logService,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $accept = $request->getHeaderLine('Accept');
        if (str_contains($accept, 'application/json')) {
            return $this->logs($request);
        }

        $lines = $this->logService->getRecentLines(100);

        return $this->render('admin/logs/index', [
            'pageTitle' => $this->trans('admin.modules.logs.title'),
            'activeRoute' => 'logs',
            'logLines' => array_reverse($lines),
        ]);
    }

    public function logs(Psr7Request $request): Psr7Response
    {
        $lines = $this->logService->getRecentLines(100);

        return $this->json([
            'success' => true,
            'data' => [
                'logs' => $lines,
            ],
            'logs' => $lines,
        ]);
    }

    public function download(Psr7Request $request): Psr7Response
    {
        $content = $this->logService->getFullContent();

        return new Psr7Response(200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="app.log"',
        ], $content);
    }
}
