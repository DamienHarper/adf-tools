<?php

declare(strict_types=1);

namespace DH\Adf\Node\Mark;

use DH\Adf\Node\Attributes;
use DH\Adf\Node\MarkNode;

/**
 * Indentation of a paragraph or of a heading.
 */
final class Indentation extends MarkNode
{
    public const string TYPE = 'indentation';

    /**
     * @param int $level Level, from 1 to 6
     */
    public function __construct(
        private readonly int $level,
    ) {
        if ($level < 1 || $level > 6) {
            throw new \InvalidArgumentException(\sprintf('Invalid level %d for "indentation": it goes from 1 to 6.', $level));
        }
    }

    public function getLevel(): int
    {
        return $this->level;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'level' => $this->level,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self($attributes->requiredInt('level'));
    }
}
