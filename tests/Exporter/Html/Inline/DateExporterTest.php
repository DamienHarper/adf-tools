<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Exporter\Html\Inline;

use DH\Adf\Exporter\Html\Inline\DateExporter;
use DH\Adf\Node\Inline\Date;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[Small]
final class DateExporterTest extends TestCase
{
    private string $timezone;

    protected function setUp(): void
    {
        $this->timezone = date_default_timezone_get();
    }

    protected function tearDown(): void
    {
        date_default_timezone_set($this->timezone);
    }

    #[DataProvider('provideDateDoesNotDependOnTheTimezoneCases')]
    public function testDateDoesNotDependOnTheTimezone(string $timezone, string $timestamp): void
    {
        date_default_timezone_set($timezone);

        $this->assertSame('<span class="adf-date">2024-12-26</span>', new DateExporter(new Date($timestamp))->export());
    }

    public static function provideDateDoesNotDependOnTheTimezoneCases(): iterable
    {
        yield ['UTC', '1735171200000'];

        yield ['America/New_York', '1735171200000'];

        yield ['Asia/Tokyo', '1735171200000'];

        yield 'milliseconds' => ['UTC', '1735171200123'];
    }
}
