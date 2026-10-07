<?php

declare(strict_types=1);

namespace App\Modules\Migration\Infrastructure\Http\Middlewares;

use App\Http\Psr7Response;
use App\Modules\Migration\Application\Service\LegacyRedirectResolver;
use App\Modules\Migration\Domain\Contract\MigrationRunRepositoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class LegacyUrlRedirectionMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly LegacyRedirectResolver $resolver,
        private readonly MigrationRunRepositoryInterface $runRepo
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $uri = (string)$request->getUri();
        $path = $request->getUri()->getPath();

        $legacyPatterns = [
            'showthread.php',
            'showpost.php',
            'forumdisplay.php',
            'member.php',
            'attachment.php',
            'threads/',
            'forums/',
            'members/',
            'attachments/',
            'node/',
            'topic/',
        ];

        $matched = false;
        foreach ($legacyPatterns as $pattern) {
            if (str_contains($path, $pattern) || str_contains($uri, $pattern)) {
                $matched = true;
                break;
            }
        }

        if (!$matched) {
            return $handler->handle($request);
        }

        $tenantId = (int)($request->getAttribute('tenant_id') ?? 1);
        $activeRuns = $this->runRepo->listAll($tenantId, 10, 0);
        foreach ($activeRuns as $run) {
            if ($run instanceof \App\Modules\Migration\Domain\Model\MigrationRun && ($run->status === 'completed' || $run->status === 'ready_for_cutover')) {
                $targetUrl = $this->resolver->resolveRedirect($uri, $run->run_uuid, $run->source_platform);
                if ($targetUrl !== null) {
                    return new Psr7Response(301, ['Location' => $targetUrl]);
                }
            }
        }

        return $handler->handle($request);
    }
}
