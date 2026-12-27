<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Node\Block;

use DH\Adf\Enum\TableLayout;
use DH\Adf\Node\Block\Table;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[Small]
final class TableTest extends TestCase
{
    public function testInvalidPanelType(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Table('wow')->toJson();
    }

    public function testEmptyTable(): void
    {
        $doc = json_encode(new Table(TableLayout::Center));

        $this->assertJsonStringEqualsJsonString($doc, json_encode([
            'type' => 'table',
            'content' => [],
            'attrs' => [
                'layout' => 'center',
            ],
        ]));
    }

    public function testEmptyTableWithNumberedRows(): void
    {
        $doc = json_encode(new Table(TableLayout::AlignStart, true));

        $this->assertJsonStringEqualsJsonString($doc, json_encode([
            'type' => 'table',
            'content' => [],
            'attrs' => [
                'layout' => 'align-start',
                'isNumberColumnEnabled' => true,
            ],
        ]));
    }
}
