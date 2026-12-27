<?php

declare(strict_types=1);

namespace DH\Adf\Node\Mark;

use DH\Adf\Enum\BreakoutMode;
use DH\Adf\Node\Attributes;
use DH\Adf\Node\MarkNode;

/**
 * Block that goes beyond the width of the text.
 */
final class Breakout extends MarkNode
{
    public const string TYPE = 'breakout';

    private readonly BreakoutMode $mode;

    /**
     * @param BreakoutMode|string $mode  Width of the block
     * @param null|float|int      $width Width of the block, in pixels
     */
    public function __construct(
        BreakoutMode|string $mode,
        private readonly float|int|null $width = null,
    ) {
        $this->mode = self::toEnum(BreakoutMode::class, $mode);
    }

    public function getMode(): BreakoutMode
    {
        return $this->mode;
    }

    public function getWidth(): float|int|null
    {
        return $this->width;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'mode' => $this->mode,
            'width' => $this->width,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self($attributes->requiredString('mode'), $attributes->number('width'));
    }
}
