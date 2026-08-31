<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\PersonalAccessTokenEntity;
use App\Domain\Entities\User;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Table\TableBuilder;
use App\View\TemplateEngine;

class AdminTokenController
{
    private EntityStoreInterface $em;
    private TemplateEngine $view;
    private Translator $translator;

    public function __construct(?EntityStoreInterface $em = null, ?TemplateEngine $view = null, ?Translator $translator = null)
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $tokens = $this->em->findBy(PersonalAccessTokenEntity::class, [], ['id' => 'DESC'], 100);

        $revokeLabel = htmlspecialchars($this->translator->trans('admin.modules.tokens.revoke'));
        $confirmRevoke = htmlspecialchars($this->translator->trans('admin.modules.tokens.confirm_revoke'));

        $totalTokens = count($tokens);
        $usedTokens = count(array_filter($tokens, fn($t) => !empty($t->last_used_at)));
        $activeTokens = count(array_filter($tokens, fn($t) => empty($t->expires_at) || strtotime((string)$t->expires_at) > time()));

        $tableBuilder = TableBuilder::create()
            ->addStatCard('Aktif API Jetonları', $totalTokens, 'fa-key', 'brand')
            ->addStatCard('Kullanılmış Jetonlar', $usedTokens, 'fa-user-check', 'emerald')
            ->addStatCard('Süresiz Jetonlar', $activeTokens, 'fa-shield-halved', 'purple')
            ->addColumn('id', $this->translator->trans('admin.common.id'), null, 'left')
            ->addColumn('user_id', $this->translator->trans('admin.modules.tokens.user'), function($val) {
                $user = $this->em->find(User::class, (int)$val);
                $name = $user instanceof User ? $user->username : "User #{$val}";
                return "<span class='text-white font-semibold flex items-center gap-2'><i class='fa-solid fa-user-shield text-brand-500'></i>" . htmlspecialchars((string)$name) . "</span>";
            })
            ->addColumn('name', $this->translator->trans('admin.modules.tokens.name'), function($val) {
                return "<span class='font-mono text-xs text-white font-bold'>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('abilities_json', $this->translator->trans('admin.modules.tokens.abilities'), function($val) {
                $scopes = json_decode((string)$val, true);
                if (!is_array($scopes) || empty($scopes)) {
                    $scopes = ['*'];
                }
                $tags = array_map(static fn(string $s): string => "<span class='font-mono text-xs bg-dark-bg px-2 py-0.5 rounded border border-dark-border text-dark-muted'>" . htmlspecialchars($s) . "</span>", $scopes);
                return implode(' ', $tags);
            })
            ->addColumn('last_used_at', $this->translator->trans('admin.modules.tokens.last_used_at'), function($val) {
                return "<span class='text-dark-muted text-xs font-mono'>" . htmlspecialchars((string)($val ?: '-')) . "</span>";
            }, 'center')
            ->addColumn('expires_at', $this->translator->trans('admin.modules.tokens.expires_at'), function($val) {
                return "<span class='text-dark-muted text-xs font-mono'>" . htmlspecialchars((string)($val ?: '-')) . "</span>";
            }, 'center')
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function($val, $row) use ($revokeLabel, $confirmRevoke) {
                $revokeUrl = route('admin.tokens.revoke', ['id' => $row['id']]);

                return "<div class='flex items-center justify-end gap-2'>
                    <form action='{$revokeUrl}' method='POST' class='inline' data-confirm='{$confirmRevoke}' " . confirmation_dataset($revokeUrl, 'DELETE') . ">
                        <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white transition-all'>{$revokeLabel}</button>
                    </form>
                </div>";
            }, 'right');

        foreach ($tokens as $t) {
            $tableBuilder->addRow([
                'id' => $t->id,
                'user_id' => $t->user_id,
                'name' => $t->name,
                'abilities_json' => $t->abilities_json,
                'last_used_at' => $t->last_used_at,
                'expires_at' => $t->expires_at,
            ]);
        }

        $html = $this->view->render('admin/tokens/index', [
            'pageTitle' => $this->translator->trans('admin.modules.tokens.title'),
            'activeRoute' => 'tokens',
            'tableHtml' => $tableBuilder->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function revoke(Psr7Request $request, int $id): Psr7Response
    {
        $token = $this->em->find(PersonalAccessTokenEntity::class, $id);
        if ($token instanceof PersonalAccessTokenEntity) {
            $this->em->delete($token);
            $this->em->flush();
        }

        return new Psr7Response(302, ['Location' => route('admin.tokens')], '');
    }
}
