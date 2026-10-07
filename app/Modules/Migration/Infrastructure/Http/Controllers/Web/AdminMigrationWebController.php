<?php

declare(strict_types=1);

namespace App\Modules\Migration\Infrastructure\Http\Controllers\Web;

use App\Http\Controllers\Admin\AbstractAdminController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Modules\Migration\Application\Service\MigrationOrchestrator;
use App\Modules\Migration\Domain\Contract\MigrationArtifactRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationIssueRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationRunRepositoryInterface;

final class AdminMigrationWebController extends AbstractAdminController
{
    public function __construct(
        private readonly MigrationOrchestrator $orchestrator,
        private readonly MigrationRunRepositoryInterface $runRepo,
        private readonly MigrationIssueRepositoryInterface $issueRepo,
        private readonly MigrationArtifactRepositoryInterface $artifactRepo,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $runs = $this->runRepo->listAll(1, 50, 0);

        return $this->render('admin/migration/index', [
            'pageTitle' => $this->trans('migration.title'),
            'activeRoute' => 'admin.migration',
            'runs' => $runs,
        ]);
    }

    public function wizard(Psr7Request $request): Psr7Response
    {
        $queryParams = $request->getQueryParams();
        $uuid = isset($queryParams['uuid']) ? (string)$queryParams['uuid'] : null;
        $run = $uuid !== null ? $this->runRepo->findByUuid($uuid) : null;

        return $this->render('admin/migration/wizard', [
            'pageTitle' => $this->trans('migration.wizard_title'),
            'activeRoute' => 'admin.migration',
            'run' => $run,
            'uuid' => $uuid,
        ]);
    }

    public function report(Psr7Request $request, ?string $uuid = null): Psr7Response
    {
        $runUuid = $uuid ?? (string)($request->getQueryParams()['uuid'] ?? '');
        $run = $this->runRepo->findByUuid($runUuid);

        if ($run === null) {
            return $this->redirect(route('admin.migration'));
        }

        $issues = $this->issueRepo->listByRun($runUuid);
        $artifacts = $this->artifactRepo->listByRun($runUuid);
        $status = $this->orchestrator->getStatus($runUuid);

        return $this->render('admin/migration/report', [
            'pageTitle' => $this->trans('migration.report_title'),
            'activeRoute' => 'admin.migration',
            'run' => $run,
            'issues' => $issues,
            'artifacts' => $artifacts,
            'status' => $status,
        ]);
    }
}
