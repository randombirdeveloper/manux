<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use PDO;

final class SeoTestSeeder
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function seedTenants(): void
    {
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS tenants (id INTEGER PRIMARY KEY, name TEXT, domain TEXT)');
        $this->pdo->exec("INSERT OR IGNORE INTO tenants (id, name, domain) VALUES (1, 'Main Tenant', 'forum.test'), (2, 'Second Tenant', 'sub.forum.test')");
    }

    public function seedCategories(): void
    {
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS categories (id INTEGER PRIMARY KEY, tenant_id INTEGER, name TEXT, slug TEXT, description TEXT, is_private INTEGER DEFAULT 0)');
        $stmt = $this->pdo->prepare('INSERT INTO categories (tenant_id, name, slug, description, is_private) VALUES (?, ?, ?, ?, ?)');

        $categories = [
            [1, 'Genel Tartışma', 'genel-tartisma', 'Genel konuların konuşulduğu alan', 0],
            [1, 'Teknoloji', 'teknoloji', 'Teknoloji haberleri ve tartışmaları', 0],
            [1, 'Gizli Kategori', 'gizli-kategori', 'Sadece üyelere özel kategori', 1],
            [2, 'General Discussion', 'general-discussion', 'Public discussion area for tenant 2', 0],
            [2, 'Technology', 'technology', 'Tech news for tenant 2', 0],
        ];

        foreach ($categories as $cat) {
            $stmt->execute($cat);
        }
    }

    public function seedThreads(): void
    {
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS threads (id INTEGER PRIMARY KEY, tenant_id INTEGER, category_id INTEGER, title TEXT, slug TEXT, content TEXT, is_locked INTEGER DEFAULT 0, is_pinned INTEGER DEFAULT 0, created_at TEXT, updated_at TEXT)');
        $stmt = $this->pdo->prepare('INSERT INTO threads (tenant_id, category_id, title, slug, content, is_locked, is_pinned, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');

        $threads = [
            [1, 1, 'Hoş Geldiniz Konusu', 'hos-geldiniz-konusu', 'Foruma hoş geldiniz arkadaşlar.', 0, 1, '2026-09-01 12:00:00', '2026-09-01 12:00:00'],
            [1, 2, 'PHP 8.3 Yenilikleri Nelerdir?', 'php-8-3-yenilikleri', 'PHP 8.3 ile gelen başlıca özellikler.', 0, 0, '2026-09-05 15:30:00', '2026-09-10 18:00:00'],
            [2, 4, 'Welcome to Second Tenant', 'welcome-second-tenant', 'Welcome to our international community.', 0, 1, '2026-09-02 10:00:00', '2026-09-02 10:00:00'],
        ];

        foreach ($threads as $t) {
            $stmt->execute($t);
        }
    }

    public function seedAll(): void
    {
        $this->seedTenants();
        $this->seedCategories();
        $this->seedThreads();
    }
}
