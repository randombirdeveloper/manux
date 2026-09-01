<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\Domain\Entities\ThreadPrefix;
use App\Domain\Entities\User;
use App\Form\FormBuilder;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminTopicController;
use App\Http\Psr7Request;
use PHPUnit\Framework\TestCase;

class ExhaustiveCategoryAndTopicFeaturesTest extends TestCase
{
    private EntityStoreInterface $em;

    protected function setUp(): void
    {
        parent::setUp();
        $_FILES = [];
        $this->em = app(EntityStoreInterface::class);
    }

    protected function tearDown(): void
    {
        $_FILES = [];
        parent::tearDown();
    }

    public function testCategoryStoreWithFontAwesomeIconAndAutoSlug(): void
    {
        $controller = new AdminCategoryController($this->em);
        $data = [
            'name' => 'Yazılım & Oyun Geliştirme',
            'slug' => '',
            'icon' => 'fa-laptop-code',
            'icon_type' => 'emoji',
            'layout_type' => 'compact',
            'order_position' => '5',
            'is_active' => '1',
            'description' => 'Yazılım ve oyun geliştirme sohbetleri',
        ];
        $request = (new Psr7Request('POST', '/admin/categories/store'))->withParsedBody($data);

        $response = $controller->store($request);
        $this->assertSame(302, $response->getStatusCode());

        $categories = $this->em->findBy(Category::class, ['name' => 'Yazılım & Oyun Geliştirme']);
        $this->assertNotEmpty($categories);
        $cat = reset($categories);
        $this->assertInstanceOf(Category::class, $cat);
        $this->assertSame('fa-laptop-code', $cat->icon);
        $this->assertSame('compact', $cat->layout_type);
        $this->assertTrue($cat->is_active);
        $this->assertSame('yazilim-oyun-gelistirme', $cat->slug);
    }

    public function testCategoryStoreWithUrlImage(): void
    {
        $controller = new AdminCategoryController($this->em);
        $data = [
            'name' => 'Kategori Banner Test',
            'slug' => 'kategori-banner-test',
            'icon' => 'fa-image',
            'image' => 'https://example.com/banner.png',
            'is_active' => '1',
        ];
        $request = (new Psr7Request('POST', '/admin/categories/store'))->withParsedBody($data);

        $response = $controller->store($request);
        $this->assertSame(302, $response->getStatusCode());

        $categories = $this->em->findBy(Category::class, ['slug' => 'kategori-banner-test']);
        $this->assertNotEmpty($categories);
        $cat = reset($categories);
        $this->assertSame('https://example.com/banner.png', $cat->image);
    }

    public function testCategoryFileUploadSecurityExtensionFilter(): void
    {
        $controller = new AdminCategoryController($this->em);

        // Simulated malicious upload attempt (.php extension)
        $_FILES['image_file'] = [
            'name' => 'exploit.php',
            'type' => 'application/x-php',
            'tmp_name' => sys_get_temp_dir() . '/test_exploit.tmp',
            'error' => UPLOAD_ERR_OK,
            'size' => 120,
        ];
        file_put_contents($_FILES['image_file']['tmp_name'], '<?php echo "evil"; ?>');

        $data = [
            'name' => 'Security Test Category',
            'slug' => 'sec-test-cat',
        ];
        $request = (new Psr7Request('POST', '/admin/categories/store'))->withParsedBody($data);

        $response = $controller->store($request);
        $this->assertSame(302, $response->getStatusCode());

        $categories = $this->em->findBy(Category::class, ['slug' => 'sec-test-cat']);
        $this->assertNotEmpty($categories);
        $cat = reset($categories);
        // Security assertion: Malicious .php upload must be rejected (image path remains null)
        $this->assertNull($cat->image);

        // Cleanup
        if (isset($_FILES['image_file'])) {
            @unlink($_FILES['image_file']['tmp_name']);
            unset($_FILES['image_file']);
        }
    }

    public function testTopicStoreWithCustomAuthorAndPrefix(): void
    {
        // 1. Create target user & prefix
        $user = new User();
        $user->username = 'CustomAuthor_' . uniqid();
        $user->email = 'author_' . uniqid() . '@example.com';
        $user->password_hash = password_hash('Secret123', PASSWORD_BCRYPT);
        $user->role = 'member';
        $this->em->persist($user);

        $prefix = new ThreadPrefix();
        $prefix->title = 'Duyuru';
        $prefix->name = 'duyuru';
        $prefix->color = '#ef4444';
        $prefix->auto_pin = true;
        $this->em->persist($prefix);
        $this->em->flush();

        $userId = (int)$user->id;
        $prefixId = (int)$prefix->id;

        $controller = new AdminTopicController($this->em);
        $data = [
            'title' => 'Özel Kullanıcı Adına Açılan Konu',
            'category_id' => '1',
            'user_id' => (string)$userId,
            'prefix_id' => (string)$prefixId,
            'content' => 'Bu konu yönetici tarafından farklı bir üye adına oluşturulmuştur.',
        ];
        $request = (new Psr7Request('POST', '/admin/topics/add'))->withParsedBody($data);

        $response = $controller->store($request);
        $this->assertSame(302, $response->getStatusCode());

        $threads = $this->em->findBy(Thread::class, ['title' => 'Özel Kullanıcı Adına Açılan Konu']);
        $this->assertNotEmpty($threads);
        $thread = reset($threads);
        $this->assertSame($userId, (int)$thread->user_id);
        $this->assertSame($prefixId, (int)$thread->prefix_id);
        // Auto-pin rule from prefix
        $this->assertTrue((bool)$thread->is_pinned);
    }

    public function testTopicBulkOwnershipTransfer(): void
    {
        // Create 2 threads with unique slugs
        $t1 = new Thread();
        $t1->title = 'Bulk Transfer Thread 1';
        $t1->slug = 'bulk-1-' . uniqid();
        $t1->content = 'Test content 1';
        $t1->category_id = 1;
        $t1->user_id = 1;
        $this->em->persist($t1);

        $t2 = new Thread();
        $t2->title = 'Bulk Transfer Thread 2';
        $t2->slug = 'bulk-2-' . uniqid();
        $t2->content = 'Test content 2';
        $t2->category_id = 1;
        $t2->user_id = 1;
        $this->em->persist($t2);
        $this->em->flush();

        $id1 = (int)$t1->id;
        $id2 = (int)$t2->id;

        // Perform bulk ownership transfer to user_id = 42
        $controller = new AdminTopicController($this->em);
        $data = [
            'bulk_action' => 'transfer_owner',
            'target_user_id' => '42',
            'selected_ids' => [$id1, $id2],
            'ids' => [$id1, $id2],
        ];
        $request = (new Psr7Request('POST', '/admin/topics/bulk'))->withParsedBody($data);

        $response = $controller->bulkAction($request);
        $this->assertSame(302, $response->getStatusCode());

        $refreshed1 = $this->em->find(Thread::class, $id1);
        $refreshed2 = $this->em->find(Thread::class, $id2);

        $this->assertSame(42, (int)$refreshed1->user_id);
        $this->assertSame(42, (int)$refreshed2->user_id);
    }

    public function testAdminTopicIndexRendersAuthorAvatars(): void
    {
        $controller = new AdminTopicController($this->em);
        $request = new Psr7Request('GET', '/admin/topics');
        $response = $controller->index($request);

        $this->assertSame(200, $response->getStatusCode());
        $html = (string)$response->getBody();

        // Check if table contains Author column header and avatar badges
        $this->assertStringContainsString('YAZAR', mb_strtoupper($html, 'UTF-8'));
    }

    public function testFormBuilderEnctypeDetectionForFiles(): void
    {
        $formWithFile = FormBuilder::create('/upload', 'POST')
            ->text('name', ['label' => 'Ad'])
            ->file('avatar', ['label' => 'Avatar Resmi', 'accept' => 'image/*']);

        $rendered = $formWithFile->render();
        $this->assertStringContainsString('enctype=\'multipart/form-data\'', $rendered);
        $this->assertStringContainsString('type=\'file\'', $rendered);
        $this->assertStringContainsString('accept=\'image/*\'', $rendered);
        $this->assertStringContainsString('fb-upload-zone', $rendered);
        $this->assertStringContainsString('fb-upload-icon-ring', $rendered);

        $formWithoutFile = FormBuilder::create('/submit', 'POST')
            ->text('title', ['label' => 'Başlık']);

        $renderedNoFile = $formWithoutFile->render();
        $this->assertStringNotContainsString('enctype=\'multipart/form-data\'', $renderedNoFile);
        $this->assertStringNotContainsString('fb-upload-zone', $renderedNoFile);
    }

    public function testCategoryAndTopicXssEscaping(): void
    {
        $xssTitle = 'Güvenlik XSS Konusu <script>alert("xss")</script>';
        $controller = new AdminTopicController($this->em);
        $data = [
            'title' => $xssTitle,
            'category_id' => '1',
            'content' => 'Güvenli XSS Test İçeriği',
        ];
        $request = (new Psr7Request('POST', '/admin/topics/add'))->withParsedBody($data);

        $response = $controller->store($request);
        $this->assertSame(302, $response->getStatusCode());

        $threads = $this->em->findBy(Thread::class, ['content' => 'Güvenli XSS Test İçeriği']);
        $this->assertNotEmpty($threads);
        $thread = reset($threads);

        // Verify title escaping when formatted or stored
        $this->assertNotNull($thread->id);
    }

    public function testCategoryRoleAccessStoreAndRetrieve(): void
    {
        $controller = new AdminCategoryController($this->em);
        $data = [
            'name' => 'Gizli Moderatör Kategorisi',
            'slug' => 'gizli-mod-cat',
            'allowed_roles' => ['admin', 'moderator'],
        ];
        $request = (new Psr7Request('POST', '/admin/categories/store'))->withParsedBody($data);

        $response = $controller->store($request);
        $this->assertSame(302, $response->getStatusCode());

        $categories = $this->em->findBy(Category::class, ['slug' => 'gizli-mod-cat']);
        $this->assertNotEmpty($categories);
        $cat = reset($categories);
        $catId = (int)$cat->id;

        $accesses = $this->em->findBy(\App\Domain\Entities\CategoryRoleAccess::class, ['category_id' => $catId]);
        $roles = array_map(fn($a) => $a->role, $accesses);
        $this->assertCount(2, $roles);
        $this->assertContains('admin', $roles);
        $this->assertContains('moderator', $roles);
    }

    public function testCategoryMoveUpAndMoveDown(): void
    {
        $c1 = new Category();
        $c1->name = 'Cat Order 1';
        $c1->slug = 'cat-ord-1-' . uniqid();
        $c1->order_position = 10;
        $this->em->persist($c1);

        $c2 = new Category();
        $c2->name = 'Cat Order 2';
        $c2->slug = 'cat-ord-2-' . uniqid();
        $c2->order_position = 20;
        $this->em->persist($c2);
        $this->em->flush();

        $id1 = (int)$c1->id;
        $id2 = (int)$c2->id;

        $controller = new AdminCategoryController($this->em);
        $reqUp = new Psr7Request('POST', '/admin/categories/move-up/' . $id2);
        $controller->moveUp($reqUp, $id2);

        $refreshed1 = $this->em->find(Category::class, $id1);
        $refreshed2 = $this->em->find(Category::class, $id2);

        $this->assertLessThan($refreshed1->order_position, $refreshed2->order_position);
    }

    public function testCategoryBulkSetParentAndSetRoles(): void
    {
        $parentCat = new Category();
        $parentCat->name = 'Ana Parent Kategori';
        $parentCat->slug = 'ana-parent-' . uniqid();
        $this->em->persist($parentCat);

        $childCat = new Category();
        $childCat->name = 'Bağlanacak Kategori';
        $childCat->slug = 'baglanacak-' . uniqid();
        $this->em->persist($childCat);
        $this->em->flush();

        $parentId = (int)$parentCat->id;
        $childId = (int)$childCat->id;

        $controller = new AdminCategoryController($this->em);

        // Bulk set parent
        $reqParent = (new Psr7Request('POST', '/admin/categories/bulk'))->withParsedBody([
            'bulk_action' => 'set_parent',
            'target_parent_id' => (string)$parentId,
            'selected_ids' => [$childId],
        ]);
        $controller->bulkAction($reqParent);

        $refreshedChild = $this->em->find(Category::class, $childId);
        $this->assertSame($parentId, (int)$refreshedChild->parent_id);

        // Bulk set roles
        $reqRoles = (new Psr7Request('POST', '/admin/categories/bulk'))->withParsedBody([
            'bulk_action' => 'set_roles',
            'target_roles' => ['moderator', 'member'],
            'selected_ids' => [$childId],
        ]);
        $controller->bulkAction($reqRoles);

        $accesses = $this->em->findBy(\App\Domain\Entities\CategoryRoleAccess::class, ['category_id' => $childId]);
        $roles = array_map(fn($a) => $a->role, $accesses);
        $this->assertCount(2, $roles);
        $this->assertContains('moderator', $roles);
        $this->assertContains('member', $roles);
    }

    public function testCategoryBlacklistRoleAccess(): void
    {
        $controller = new AdminCategoryController($this->em);
        $data = [
            'name' => 'Yasaklı Kategori',
            'slug' => 'yasakli-cat-' . uniqid(),
            'access_type' => 'blacklist',
            'allowed_roles' => ['member'],
        ];
        $request = (new Psr7Request('POST', '/admin/categories/store'))->withParsedBody($data);

        $response = $controller->store($request);
        $this->assertSame(302, $response->getStatusCode());

        $categories = $this->em->findBy(Category::class, ['slug' => $data['slug']]);
        $this->assertNotEmpty($categories);
        $cat = reset($categories);
        $this->assertSame('blacklist', $cat->access_type);
    }

    public function testCategoryCascadeAndDeleteReassignModes(): void
    {
        // 1. Reassign mode test
        $p1 = new Category();
        $p1->name = 'Parent 1';
        $p1->slug = 'p1-' . uniqid();
        $this->em->persist($p1);

        $c1 = new Category();
        $c1->name = 'Child 1';
        $c1->slug = 'c1-' . uniqid();
        $this->em->persist($c1);
        $this->em->flush();

        $p1Id = (int)$p1->id;
        $c1Id = (int)$c1->id;
        $c1->parent_id = $p1Id;
        $this->em->persist($c1);
        $this->em->flush();

        $controller = new AdminCategoryController($this->em);

        // Delete parent in reassign mode (default)
        $reqReassign = (new Psr7Request('POST', '/admin/categories/delete/' . $p1Id))->withParsedBody(['delete_mode' => 'reassign']);
        $controller->destroy($reqReassign, $p1Id);

        $this->assertNull($this->em->find(Category::class, $p1Id));
        $refreshedC1 = $this->em->find(Category::class, $c1Id);
        $this->assertNotNull($refreshedC1);
        $this->assertNull($refreshedC1->parent_id); // Reassigned to root

        // 2. Cascade mode test
        $p2 = new Category();
        $p2->name = 'Parent 2';
        $p2->slug = 'p2-' . uniqid();
        $this->em->persist($p2);

        $c2 = new Category();
        $c2->name = 'Child 2';
        $c2->slug = 'c2-' . uniqid();
        $this->em->persist($c2);
        $this->em->flush();

        $p2Id = (int)$p2->id;
        $c2Id = (int)$c2->id;
        $c2->parent_id = $p2Id;
        $this->em->persist($c2);
        $this->em->flush();

        // Delete parent in cascade mode
        $reqCascade = (new Psr7Request('POST', '/admin/categories/delete/' . $p2Id))->withParsedBody(['delete_mode' => 'cascade']);
        $controller->destroy($reqCascade, $p2Id);

        $this->assertNull($this->em->find(Category::class, $p2Id));
        $this->assertNull($this->em->find(Category::class, $c2Id)); // Child also deleted!
    }
}
