<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Database\Connection;
use App\Database\Query\QueryBuilder;
use App\I18n\Translator;
use Throwable;

final class BenchmarkSeedCommand implements CommandInterface
{
    public function __construct(
        private readonly Connection $connection,
        private readonly Translator $translator = new Translator()
    ) {
    }

    public function getName(): string
    {
        return 'db:seed:benchmark';
    }

    public function getDescription(): string
    {
        return $this->translator->trans('cli.db_seed_benchmark_desc');
    }

    private function table(string $table, ?string $alias = null): QueryBuilder
    {
        return (new QueryBuilder($this->connection))->table($table, $alias);
    }

    public function execute(array $args = []): int
    {
        $scale = 'light';
        $clean = false;
        $silent = false;
        $tenantsCount = 2;

        foreach ($args as $arg) {
            if (str_starts_with($arg, '--scale=')) {
                $val = substr($arg, 8);
                if (in_array($val, ['light', 'full'], true)) {
                    $scale = $val;
                }
            } elseif ($arg === '--clean') {
                $clean = true;
            } elseif ($arg === '--silent') {
                $silent = true;
            } elseif (str_starts_with($arg, '--tenants=')) {
                $tenantsCount = max(1, min(5, (int)substr($arg, 10)));
            }
        }

        try {
            $now = date('Y-m-d H:i:s');
            $tenants = [];

            for ($t = 1; $t <= $tenantsCount; $t++) {
                $tSlug = $t === 1 ? 'default' : "community{$t}";
                $tName = $t === 1 ? 'Default Community' : "Community {$t}";
                $existing = $this->table('tenants')->select('id')->where('slug', '=', $tSlug)->first();
                if ($existing !== null && isset($existing['id'])) {
                    $tenants[] = (int)$existing['id'];
                } else {
                    $tenants[] = $this->table('tenants')->insertGetId([
                        'slug' => $tSlug,
                        'name' => $tName,
                        'status' => \App\Domain\Enums\TenantStatus::ACTIVE->value,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            if ($clean) {
                $this->table('posts')->delete();
                $this->table('threads')->delete();
                $this->table('notifications')->delete();
                $this->table('conversation_messages')->delete();
                $this->table('conversations')->delete();
            }

            $userCount = $scale === 'full' ? 10000 : 50;
            $threadCount = $scale === 'full' ? 10000 : 100;
            $postsPerThread = $scale === 'full' ? 10 : 5;

            $now = date('Y-m-d H:i:s');
            $passHash = password_hash('bench12345', PASSWORD_BCRYPT);

            $this->connection->beginTransaction();

            $existingUsers = $this->table('users')->count();
            $neededUsers = max(0, $userCount - $existingUsers);

            if ($neededUsers > 0) {
                $userBatch = [];
                for ($i = 1; $i <= $neededUsers; $i++) {
                    $uId = $existingUsers + $i;
                    $userBatch[] = [
                        'username' => "bench_user_{$uId}",
                        'email' => "bench_user_{$uId}@benchmark.test",
                        'password_hash' => $passHash,
                        'role_id' => 4,
                        'status' => 1,
                        'is_active' => 1,
                        'reputation' => 10,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    if (count($userBatch) >= 500) {
                        $this->table('users')->batchInsert($userBatch);
                        $userBatch = [];
                    }
                }
                if (!empty($userBatch)) {
                    $this->table('users')->batchInsert($userBatch);
                }
            }

            $userRows = array_column(
                $this->table('users')->select('id')->orderBy('id', 'ASC')->limit($userCount)->get(),
                'id'
            );
            if (empty($userRows)) {
                $userRows = [1];
            }

            $categoryMap = [];
            foreach ($tenants as $tId) {
                $cats = [
                    ['Genel Tartışma', "general-{$tId}", 'Genel forum konuları ve duyurular'],
                    ['General Discussion', "general-en-{$tId}", 'General discussion topic'],
                    ['Allgemeine Diskussion', "general-de-{$tId}", 'Allgemeine Forenthemen'],
                    ['Yazılım & Teknoloji', "tech-{$tId}", 'Yazılım ve altyapı tartışmaları'],
                ];

                foreach ($cats as [$cName, $cSlug, $cDesc]) {
                    $chk = $this->table('categories')
                        ->select('id')
                        ->where('slug', '=', $cSlug)
                        ->where('tenant_id', '=', $tId)
                        ->first();

                    if ($chk === null || !isset($chk['id'])) {
                        $catId = $this->table('categories')->insertGetId([
                            'name' => $cName,
                            'slug' => $cSlug,
                            'description' => $cDesc,
                            'is_active' => 1,
                            'created_at' => $now,
                            'updated_at' => $now,
                            'tenant_id' => $tId,
                        ]);
                    } else {
                        $catId = (int)$chk['id'];
                    }

                    $categoryMap[$tId][] = $catId;
                }
            }

            $languages = supported_locales();
            $sampleTitles = [
                'tr' => ['Yüksek Performanslı Forum Mimarisi', 'PHP 8.3 ve Hibrit Önbellek', 'Veritabanı İndeksleme Stratejileri', 'Ölçeklenebilir Bildirim Sistemi'],
                'en' => ['High Performance Forum Architecture', 'PHP 8.3 and Hybrid Caching', 'Database Indexing Strategies', 'Scalable Notification Pipeline'],
                'de' => ['Hochleistungsfähige Forenarchitektur', 'PHP 8.3 und Hybrid-Caching', 'Datenbank-Indizierungsstrategien', 'Skalierbare Benachrichtigungspipeline'],
            ];

            $totalPosts = 0;

            for ($th = 1; $th <= $threadCount; $th++) {
                $tenantId = $tenants[($th - 1) % count($tenants)];
                $tenantCats = $categoryMap[$tenantId] ?? [1];
                $categoryId = $tenantCats[$th % count($tenantCats)];
                $authorId = (int)$userRows[$th % count($userRows)];

                $lang = $languages[$th % count($languages)];
                $titleList = $sampleTitles[$lang];
                $title = $titleList[$th % count($titleList)] . " #{$th}";
                $slug = "topic-{$th}-{$tenantId}";

                $chkTh = $this->table('threads')->select('id')->where('slug', '=', $slug)->first();
                if ($chkTh !== null) {
                    continue;
                }

                $content = "Benchmark topic body {$th} for tenant {$tenantId}. Content in {$lang}.";
                $isPinned = ($th % 50 === 0) ? 1 : 0;
                $isLocked = ($th % 100 === 0) ? 1 : 0;
                $views = $th * 3;

                $threadId = $this->table('threads')->insertGetId([
                    'category_id' => $categoryId,
                    'user_id' => $authorId,
                    'title' => $title,
                    'slug' => $slug,
                    'is_locked' => $isLocked,
                    'is_pinned' => $isPinned,
                    'views' => $views,
                    'created_at' => $now,
                    'updated_at' => $now,
                    'content' => $content,
                    'tenant_id' => $tenantId,
                    'is_private' => 0,
                ]);

                $this->table('posts')->insert([
                    'thread_id' => $threadId,
                    'user_id' => $authorId,
                    'content' => $content,
                    'is_solution' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                    'tenant_id' => $tenantId,
                ]);
                $totalPosts++;

                $postBatch = [];
                for ($p = 1; $p < $postsPerThread; $p++) {
                    $replyUserId = (int)$userRows[($th + $p) % count($userRows)];
                    $replyContent = "Reply {$p} to topic {$threadId}. Automated benchmark text.";
                    $isSol = ($p === 1 && $th % 10 === 0) ? 1 : 0;

                    $postBatch[] = [
                        'thread_id' => $threadId,
                        'user_id' => $replyUserId,
                        'content' => $replyContent,
                        'is_solution' => $isSol,
                        'created_at' => $now,
                        'updated_at' => $now,
                        'tenant_id' => $tenantId,
                    ];
                    $totalPosts++;
                }

                $this->table('posts')->batchInsert($postBatch);
            }

            $notifCount = $scale === 'full' ? 10000 : 100;
            $notifBatch = [];
            for ($n = 1; $n <= $notifCount; $n++) {
                $userId = (int)$userRows[$n % count($userRows)];
                $tenantId = $tenants[$n % count($tenants)];
                $isRead = ($n % 2 === 0) ? 1 : 0;
                $readAt = $isRead ? $now : null;
                $data = json_encode(['title' => 'Benchmark Alert', 'message' => "Notification message {$n}"], JSON_THROW_ON_ERROR);

                $notifBatch[] = [
                    'user_id' => $userId,
                    'type' => 'thread_reply',
                    'data' => $data,
                    'read_at' => $readAt,
                    'created_at' => $now,
                    'tenant_id' => $tenantId,
                    'is_read' => $isRead,
                ];

                if (count($notifBatch) >= 500) {
                    $this->table('notifications')->batchInsert($notifBatch);
                    $notifBatch = [];
                }
            }

            if (!empty($notifBatch)) {
                $this->table('notifications')->batchInsert($notifBatch);
            }

            $this->connection->commit();

            if (!$silent) {
                echo $this->translator->trans('cli.seed_benchmark_success', [
                    'threads' => (string)$threadCount,
                    'posts' => (string)$totalPosts,
                    'users' => (string)count($userRows),
                ]) . PHP_EOL;
            }

            return 0;
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }
            $message = $this->translator->trans($exception->getMessage());
            if (!$silent) {
                echo $this->translator->trans('cli.command_failed', ['error' => $message]) . PHP_EOL;
            }
            return 1;
        }
    }
}
