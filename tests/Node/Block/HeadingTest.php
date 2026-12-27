<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Node\Block;

use DH\Adf\Node\Block\Heading;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[Small]
final class HeadingTest extends TestCase
{
    public function testHeadingWithText(): void
    {
        $heading = new Heading(2)->text('heading text');
        $doc = $heading->toJson();

        $this->assertJsonStringEqualsJsonString($doc, json_encode([
            'type' => 'heading',
            'attrs' => [
                'level' => 2,
            ],
            'content' => [
                [
                    'type' => 'text',
                    'text' => 'heading text',
                ],
            ],
        ]));
    }
}
