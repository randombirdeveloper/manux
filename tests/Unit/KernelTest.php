<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Console\Kernel;
use App\I18n\Translator;

class KernelTest extends TestCase
{
    public function testKernelHandlesCommandWithEnglishOutput(): void
    {
        $translator = new Translator('en', 'en', __DIR__ . '/../../lang');
        $kernel = new Kernel($translator);

        ob_start();
        $exitCode = $kernel->handle(['bin/console', 'migrate']);
        $output = ob_get_clean();

        $this->assertEquals(0, $exitCode);
        $this->assertStringContainsString('Enterprise Forum Framework CLI', $output);
        $this->assertStringContainsString('Command executed: migrate', $output);
    }

    public function testKernelHandlesCommandWithTurkishOutput(): void
    {
        $translator = new Translator('tr', 'en', __DIR__ . '/../../lang');
        $kernel = new Kernel($translator);

        ob_start();
        $exitCode = $kernel->handle(['bin/console', 'db:seed']);
        $output = ob_get_clean();

        $this->assertEquals(0, $exitCode);
        $this->assertStringContainsString('Kurumsal Forum Framework CLI', $output);
        $this->assertStringContainsString('Çalıştırılan komut: db:seed', $output);
    }
}
