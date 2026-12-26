<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Node\Inline;

use DH\Adf\Node\Inline\Status;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[Small]
final class StatusTest extends TestCase
{
    public function testInvalidArgument(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Status('text', 'invalid_color')->toJson();
    }
}
