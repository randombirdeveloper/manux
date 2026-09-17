<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tests\Performance\LighthouseRunner;
use Tests\Performance\SeoAuditRunner;

final class PerformanceRunnerTest extends TestCase
{
    public function testLighthouseRunnerComputesMedianAndValidates(): void
    {
        $runner = new LighthouseRunner();

        $runs = [
            ['performance' => 88.0, 'seo' => 100.0, 'lcp_ms' => 2200.0, 'cls' => 0.05, 'tbt_ms' => 120.0],
            ['performance' => 92.0, 'seo' => 100.0, 'lcp_ms' => 1900.0, 'cls' => 0.02, 'tbt_ms' => 80.0],
            ['performance' => 90.0, 'seo' => 100.0, 'lcp_ms' => 2050.0, 'cls' => 0.03, 'tbt_ms' => 95.0],
        ];

        $median = $runner->computeMedian($runs);

        $this->assertSame(90.0, $median['performance']);
        $this->assertSame(100.0, $median['seo']);
        $this->assertSame(2050.0, $median['lcp_ms']);
        $this->assertSame(0.03, $median['cls']);
        $this->assertSame(95.0, $median['tbt_ms']);

        $thresholds = [
            'min_performance' => 85.0,
            'min_seo' => 95.0,
            'max_lcp_ms' => 2500.0,
            'max_cls' => 0.1,
            'max_tbt_ms' => 200.0,
        ];

        $validation = $runner->validateAgainstThresholds($median, $thresholds);
        $this->assertTrue($validation['passed']);
        $this->assertEmpty($validation['violations']);

        $strictThresholds = [
            'min_performance' => 95.0,
            'max_lcp_ms' => 1500.0,
        ];
        $failedValidation = $runner->validateAgainstThresholds($median, $strictThresholds);
        $this->assertFalse($failedValidation['passed']);
        $this->assertArrayHasKey('performance', $failedValidation['violations']);
        $this->assertArrayHasKey('lcp_ms', $failedValidation['violations']);
    }

    public function testSeoAuditRunnerPassesValidHtml(): void
    {
        $runner = new SeoAuditRunner();

        $html = '<!DOCTYPE html><html><head>'
            . '<title>Forum Konusu - Test</title>'
            . '<meta name="description" content="Test aciklama metni">'
            . '<link rel="canonical" href="https://forum.example.com/threads/1">'
            . '<meta name="robots" content="index,follow">'
            . '<script type="application/ld+json">{"@context":"https://schema.org","@type":"WebSite"}</script>'
            . '</head><body><h1>Baslik</h1></body></html>';

        $result = $runner->audit('https://forum.example.com/threads/1', $html, 200);

        $this->assertTrue($result['passed']);
        $this->assertSame(100, $result['score']);
        $this->assertEmpty($result['issues']);
    }

    public function testSeoAuditRunnerCatchesDuplicateTagsAndInvalidStatus(): void
    {
        $runner = new SeoAuditRunner();

        $html = '<!DOCTYPE html><html><head>'
            . '<title>First Title</title>'
            . '<title>Duplicate Title</title>'
            . '<link rel="canonical" href="https://forum.example.com/a">'
            . '<link rel="canonical" href="https://forum.example.com/b">'
            . '</head><body></body></html>';

        $result = $runner->audit('https://forum.example.com/error', $html, 500);

        $this->assertFalse($result['passed']);
        $this->assertContains('invalid_status_code:500', $result['issues']);
        $this->assertContains('invalid_title_count:2', $result['issues']);
        $this->assertContains('multiple_canonical_tags:2', $result['issues']);
        $this->assertLessThan(100, $result['score']);
    }
}
