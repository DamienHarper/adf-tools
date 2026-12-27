<?php

declare(strict_types=1);

namespace DH\Adf\Node\Mark;

use DH\Adf\Node\Attributes;
use DH\Adf\Node\MarkNode;

/**
 * Size of the text of a paragraph.
 */
final class FontSize extends MarkNode
{
    public const string TYPE = 'fontSize';

    /**
     * @param string $fontSize Size: `small`
     */
    public function __construct(
        private readonly string $fontSize = 'small',
    ) {}

    public function getFontSize(): string
    {
        return $this->fontSize;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'fontSize' => $this->fontSize,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self($attributes->requiredString('fontSize'));
    }
}
