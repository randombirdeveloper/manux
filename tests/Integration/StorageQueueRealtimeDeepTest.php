<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Queue\drivers\FileQueueDriver;
use App\Queue\Job;
use App\Queue\Worker;
use App\Queue\PhpJobSerializer;
use App\Realtime\BroadcastManager;
use App\Realtime\ChannelAuthorizer;
use App\Storage\ImageProcessor;
use App\Storage\LocalDriver;
use Manux\Extension\S3Storage\S3CompatibleDriver;
use PHPUnit\Framework\TestCase;
use App\Application\Data\HttpResponse;
use Tests\Fixtures\HttpClientFake;

class DummyFileQueueTestJob extends Job
{
    public bool $handled = false;

    public function handle(): void
    {
        $this->handled = true;
    }
}

class StorageQueueRealtimeDeepTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/test_storage_' . uniqid();
        if (!is_dir($this->tempDir)) {
            mkdir($this->tempDir, 0777, true);
        }
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tempDir)) {
            array_map('unlink', glob("{$this->tempDir}/*.*") ?: []);
            array_map('unlink', glob("{$this->tempDir}/*/*.*") ?: []);
            @rmdir($this->tempDir);
        }
    }

    public function testLocalDriverSaveReadDelete(): void
    {
        $driver = new LocalDriver($this->tempDir);
        $filePath = 'test_document.txt';
        $content = 'Hello Storage World';

        $saved = $driver->put($filePath, $content);
        $this->assertTrue($saved);
        $this->assertTrue($driver->exists($filePath));

        $retrieved = $driver->get($filePath);
        $this->assertEquals($content, $retrieved);

        $deleted = $driver->delete($filePath);
        $this->assertTrue($deleted);
        $this->assertFalse($driver->exists($filePath));
    }

    public function testS3CompatibleDriverMockStorage(): void
    {
        $client = new HttpClientFake([
            new HttpResponse(200, ''),
            new HttpResponse(200, 'binary_data'),
            new HttpResponse(200, ''),
            new HttpResponse(204, ''),
        ]);
        $s3 = new S3CompatibleDriver([
            'bucket' => 'test-bucket',
            'endpoint' => 'https://storage.example.test',
            'key' => 'test-access-key',
            'secret' => 'test-secret-key-value-with-32-bytes',
        ], $client);
        $this->assertTrue($s3->put('avatars/1.png', 'binary_data'));
        $this->assertEquals('binary_data', $s3->get('avatars/1.png'));
        $this->assertTrue($s3->exists('avatars/1.png'));
        $this->assertTrue($s3->delete('avatars/1.png'));
    }

    public function testImageProcessorThumbnailAndOptimize(): void
    {
        $processor = new ImageProcessor();
        $dummyImage = $this->tempDir . '/test.png';
        $targetImage = $this->tempDir . '/thumb.png';
        file_put_contents($dummyImage, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true));

        $result = $processor->generateThumbnail($dummyImage, $targetImage, 100, 100);
        $this->assertTrue($result);
        $this->assertTrue($processor->optimize($dummyImage));
    }

    public function testQueueWorkerProcessesFileQueueJob(): void
    {
        $queueDir = $this->tempDir . '/queue';
        $serializer = new PhpJobSerializer([DummyFileQueueTestJob::class]);
        $fileQueueDriver = new FileQueueDriver($queueDir, $serializer);
        $job = new DummyFileQueueTestJob();
        $fileQueueDriver->push($job, 'default');

        $worker = new Worker($fileQueueDriver, null, $serializer);
        $result = $worker->processNextJob('default');

        $this->assertTrue($result);
    }

    public function testRealtimePresenceTrackerAndBroadcastManager(): void
    {
        $manager = new BroadcastManager();
        $channel = 'presence-forum';

        $manager->joinPresence($channel, 101, ['name' => 'Alice']);
        $online = $manager->getOnlineUsers($channel);

        $this->assertNotEmpty($online);
        $this->assertEquals(101, $online[0]['user_id']);

        $manager->leavePresence($channel, 101);
        $onlineAfter = $manager->getOnlineUsers($channel);
        $this->assertEmpty($onlineAfter);
    }

    public function testChannelAuthorizer(): void
    {
        $this->assertTrue(ChannelAuthorizer::authorize(1, 'presence-channel'));
        $this->assertTrue(ChannelAuthorizer::authorize(5, 'public-channel'));
        $this->assertTrue(ChannelAuthorizer::authorize(5, 'private-user.5'));
        $this->assertFalse(ChannelAuthorizer::authorize(3, 'private-user.5'));
    }
}
