<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Node\Inline;

use DH\Adf\Node\Block\Paragraph;
use DH\Adf\Node\Inline\InlineCard;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[Small]
final class InlineCardTest extends TestCase
{
    public function testInvalidArgument(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new InlineCard()->toJson();
    }

    public function testInlineCard(): void
    {
        $block = new InlineCard('https://atlassian.com');
        $doc = $block->toJson();

        $this->assertJsonStringEqualsJsonString($doc, json_encode([
            'type' => 'inlineCard',
            'attrs' => [
                'url' => 'https://atlassian.com',
            ],
        ]));
    }

    public function testInlineCardWithData(): void
    {
        $block = new InlineCard(null, 'jsonld');
        $doc = $block->toJson();

        $this->assertJsonStringEqualsJsonString($doc, json_encode([
            'type' => 'inlineCard',
            'attrs' => [
                'data' => 'jsonld',
            ],
        ]));
    }

    public function testBuilder(): void
    {
        $doc = new Paragraph()
            ->text('See ')
            ->inlineCard('https://atlassian.com')
            ->toJson()
        ;

        $this->assertJsonStringEqualsJsonString($doc, json_encode([
            'type' => 'paragraph',
            'content' => [
                ['type' => 'text', 'text' => 'See '],
                ['type' => 'inlineCard', 'attrs' => ['url' => 'https://atlassian.com']],
            ],
        ]));
    }
}
