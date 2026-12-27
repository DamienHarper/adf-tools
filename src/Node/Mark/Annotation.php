<?php

declare(strict_types=1);

namespace DH\Adf\Node\Mark;

use DH\Adf\Node\Attributes;
use DH\Adf\Node\MarkNode;

/**
 * Inline comment.
 */
final class Annotation extends MarkNode
{
    public const string TYPE = 'annotation';

    /**
     * @param string $id             Identifier of the comment
     * @param string $annotationType Type of the annotation
     */
    public function __construct(
        private readonly string $id,
        private readonly string $annotationType = 'inlineComment',
    ) {}

    public function getId(): string
    {
        return $this->id;
    }

    public function getAnnotationType(): string
    {
        return $this->annotationType;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'id' => $this->id,
            'annotationType' => $this->annotationType,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self($attributes->requiredString('id'), $attributes->requiredString('annotationType'));
    }
}
