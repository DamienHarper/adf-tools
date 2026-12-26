<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Node\Inline;

use DH\Adf\Node\Inline\Hardbreak;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[Small]
final class HardbreakTest extends TestCase
{
    public function testHardbreak(): void
    {
        $hardbreak = new Hardbreak();
        $doc = $hardbreak->toJson();

        $this->assertJsonStringEqualsJsonString($doc, json_encode([
            'type' => 'hardBreak',
        ]));
    }
}
