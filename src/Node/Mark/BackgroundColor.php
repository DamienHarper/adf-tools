<?php

declare(strict_types=1);

namespace DH\Adf\Node\Mark;

use DH\Adf\Node\Attributes;
use DH\Adf\Node\MarkNode;

/**
 * Highlighted text.
 *
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/marks/backgroundColor
 */
final class BackgroundColor extends MarkNode
{
    public const string TYPE = 'backgroundColor';

    /**
     * @param string $color Color, such as `#fedec8`
     */
    public function __construct(
        private readonly string $color,
    ) {}

    public function getColor(): string
    {
        return $this->color;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'color' => $this->color,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self($attributes->requiredString('color'));
    }
}
