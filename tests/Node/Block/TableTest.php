<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Node\Block;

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
        $doc = json_encode(new Table(Table::LAYOUT_CENTER));

        $this->assertJsonStringEqualsJsonString($doc, json_encode([
            'type' => 'table',
            'content' => [],
            'attrs' => [
                'layout' => 'center',
                'isNumberColumnEnabled' => false,
            ],
        ]));
    }

    public function testEmptyTableWithNumberedRows(): void
    {
        $doc = json_encode(new Table(Table::LAYOUT_START, true));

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
