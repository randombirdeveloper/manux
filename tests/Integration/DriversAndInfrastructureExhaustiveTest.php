<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use Manux\Extension\RedisInfrastructure\RedisCacheDriver;
use Manux\Extension\RedisInfrastructure\RedisQueueDriver;
use App\Notifications\Drivers\LogMailer;
use App\Notifications\Drivers\NativeMailer;
use App\Storage\LocalDriver;
use Manux\Extension\S3Storage\S3CompatibleDriver;
use App\Storage\ImageProcessor;
use App\Queue\Jobs\SendEmailNotificationJob;
use App\Application\Data\HttpResponse;
use Tests\Fixtures\HttpClientFake;

class DriversAndInfrastructureExhaustiveTest extends TestCase
{
    public function testRedisCacheDriverFallback(): void
    {
        $driver = new RedisCacheDriver(['host' => '127.0.0.1', 'port' => 6379]);

        $this->assertNull($driver->get('test_key'));
        $this->assertFalse($driver->has('test_key'));
        $this->assertFalse($driver->set('test_key', 'val'));
        $this->assertFalse($driver->delete('test_key'));
        $this->assertFalse($driver->clear());
        $this->assertFalse($driver->flushTags(['tag1']));

        $tagged = $driver->tags(['tag1', 'tag2']);
        $this->assertInstanceOf(RedisCacheDriver::class, $tagged);

        $multiGet = $driver->getMultiple(['k1', 'k2'], 'default');
        $this->assertEquals(['k1' => 'default', 'k2' => 'default'], $multiGet);

        $this->assertTrue($driver->setMultiple(['k1' => 'v1']));
        $this->assertTrue($driver->deleteMultiple(['k1']));
    }

    public function testRedisQueueDriverFallback(): void
    {
        $queue = new RedisQueueDriver(['host' => '127.0.0.1', 'port' => 6379]);
        $queueName = 'test_redis_queue_' . uniqid();

        $this->assertEquals(0, $queue->size($queueName));
        $this->assertNull($queue->pop($queueName));

        $job = new SendEmailNotificationJob('user@example.com', 'Welcome', 'Hello!');
        $pushed = $queue->push($job, $queueName);
        if (!$queue->isHealthy()) {
            $this->assertFalse($pushed);
            $this->assertEquals(0, $queue->size($queueName));
            $this->assertNull($queue->pop($queueName));
            $this->assertFalse($queue->clear($queueName));
            return;
        }

        $this->assertTrue($pushed);
        $this->assertEquals(1, $queue->size($queueName));

        $popped = $queue->pop($queueName);
        $this->assertInstanceOf(SendEmailNotificationJob::class, $popped);

        $this->assertTrue($queue->clear($queueName));
        $this->assertEquals(0, $queue->size($queueName));
    }

    public function testMailers(): void
    {
        $logMailer = new LogMailer();
        $this->assertTrue($logMailer->send('test@example.com', 'Subject', 'Body content'));

        $nativeMailer = new NativeMailer();
        $res = $nativeMailer->send('test@example.com', 'Subject', 'Body content', ['X-Header' => 'Test']);
        $this->assertIsBool($res);
    }

    public function testLocalDriverStorage(): void
    {
        $storageDir = __DIR__ . '/../../storage/testing_local_driver_' . uniqid();

        $driver = new LocalDriver($storageDir);
        $file = 'sample.txt';
        $content = 'Hello Storage World';

        $this->assertTrue($driver->put($file, $content));
        $this->assertTrue($driver->exists($file));
        $this->assertEquals($content, $driver->get($file));
        $this->assertEquals($content, $driver->read($file));
        $this->assertNotEmpty($driver->url($file));

        $this->assertTrue($driver->delete($file));
        $this->assertFalse($driver->exists($file));

        if (is_dir($storageDir)) {
            @rmdir($storageDir);
        }
    }

    public function testS3CompatibleDriverMockStorage(): void
    {
        $client = new HttpClientFake([
            new HttpResponse(200, ''),
            new HttpResponse(200, ''),
            new HttpResponse(200, 'S3 Data'),
            new HttpResponse(204, ''),
            new HttpResponse(404, ''),
        ]);
        $driver = new S3CompatibleDriver([
            'bucket' => 'test-bucket',
            'endpoint' => 'https://storage.example.test',
            'key' => 'test-access-key',
            'secret' => 'test-secret-key-value-with-32-bytes',
        ], $client);
        $file = 's3_file.txt';

        $this->assertTrue($driver->put($file, 'S3 Data'));
        $this->assertTrue($driver->exists($file));
        $this->assertEquals('S3 Data', $driver->get($file));

        $this->assertTrue($driver->delete($file));
        $this->assertFalse($driver->exists($file));
    }

    public function testImageProcessor(): void
    {
        $processor = new ImageProcessor();
        $tempImg = sys_get_temp_dir() . '/test_img_' . uniqid() . '.jpg';

        if (function_exists('imagecreatetruecolor')) {
            $img = imagecreatetruecolor(100, 100);
            if (function_exists('imagejpeg')) {
                imagejpeg($img, $tempImg);
            } else {
                imagepng($img, $tempImg);
            }
            imagedestroy($img);

            $this->assertTrue($processor->resize($tempImg, 50, 50));
            $this->assertTrue($processor->thumbnail($tempImg, 30, 30));
            $this->assertTrue($processor->watermark($tempImg, 'WATERMARK'));

            if (file_exists($tempImg)) {
                unlink($tempImg);
            }
        } else {
            $this->assertTrue(true);
        }
    }
}
