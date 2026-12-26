<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Exporter\Html\Child;

use DH\Adf\Exporter\Html\Child\TableCellExporter;
use DH\Adf\Exporter\Html\Child\TableHeaderExporter;
use DH\Adf\Node\Child\TableCell;
use DH\Adf\Node\Child\TableHeader;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 *
 * @small
 */
final class TableCellExporterTest extends TestCase
{
    public function testTableCellWithAttributes(): void
    {
        $exporter = new TableCellExporter(new TableCell('blue', 2, 5));

        self::assertSame('<td style="background-color: blue" colspan="2" rowspan="5"></td>', $exporter->export());
    }

    public function testTableCellWithoutAttributes(): void
    {
        self::assertSame('<td></td>', (new TableCellExporter(new TableCell()))->export());
    }

    public function testTableHeaderWithAttributes(): void
    {
        $exporter = new TableHeaderExporter(new TableHeader('#f4f5f7', 3));

        self::assertSame('<th style="background-color: #f4f5f7" colspan="3"></th>', $exporter->export());
    }
}
