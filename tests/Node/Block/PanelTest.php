<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Node\Block;

use DH\Adf\Enum\PanelType;
use DH\Adf\Node\Block\Panel;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[Small]
final class PanelTest extends TestCase
{
    public function testInvalidPanelType(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Panel('wow')->toJson();
    }

    public function testEmptyPanel(): void
    {
        $doc = new Panel(PanelType::Info)->toJson();

        $this->assertJsonStringEqualsJsonString($doc, json_encode([
            'type' => 'panel',
            'attrs' => [
                'panelType' => 'info',
            ],
            'content' => [],
        ]));
    }

    public function testPanelWithText(): void
    {
        $doc = new Panel(PanelType::Info)
            ->paragraph()
            ->text('Here is a panel with some text.')
            ->end()
            ->toJSON()
        ;

        $this->assertJsonStringEqualsJsonString($doc, json_encode([
            'type' => 'panel',
            'attrs' => [
                'panelType' => 'info',
            ],
            'content' => [
                [
                    'type' => 'paragraph',
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => 'Here is a panel with some text.',
                        ],
                    ],
                ],
            ],
        ]));
    }

    public function testPanelWithEmoji(): void
    {
        $doc = new Panel(PanelType::Info)
            ->paragraph()
            ->emoji('smile', '123', 'text')
            ->end()
            ->toJSON()
        ;

        $this->assertJsonStringEqualsJsonString($doc, json_encode([
            'type' => 'panel',
            'attrs' => [
                'panelType' => 'info',
            ],
            'content' => [
                [
                    'type' => 'paragraph',
                    'content' => [
                        [
                            'type' => 'emoji',
                            'attrs' => [
                                'shortName' => ':smile:',
                                'id' => '123',
                                'text' => 'text',
                            ],
                        ],
                    ],
                ],
            ],
        ]));
    }
}
