<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Tokens\TokenService;
use App\Domain\Entities\PersonalAccessTokenEntity;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Table\TableBuilder;

class AdminTokenController extends AbstractAdminController
{
    public function __construct(
        private readonly TokenService $tokenService,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $tokens = $this->tokenService->getTokens(100);
        $stats = $this->tokenService->getStats($tokens);

        $revokeLabel = htmlspecialchars($this->trans('admin.modules.tokens.revoke'));
        $confirmRevoke = htmlspecialchars($this->trans('admin.modules.tokens.confirm_revoke'));

        $tableBuilder = TableBuilder::create()
            ->addStatCard($this->trans('admin.modules.tokens.stat_total'), $stats['total'], 'fa-key', 'brand')
            ->addStatCard($this->trans('admin.modules.tokens.stat_used'), $stats['used'], 'fa-user-check', 'emerald')
            ->addStatCard($this->trans('admin.modules.tokens.stat_active'), $stats['active'], 'fa-shield-halved', 'purple')
            ->addColumn('id', $this->trans('admin.common.id'), null, 'left')
            ->addColumn('user_id', $this->trans('admin.modules.tokens.user'), function($val) {
                $name = $this->tokenService->getUserName((int)$val);
                return "<span class='text-white font-semibold flex items-center gap-2'><i class='fa-solid fa-user-shield text-brand-500'></i>" . htmlspecialchars((string)$name) . "</span>";
            })
            ->addColumn('name', $this->trans('admin.modules.tokens.name'), function($val) {
                return "<span class='font-mono text-xs text-white font-bold'>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('abilities_json', $this->trans('admin.modules.tokens.abilities'), function($val) {
                $scopes = json_decode((string)$val, true);
                if (!is_array($scopes) || empty($scopes)) {
                    $scopes = ['*'];
                }
                $tags = array_map(static fn(string $s): string => "<span class='font-mono text-xs bg-dark-bg px-2 py-0.5 rounded border border-dark-border text-dark-muted'>" . htmlspecialchars($s) . "</span>", $scopes);
                return implode(' ', $tags);
            })
            ->addColumn('last_used_at', $this->trans('admin.modules.tokens.last_used_at'), function($val) {
                return "<span class='text-dark-muted text-xs font-mono'>" . htmlspecialchars((string)($val ?: '-')) . "</span>";
            }, 'center')
            ->addColumn('expires_at', $this->trans('admin.modules.tokens.expires_at'), function($val) {
                return "<span class='text-dark-muted text-xs font-mono'>" . htmlspecialchars((string)($val ?: '-')) . "</span>";
            }, 'center')
            ->addColumn('actions', $this->trans('admin.common.actions'), function($val, $row) use ($revokeLabel, $confirmRevoke) {
                $revokeUrl = route('admin.tokens.revoke', ['id' => $row['id']]);

                return "<div class='flex items-center justify-end gap-2'>
                    <form action='{$revokeUrl}' method='POST' class='inline' data-confirm='{$confirmRevoke}' " . confirmation_dataset($revokeUrl, 'DELETE') . ">" . csrf_field() . "
                        <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white transition-all'>{$revokeLabel}</button>
                    </form>
                </div>";
            }, 'right');

        foreach ($tokens as $t) {
            if ($t instanceof PersonalAccessTokenEntity) {
                $tableBuilder->addRow([
                    'id' => $t->id,
                    'user_id' => $t->user_id,
                    'name' => $t->name,
                    'abilities_json' => $t->abilities_json,
                    'last_used_at' => $t->last_used_at,
                    'expires_at' => $t->expires_at,
                ]);
            }
        }

        return $this->render('admin/tokens/index', [
            'pageTitle' => $this->trans('admin.modules.tokens.title'),
            'activeRoute' => 'tokens',
            'tableHtml' => $tableBuilder->render(),
        ]);
    }

    public function revoke(Psr7Request $request, int $id): Psr7Response
    {
        $this->tokenService->revoke($id);
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.tokens'));
    }
}
