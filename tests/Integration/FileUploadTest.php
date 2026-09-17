<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Http\Controllers\Api\V1\UploadApiController;
use App\Http\Psr7Request;
use App\Queue\Jobs\ProcessMediaUploadJob;
use App\Storage\ImageProcessor;
use App\Storage\LocalDriver;
use App\I18n\Translator;

class FileUploadTest extends TestCase
{
    private LocalDriver $storage;
    private Translator $translator;

    public function setUp(): void
    {
        $this->storage = new LocalDriver(__DIR__ . '/../../storage/test_uploads');
        $this->translator = new Translator();
    }

    public function testFileUploadApiController(): void
    {
        $this->setUp();
        $controller = new UploadApiController($this->storage, $this->translator);

        $req = new Psr7Request('POST', route_path('api.v1.post.upload'), [], json_encode([
            'filename' => 'avatar.png',
            'content_base64' => base64_encode($this->png()),
        ]));
        $res = $controller->upload($req);

        $this->assertTrue($res->getStatusCode() === 201, 'Upload should return 201 Created');
        $body = json_decode((string)$res->getBody(), true);
        $this->assertTrue(isset($body['data']['path']), 'Response should contain file path');
        $this->assertTrue($this->storage->exists($body['data']['path']), 'File should exist on storage');

        
        $reqInvalid = new Psr7Request('POST', route_path('api.v1.post.upload'), [], json_encode([
            'filename' => 'script.exe',
            'content_base64' => base64_encode('malicious_code'),
        ]));
        $resInvalid = $controller->upload($reqInvalid);
        $this->assertTrue($resInvalid->getStatusCode() === 422, 'Invalid extension should return 422');
    }

    public function testImageProcessorAndJob(): void
    {
        $this->setUp();
        $sourceFile = __DIR__ . '/../../storage/test_uploads/source.png';
        $this->storage->write('source.png', $this->png());

        $processor = new ImageProcessor();
        $thumbFile = __DIR__ . '/../../storage/test_uploads/source_thumb.png';
        $ok = $processor->generateThumbnail($sourceFile, $thumbFile);
        $this->assertTrue($ok === true, 'Thumbnail generation should succeed');
        $this->assertTrue(file_exists($thumbFile), 'Thumbnail file should be created');

        $job = new ProcessMediaUploadJob($sourceFile);
        $job->handle();
    }

    private function png(): string
    {
        return (string)base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true);
    }
}
