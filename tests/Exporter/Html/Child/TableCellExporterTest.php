<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Exporter\Html\Child;

use PHPUnit\Framework\TestCase;
use DH\Adf\Node\Child\TableCell;
use DH\Adf\Exporter\Html\Child\TableCellExporter;

final class TableCellExporterTest extends TestCase
{
    public function testTableCellWithAttributes(): void
    {
        $cell = new TableCell('blue', 2, 5);
        $exporter = new TableCellExporter($cell);

        self::assertSame(
            '<td style="background-color: blue" colspan="2" rowspan="5"></td>',
            $exporter->export()
        );
    }
}
