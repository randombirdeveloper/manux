<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Modules\Experience\Infrastructure\Persistence\DatabaseAttachmentRepository;
use App\Plugins\AttachmentPlugin\Entities\Attachment;
use App\Plugins\AttachmentPlugin\Services\AttachmentService;
use App\Settings\SettingsSchemaManager;
use PHPUnit\Framework\TestCase;

final class AttachmentEnhancedSystemTest extends TestCase
{
    private EntityManager $em;
    private string $tempDir;
    private AttachmentService $service;
    private DatabaseAttachmentRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new MigrationRunner($connection))->runUp();

        $this->em = new EntityManager($connection);
        $this->repository = new DatabaseAttachmentRepository($this->em);

        $this->tempDir = sys_get_temp_dir() . '/att_enh_test_' . uniqid('', true);
        mkdir($this->tempDir . '/thumbnails', 0777, true);
        mkdir($this->tempDir . '/temp', 0777, true);

        $settings = new SettingsSchemaManager();
        $settings->setSetting('attachment_max_size_mb', 5);
        $settings->setSetting('attachment_allowed_exts', 'png,jpg,jpeg,webp,pdf');
        $settings->setSetting('attachment_thumbnail_sizes', '320,640,1280');
        $settings->setSetting('attachment_cdn_enabled', 1);
        $settings->setSetting('attachment_cdn_url', 'https://cdn.example.com');

        $this->service = new AttachmentService($this->repository, $settings, $this->tempDir);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempDir);
        parent::tearDown();
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $files = array_diff(scandir($dir) ?: [], ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            is_dir($path) ? $this->removeDirectory($path) : @unlink($path);
        }
        @rmdir($dir);
    }

    public function testAttachmentEntityEnhancements(): void
    {
        $attachment = new Attachment();
        $attachment->user_id = 1;
        $attachment->file_name = 'document.pdf';
        $attachment->file_path = 'hash123.pdf';
        $attachment->file_size = 2048;
        $attachment->mime_type = 'application/pdf';
        $attachment->original_name = 'My Report.pdf';
        $attachment->extension = 'pdf';
        $attachment->is_image = 0;
        $attachment->setStatus(\App\Domain\Enums\AttachmentStatus::PENDING);
        $attachment->sort_order = 1;

        $this->assertFalse($attachment->isImage());
        $this->assertTrue($attachment->isPending());
        $this->assertFalse($attachment->isActive());

        $this->repository->save($attachment);
        $this->assertNotNull($attachment->id);

        $persisted = $this->repository->findById((int)$attachment->id);
        $this->assertInstanceOf(Attachment::class, $persisted);
        $this->assertSame('My Report.pdf', $persisted->original_name);
        $this->assertSame('pdf', $persisted->extension);
        $this->assertSame(0, $persisted->is_image);
        $this->assertSame(\App\Domain\Enums\AttachmentStatus::PENDING->value, $persisted->status);
        $this->assertSame(1, $persisted->sort_order);
    }

    public function testPendingUploadAndBatchBindingToThread(): void
    {
        $sampleFile = $this->tempDir . '/test_upload.png';
        file_put_contents($sampleFile, 'IMAGE_BINARY_DATA');

        $uploaded = $this->service->storeUpload(42, [
            'name' => 'screenshot.png',
            'tmp_name' => $sampleFile,
            'size' => filesize($sampleFile),
            'type' => 'image/png',
        ]);

        $this->assertNotNull($uploaded->id);
        $this->assertSame(\App\Domain\Enums\AttachmentStatus::PENDING->value, $uploaded->status);
        $this->assertSame(1, $uploaded->is_image);
        $this->assertTrue($uploaded->isImage());
        $this->assertSame('screenshot.png', $uploaded->original_name);
        $this->assertNull($uploaded->thread_id);

        $this->service->bindAttachmentsToThread([(int)$uploaded->id], 99);

        $reloaded = $this->service->getAttachment((int)$uploaded->id);
        $this->assertNotNull($reloaded);
        $this->assertSame(\App\Domain\Enums\AttachmentStatus::ACTIVE->value, $reloaded->status);
        $this->assertSame(99, $reloaded->thread_id);
        $this->assertTrue($reloaded->isActive());

        $activeAttachments = $this->service->getAttachmentsForThreadActive(99);
        $this->assertCount(1, $activeAttachments);
        $this->assertSame((int)$uploaded->id, $activeAttachments[0]->id);
    }

    public function testCdnAndThumbnailSizesConfiguration(): void
    {
        $sizes = $this->service->getThumbnailSizes();
        $this->assertSame([320, 640, 1280], $sizes);

        $cdnUrl = $this->service->getCdnUrl();
        $this->assertSame('https://cdn.example.com', $cdnUrl);

        $attachment = new Attachment();
        $attachment->id = 77;
        $downloadUrl = $this->service->getDownloadUrl($attachment);
        $this->assertSame('https://cdn.example.com/attachments/77/download', $downloadUrl);
    }

    public function testActiveVsPendingRepositoryFiltering(): void
    {
        $activeAtt = new Attachment();
        $activeAtt->user_id = 1;
        $activeAtt->thread_id = 55;
        $activeAtt->file_name = 'active.png';
        $activeAtt->file_path = 'active.png';
        $activeAtt->file_size = 100;
        $activeAtt->setStatus(\App\Domain\Enums\AttachmentStatus::ACTIVE);
        $this->repository->save($activeAtt);

        $pendingAtt = new Attachment();
        $pendingAtt->user_id = 1;
        $pendingAtt->thread_id = 55;
        $pendingAtt->file_name = 'pending.png';
        $pendingAtt->file_path = 'pending.png';
        $pendingAtt->file_size = 100;
        $pendingAtt->setStatus(\App\Domain\Enums\AttachmentStatus::PENDING);
        $this->repository->save($pendingAtt);

        $allThread = $this->repository->findByThread(55);
        $this->assertCount(2, $allThread);

        $onlyActive = $this->repository->findByThreadActive(55);
        $this->assertCount(1, $onlyActive);
        $this->assertSame('active.png', $onlyActive[0]->file_name);

        $pendingUser = $this->repository->findPendingByUser(1);
        $this->assertCount(1, $pendingUser);
        $this->assertSame('pending.png', $pendingUser[0]->file_name);
    }
}
