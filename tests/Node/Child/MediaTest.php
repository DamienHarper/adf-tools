<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Node\Child;

use DH\Adf\Enum\MediaType;
use DH\Adf\Node\Child\Media;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[Small]
final class MediaTest extends TestCase
{
    public function testInvalidArgument(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Media('6e7c7f2c-dd7a-499c-bceb-6f32bfbf30b5', 'wow', 'my project files')->toJson();
    }

    public function testMedia(): void
    {
        $block = new Media('6e7c7f2c-dd7a-499c-bceb-6f32bfbf30b5', MediaType::File, 'my project files', 100, 200, 'myOccurrenceKey');
        $doc = $block->toJson();

        $this->assertJsonStringEqualsJsonString($doc, json_encode([
            'type' => 'media',
            'attrs' => [
                'id' => '6e7c7f2c-dd7a-499c-bceb-6f32bfbf30b5',
                'type' => 'file',
                'collection' => 'my project files',
                'width' => 100,
                'height' => 200,
                'occurrenceKey' => 'myOccurrenceKey',
            ],
        ]));
    }
}
