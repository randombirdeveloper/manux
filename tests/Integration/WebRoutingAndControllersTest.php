<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Http\Controllers\Web\AuthWebController;
use App\Http\Controllers\Web\CategoryWebController;
use App\Http\Controllers\Web\ThreadWebController;
use App\Http\Controllers\Web\UserWebController;
use App\Http\Psr7Request;
use PHPUnit\Framework\TestCase;

class WebRoutingAndControllersTest extends TestCase
{
    private EntityManager $em;

    protected function setUp(): void
    {
        $connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $pdo = $connection->getPdo();
        $pdo->exec("CREATE TABLE IF NOT EXISTS threads (id INTEGER PRIMARY KEY, title TEXT, content TEXT, slug TEXT, category_id INTEGER, user_id INTEGER, views INTEGER DEFAULT 0, is_pinned INTEGER DEFAULT 0, is_locked INTEGER DEFAULT 0, version INTEGER DEFAULT 1, deleted_at TEXT, created_at TEXT, updated_at TEXT)");
        $pdo->exec("CREATE TABLE IF NOT EXISTS posts (id INTEGER PRIMARY KEY, thread_id INTEGER, user_id INTEGER, content TEXT, is_solution INTEGER DEFAULT 0, version INTEGER DEFAULT 1, deleted_at TEXT, created_at TEXT, updated_at TEXT)");
        $pdo->exec("CREATE TABLE IF NOT EXISTS categories (id INTEGER PRIMARY KEY, name TEXT, slug TEXT, description TEXT, color TEXT, is_active INTEGER DEFAULT 1, display_order INTEGER DEFAULT 0, icon TEXT, layout TEXT, version INTEGER DEFAULT 1, deleted_at TEXT, created_at TEXT)");
        $pdo->exec("CREATE TABLE IF NOT EXISTS users (id INTEGER PRIMARY KEY, username TEXT, email TEXT, password_hash TEXT, role_id INTEGER, avatar TEXT, signature TEXT, reputation INTEGER DEFAULT 0, is_active INTEGER DEFAULT 1, demo_user INTEGER DEFAULT 0, two_factor_secret TEXT, version INTEGER DEFAULT 1, deleted_at TEXT, created_at TEXT, updated_at TEXT)");

        $this->em = new EntityManager($connection);
    }

    public function testThreadWebControllerIndexAndShow(): void
    {
        $controller = new ThreadWebController($this->em);

        $reqIndex = new Psr7Request('GET', '/threads');
        $resIndex = $controller->index($reqIndex);
        $this->assertEquals(200, $resIndex->getStatusCode());
        $this->assertStringContainsString('text/html', $resIndex->getHeaderLine('Content-Type'));

        $reqShow = new Psr7Request('GET', '/threads/1');
        $resShow = $controller->show($reqShow, 999999);
        $this->assertEquals(404, $resShow->getStatusCode());
    }

    public function testThreadWebControllerStoreAndReply(): void
    {
        $controller = new ThreadWebController($this->em);

        $reqCreate = new Psr7Request('GET', '/threads/create');
        $resCreate = $controller->create($reqCreate);
        $this->assertEquals(200, $resCreate->getStatusCode());

        $reqStore = (new Psr7Request('POST', '/threads/create'))
            ->withParsedBody([
                'title' => 'Web Test Thread Title',
                'content' => 'Web Test Thread Content Body',
                'category_id' => 1,
            ]);
        $resStore = $controller->store($reqStore);
        $this->assertEquals(302, $resStore->getStatusCode());
        $this->assertTrue($resStore->hasHeader('Location'));

        $thread = new Thread();
        $thread->title = 'Dummy Thread';
        $thread->content = 'Content';
        $thread->user_id = 1;
        $thread->category_id = 1;
        $this->em->save($thread);
        $threadId = $thread->id ?? 1;

        $reqReply = (new Psr7Request('POST', "/threads/{$threadId}/reply"))
            ->withParsedBody(['content' => 'Web Test Reply Content Body']);
        $resReply = $controller->storeReply($reqReply, $threadId);
        $this->assertEquals(302, $resReply->getStatusCode());
    }

    public function testAuthWebControllerLoginAndRegister(): void
    {
        $controller = new AuthWebController($this->em);

        $level = ob_get_level();
        try {
            $reqShowLogin = new Psr7Request('GET', '/login');
            $resShowLogin = $controller->showLogin($reqShowLogin);
            $this->assertEquals(200, $resShowLogin->getStatusCode());

            $reqShowReg = new Psr7Request('GET', '/register');
            $resShowReg = $controller->showRegister($reqShowReg);
            $this->assertEquals(200, $resShowReg->getStatusCode());

            $uniqueEmail = 'web_test_' . uniqid() . '@example.com';
            $reqRegister = (new Psr7Request('POST', '/register'))
                ->withParsedBody([
                    'username' => 'webuser_' . uniqid(),
                    'email' => $uniqueEmail,
                    'password' => 'secret123',
                ]);
            $resRegister = $controller->register($reqRegister);
            $this->assertEquals(302, $resRegister->getStatusCode());

            $reqLogin = (new Psr7Request('POST', '/login'))
                ->withParsedBody([
                    'email' => $uniqueEmail,
                    'password' => 'secret123',
                ]);
            $resLogin = $controller->login($reqLogin);
            $this->assertEquals(302, $resLogin->getStatusCode());

            $reqLogout = new Psr7Request('POST', '/logout');
            $resLogout = $controller->logout($reqLogout);
            $this->assertEquals(302, $resLogout->getStatusCode());
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }
    }

    public function testCategoryWebControllerShow(): void
    {
        $controller = new CategoryWebController($this->em);
        $req = new Psr7Request('GET', '/categories/1');
        $res = $controller->show($req, 1);
        $this->assertContains($res->getStatusCode(), [200, 404]);
    }

    public function testUserWebControllerProfile(): void
    {
        $controller = new UserWebController($this->em);
        $req = new Psr7Request('GET', '/u/admin');
        $res = $controller->profile($req, 'admin');
        $this->assertContains($res->getStatusCode(), [200, 404]);
    }
}
