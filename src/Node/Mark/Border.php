<?php

declare(strict_types=1);

namespace DH\Adf\Node\Mark;

use DH\Adf\Node\Attributes;
use DH\Adf\Node\MarkNode;

/**
 * Border of a media.
 *
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/marks/border
 */
final class Border extends MarkNode
{
    public const string TYPE = 'border';

    /**
     * @param int    $size  Width of the border, from 1 to 3
     * @param string $color Color, such as `#091e4224`
     */
    public function __construct(
        private readonly int $size,
        private readonly string $color,
    ) {
        if ($size < 1 || $size > 3) {
            throw new \InvalidArgumentException(\sprintf('Invalid size %d for "border": it goes from 1 to 3.', $size));
        }
    }

    public function getSize(): int
    {
        return $this->size;
    }

    public function getColor(): string
    {
        return $this->color;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'size' => $this->size,
            'color' => $this->color,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self($attributes->requiredInt('size'), $attributes->requiredString('color'));
    }
}
