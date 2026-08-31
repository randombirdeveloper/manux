<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Database\ConnectionRetryHandler;
use App\Exceptions\GlobalErrorHandler;
use PDOException;

class GlobalErrorHandlerAndResilienceTest extends TestCase
{
    public function testGlobalErrorHandlerRegistration(): void
    {
        GlobalErrorHandler::register();
        $this->assertTrue(true);
    }

    public function testConnectionRetryHandlerSuccessOnFirstAttempt(): void
    {
        $result = ConnectionRetryHandler::executeWithRetry(function () {
            return 'success';
        });

        $this->assertTrue($result === 'success');
    }

    public function testConnectionRetryHandlerRetriesOnDatabaseLocked(): void
    {
        $attempts = 0;
        $result = ConnectionRetryHandler::executeWithRetry(function () use (&$attempts) {
            $attempts++;
            if ($attempts === 1) {
                throw new PDOException('SQLITE_BUSY: database is locked');
            }
            return 'recovered';
        }, 3, 100);

        $this->assertTrue($result === 'recovered');
        $this->assertTrue($attempts === 2);
    }

    public function testConnectionRetryHandlerThrowsAfterMaxRetries(): void
    {
        $caught = false;
        try {
            ConnectionRetryHandler::executeWithRetry(function () {
                throw new PDOException('SQLITE_BUSY: database is locked');
            }, 2, 100);
        } catch (PDOException $e) {
            $caught = true;
        }

        $this->assertTrue($caught === true);
    }
}
