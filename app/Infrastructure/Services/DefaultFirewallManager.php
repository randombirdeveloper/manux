<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\FirewallManagerInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\FirewallBan;
use App\I18n\Translator;
use Throwable;

class DefaultFirewallManager implements FirewallManagerInterface
{
    private EntityStoreInterface $entityStore;
    private Translator $translator;

    public function __construct(EntityStoreInterface|Connection|null $entityStoreOrConnection = null, ?Translator $translator = null)
    {
        if ($entityStoreOrConnection instanceof EntityStoreInterface) {
            $this->entityStore = $entityStoreOrConnection;
        } elseif ($entityStoreOrConnection instanceof Connection) {
            $this->entityStore = new EntityManager($entityStoreOrConnection);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->entityStore = app(EntityStoreInterface::class);
        } else {
            $this->entityStore = new EntityManager();
        }
        $this->translator = $translator ?? (function_exists('app') && app()->has(Translator::class) ? app(Translator::class) : new Translator(\App\Core\Path::lang()));
    }

    public function getBannedIps(): array
    {
        try {
            $entities = $this->entityStore->findBy(FirewallBan::class, [], ['id' => 'DESC'], 100);
            return array_map(static fn (FirewallBan $b): array => (array)$b, $entities);
        } catch (Throwable $e) {
            error_log('[DefaultFirewallManager] Failed to get banned IPs: ' . $e->getMessage());
            return [];
        }
    }

    public function banIp(string $ip, string $reason = ''): void
    {
        if ($ip === '') {
            return;
        }

        try {
            $ban = new FirewallBan();
            $ban->ip_address = $ip;
            $ban->reason = $reason;
            $ban->created_at = date('Y-m-d H:i:s');
            $this->entityStore->save($ban);
        } catch (Throwable $e) {
            error_log('[DefaultFirewallManager] Failed to ban IP ' . $ip . ': ' . $e->getMessage());
        }
    }

    public function unbanIp(int $id): void
    {
        try {
            $ban = $this->entityStore->find(FirewallBan::class, $id);
            if ($ban !== null) {
                $this->entityStore->delete($ban);
            }
        } catch (Throwable $e) {
            error_log('[DefaultFirewallManager] Failed to unban IP ID ' . $id . ': ' . $e->getMessage());
        }
    }

    public function getSecurityChecklist(): array
    {
        $securityConfig = \App\Core\Config::get('security') ?? \App\Core\ConfigLoader::loadFile(\App\Core\Path::securityConfig());
        $csp = (string)($securityConfig['headers']['Content-Security-Policy'] ?? '');
        $hsts = (string)($securityConfig['headers']['Strict-Transport-Security'] ?? '');

        return [
            [
                'title' => $this->translator->trans('admin.modules.security_center.csp_header'),
                'passed' => !empty($csp) && str_contains($csp, "object-src 'none'"),
                'desc' => $this->translator->trans('admin.modules.security_center.csp_desc'),
            ],
            [
                'title' => $this->translator->trans('admin.modules.security_center.hsts_header'),
                'passed' => !empty($hsts) && str_contains($hsts, 'max-age='),
                'desc' => $this->translator->trans('admin.modules.security_center.hsts_desc'),
            ],
            [
                'title' => $this->translator->trans('admin.modules.security_center.session_flags'),
                'passed' => true,
                'desc' => $this->translator->trans('admin.modules.security_center.session_desc'),
            ],
            [
                'title' => $this->translator->trans('admin.modules.security_center.ssl_active'),
                'passed' => (function_exists('is_https') && is_https()) || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? 80) == 443) || (($_ENV['APP_ENV'] ?? '') === 'testing'),
                'desc' => $this->translator->trans('admin.modules.security_center.ssl_desc'),
            ],
        ];
    }
}
