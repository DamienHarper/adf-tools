<?php

declare(strict_types=1);

namespace DH\Adf\Importer;

use DH\Adf\Enum\Alignment;
use DH\Adf\Node\Mark\Annotation;
use DH\Adf\Node\Mark\Code;
use DH\Adf\Node\Mark\Link;
use DH\Adf\Node\MarkNode;

/**
 * What an element gives to its content.
 *
 * @internal
 */
final readonly class Context
{
    /**
     * @param list<MarkNode> $marks from the innermost to the outermost
     * @param int            $depth number of lists around
     */
    public function __construct(
        public array $marks = [],
        public ?Alignment $alignment = null,
        public int $depth = 0,
    ) {}

    /**
     * Adds a mark, which replaces the one of the same type.
     */
    public function with(MarkNode $mark): self
    {
        return new self([$mark, ...$this->without($mark::class)->marks], $this->alignment, $this->depth);
    }

    /**
     * @param class-string<MarkNode> $class
     */
    public function without(string $class): self
    {
        return new self(array_values(array_filter($this->marks, static fn (MarkNode $mark): bool => !$mark instanceof $class)), $this->alignment, $this->depth);
    }

    /**
     * @param class-string<MarkNode> $class
     */
    public function has(string $class): bool
    {
        return array_any($this->marks, static fn (MarkNode $mark): bool => $mark instanceof $class);
    }

    public function align(?Alignment $alignment): self
    {
        return new self($this->marks, $alignment, $this->depth);
    }

    public function inList(): self
    {
        return new self($this->marks, null, $this->depth + 1);
    }

    /**
     * Returns the marks of a text: a code only allows a few other ones.
     *
     * @return list<MarkNode>
     */
    public function getTextMarks(): array
    {
        if (!$this->has(Code::class)) {
            return $this->marks;
        }

        return array_values(array_filter($this->marks, static fn (MarkNode $mark): bool => $mark instanceof Code || $mark instanceof Link || $mark instanceof Annotation));
    }
}
