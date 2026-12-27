<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Node\Child;

use DH\Adf\Node\Child\TableCell;
use DH\Adf\Node\Node;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[Small]
final class TableCellTest extends TestCase
{
    public function testEmptyTableCell(): void
    {
        $block = new TableCell();
        $doc = $block->toJson();

        $this->assertJsonStringEqualsJsonString($doc, json_encode([
            'type' => 'tableCell',
            'content' => [],
        ]));
    }

    public function testEmptyTableCellWithAttributes(): void
    {
        $block = new TableCell('white', 1, 2, [3, 4]);
        $doc = $block->toJson();

        $this->assertJsonStringEqualsJsonString($doc, json_encode([
            'type' => 'tableCell',
            'content' => [],
            'attrs' => [
                'background' => 'white',
                'colspan' => 1,
                'rowspan' => 2,
                'colwidth' => [3, 4],
            ],
        ]));
    }

    public function testTableCellWithParagraph(): void
    {
        $block = new TableCell()
            ->paragraph()
            ->text('Hello World')
            ->end()
        ;
        $this->assertInstanceOf(Node::class, $block);
        $doc = $block->toJson();

        $this->assertJsonStringEqualsJsonString($doc, json_encode([
            'type' => 'tableCell',
            'content' => [
                [
                    'type' => 'paragraph',
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => 'Hello World',
                        ],
                    ],
                ],
            ],
        ]));
    }
}
