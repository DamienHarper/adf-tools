<?php

declare(strict_types=1);

namespace DH\Adf\Node\Mark;

use DH\Adf\Enum\Alignment as AlignmentValue;
use DH\Adf\Node\Attributes;
use DH\Adf\Node\MarkNode;

/**
 * Alignment of a paragraph or of a heading.
 */
final class Alignment extends MarkNode
{
    public const string TYPE = 'alignment';

    private readonly AlignmentValue $align;

    /**
     * @param AlignmentValue|string $align Alignment
     */
    public function __construct(
        AlignmentValue|string $align,
    ) {
        $this->align = self::toEnum(AlignmentValue::class, $align);
    }

    public function getAlign(): AlignmentValue
    {
        return $this->align;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'align' => $this->align,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self($attributes->requiredString('align'));
    }
}
