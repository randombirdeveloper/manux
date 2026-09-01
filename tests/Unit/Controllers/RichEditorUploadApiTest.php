<?php

declare(strict_types=1);

namespace Tests\Unit\Controllers;

use PHPUnit\Framework\TestCase;
use App\Http\Controllers\Api\V1\UploadApiController;
use App\Storage\FilesystemInterface;
use App\I18n\Translator;
use App\Http\Psr7Request;

class RichEditorUploadApiTest extends TestCase
{
    public function testUploadApiValidationWithInvalidExtension(): void
    {
        $storage = $this->createMock(FilesystemInterface::class);
        $translator = $this->createMock(Translator::class);
        $translator->method('trans')->willReturn('Invalid file');

        $controller = new UploadApiController($storage, $translator);

        $request = new Psr7Request('POST', '/api/v1/uploads', [], json_encode([
            'filename' => 'test.php',
            'content_base64' => base64_encode('<?php echo "evil";')
        ]));

        ob_start();
        ob_start();
        $response = $controller->upload($request);
        if (ob_get_level() > 0) {
            @ob_end_clean();
        }

        $this->assertEquals(422, $response->getStatusCode());
    }

    public function testUploadApiSuccessfulImageUpload(): void
    {
        $storage = $this->createMock(FilesystemInterface::class);
        $storage->method('put')->willReturn(true);
        $storage->method('url')->willReturn('http://localhost/uploads/test.png');

        $translator = $this->createMock(Translator::class);
        $translator->method('trans')->willReturn('Uploaded successfully');

        $controller = new UploadApiController($storage, $translator);

        $pngBase64 = base64_encode("\x89PNG\x0d\x0a\x1a\x0a\x00\x00\x00\x0dIHDR\x00\x00\x00\x01\x00\x00\x00\x01\x08\x06\x00\x00\x00\x1f\x15\xc4\x89\x00\x00\x00\x0aIDATx\x9cc\x00\x01\x00\x00\x05\x00\x01\x0d\x0a\x2d\xb4\x00\x00\x00\x00IEND\xaeB`\x82");

        $request = new Psr7Request('POST', '/api/v1/uploads', [], json_encode([
            'filename' => 'valid_image.png',
            'content_base64' => $pngBase64
        ]));

        $response = $controller->upload($request);
        $this->assertEquals(201, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        $this->assertEquals('http://localhost/uploads/test.png', $body['data']['url']);
    }
}
