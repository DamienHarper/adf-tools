<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Node\Block;

use DH\Adf\Node\Block\OrderedList;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[Small]
final class OrderedListTest extends TestCase
{
    public function testEmptyBulletListWithoutOrder(): void
    {
        $doc = json_encode(new OrderedList());

        $this->assertJsonStringEqualsJsonString($doc, json_encode([
            'type' => 'orderedList',
            'content' => [],
        ]));
    }

    public function testEmptyBulletListWithOrder(): void
    {
        $doc = json_encode(new OrderedList(1));

        $this->assertJsonStringEqualsJsonString($doc, json_encode([
            'type' => 'orderedList',
            'content' => [],
            'attrs' => [
                'order' => 1,
            ],
        ]));
    }
}
