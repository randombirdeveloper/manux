<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Exceptions\GlobalErrorHandler;
use ErrorException;
use PHPUnit\Framework\TestCase;

final class GlobalErrorHandlerTest extends TestCase
{
    public function testRegisterDisablesDisplayErrors(): void
    {
        GlobalErrorHandler::register();
        $this->assertSame('0', ini_get('display_errors'));
    }

    public function testHandleErrorThrowsErrorException(): void
    {
        $this->expectException(ErrorException::class);
        GlobalErrorHandler::handleError(E_USER_NOTICE, 'Test user notice', __FILE__, __LINE__);
    }
}
