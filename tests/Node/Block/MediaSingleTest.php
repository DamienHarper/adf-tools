<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Node\Block;

use DH\Adf\Enum\MediaLayout;
use DH\Adf\Node\Block\MediaSingle;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[Small]
final class MediaSingleTest extends TestCase
{
    public function testInvalidPanelType(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new MediaSingle('wow')->toJson();
    }

    public function testEmptyMediaSingle(): void
    {
        $doc = json_encode(new MediaSingle(MediaLayout::WrapLeft));

        $this->assertJsonStringEqualsJsonString($doc, json_encode([
            'type' => 'mediaSingle',
            'content' => [],
            'attrs' => [
                'layout' => 'wrap-left',
            ],
        ]));
    }

    public function testEmptyMediaSingleWithWidth(): void
    {
        $doc = json_encode(new MediaSingle(MediaLayout::WrapLeft, 80));

        $this->assertJsonStringEqualsJsonString($doc, json_encode([
            'type' => 'mediaSingle',
            'content' => [],
            'attrs' => [
                'layout' => 'wrap-left',
                'width' => 80,
            ],
        ]));
    }

    public function testWidthWithFloatValue(): void
    {
        $json = [
            'type' => 'mediaSingle',
            'content' => [],
            'attrs' => [
                'layout' => 'wrap-left',
                'width' => 80.5,
            ],
        ];

        $doc = MediaSingle::load($json);
        $this->assertInstanceOf(MediaSingle::class, $doc);
    }
}
