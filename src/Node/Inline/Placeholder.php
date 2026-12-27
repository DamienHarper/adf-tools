<?php

declare(strict_types=1);

namespace DH\Adf\Node\Inline;

use DH\Adf\Node\Attributes;
use DH\Adf\Node\InlineNode;

/**
 * Hint shown in the editor until a text replaces it.
 */
final class Placeholder extends InlineNode
{
    public const string TYPE = 'placeholder';

    /**
     * @param string $text Hint
     */
    public function __construct(
        private readonly string $text,
    ) {}

    public function getText(): string
    {
        return $this->text;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'text' => $this->text,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self($attributes->requiredString('text'));
    }
}
