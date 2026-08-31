<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\SystemSetting;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Table\TableBuilder;
use App\View\TemplateEngine;

class AdminHoneypotController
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
        $settings = $this->em->findBy(SystemSetting::class);
        $attempts = [];
        foreach ($settings as $s) {
            if (str_starts_with((string)$s->key_name, 'honeypot_trap_')) {
                $decoded = json_decode((string)$s->value_text, true);
                if (is_array($decoded)) {
                    $attempts[] = array_merge(['id' => $s->key_name], $decoded);
                }
            }
        }

        $totalAttempts = count($attempts);
        $uniqueIps = count(array_unique(array_map(fn($a) => $a['ip'] ?? $a['ip_address'] ?? '127.0.0.1', $attempts)));
        $todayAttempts = count(array_filter($attempts, fn($a) => str_starts_with((string)($a['detected_at'] ?? ''), date('Y-m-d'))));

        $tableBuilder = TableBuilder::create()
            ->addStatCard('Engellenen Bot İsteği', $totalAttempts, 'fa-user-ninja', 'rose')
            ->addStatCard('Yakalanan İzo-IP', $uniqueIps, 'fa-network-wired', 'amber')
            ->addStatCard('Bugünkü İhlaller', $todayAttempts, 'fa-calendar-check', 'emerald')
            ->addColumn('id', $this->translator->trans('admin.common.id'), null, 'left')
            ->addColumn('ip_address', $this->translator->trans('admin.modules.honeypot.ip_address'), function($val) {
                return "<span class='font-mono text-xs font-bold text-rose-400'><i class='fa-solid fa-bug mr-1.5'></i>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('trapped_field', $this->translator->trans('admin.modules.honeypot.trapped_field'), function($val) {
                return "<span class='font-mono text-xs text-amber-300 bg-amber-500/10 px-2 py-0.5 rounded border border-amber-500/20'>" . htmlspecialchars((string)$val) . "</span>";
            }, 'center')
            ->addColumn('user_agent', $this->translator->trans('admin.modules.honeypot.user_agent'), function($val) {
                return "<span class='text-dark-muted text-xs truncate max-w-xs inline-block'>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('detected_at', $this->translator->trans('admin.modules.honeypot.detected_at'), function($val) {
                return "<span class='text-dark-muted text-xs font-mono'>" . htmlspecialchars((string)$val) . "</span>";
            }, 'center');

        foreach ($attempts as $a) {
            $tableBuilder->addRow([
                'id' => $a['id'],
                'ip_address' => $a['ip'] ?? $a['ip_address'] ?? '127.0.0.1',
                'trapped_field' => $a['field'] ?? 'hp_website',
                'user_agent' => $a['user_agent'] ?? 'curl/7.68.0',
                'detected_at' => $a['detected_at'] ?? date('Y-m-d H:i:s'),
            ]);
        }

        $html = $this->view->render('admin/honeypot/index', [
            'pageTitle' => $this->translator->trans('admin.modules.honeypot.title'),
            'activeRoute' => 'honeypot',
            'tableHtml' => $tableBuilder->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function clear(Psr7Request $request): Psr7Response
    {
        $settings = $this->em->findBy(SystemSetting::class);
        foreach ($settings as $s) {
            if (str_starts_with((string)$s->key_name, 'honeypot_trap_')) {
                $this->em->delete($s);
            }
        }
        $this->em->flush();

        return new Psr7Response(302, ['Location' => route('admin.honeypot')], '');
    }
}
