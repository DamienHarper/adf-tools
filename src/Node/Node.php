<?php

declare(strict_types=1);

namespace DH\Adf\Node;

use DH\Adf\Diff\ChangeMark;

/**
 * Node of a document.
 *
 * @template-covariant TParent of Node = Node
 *
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/structure/
 */
abstract class Node extends Element
{
    /**
     * Marks the ADF schema allows on the node.
     *
     * @var list<class-string<MarkNode>>
     */
    protected const array ALLOWED_MARKS = [];

    protected const bool HAS_LOCAL_ID = true;

    /**
     * Whether the ADF schema requires a local ID, which can be empty.
     */
    protected const bool REQUIRES_LOCAL_ID = false;

    /** @var null|TParent */
    private ?self $parent = null;

    private ?string $localId = null;

    /** @var list<MarkNode> */
    private array $marks = [];

    /**
     * Copies the node, which has no parent, and its content.
     */
    public function __clone()
    {
        $this->parent = null;
    }

    /**
     * Returns the node this one was added to.
     *
     * @return null|TParent
     */
    public function getParent(): ?self
    {
        return $this->parent;
    }

    /**
     * Returns the node this one was added to, to go on with its content.
     *
     * @return TParent
     */
    public function end(): self
    {
        return $this->parent ?? throw new \LogicException(\sprintf('This "%s" node has no parent.', $this->getType()));
    }

    /**
     * Returns the identifier of the node in the document.
     */
    public function getLocalId(): ?string
    {
        return $this->localId;
    }

    public function setLocalId(?string $localId): static
    {
        if (null !== $localId && !static::HAS_LOCAL_ID) {
            throw new \InvalidArgumentException(\sprintf('A "%s" node has no local ID.', $this->getType()));
        }

        $this->localId = $localId;

        return $this;
    }

    /**
     * @return list<MarkNode>
     */
    public function getMarks(): array
    {
        return $this->marks;
    }

    /**
     * Adds marks to the node. An unknown mark, which comes from a loaded document, can go anywhere.
     *
     * @throws \InvalidArgumentException when the ADF schema does not allow a mark on the node
     */
    public function mark(MarkNode ...$marks): static
    {
        foreach ($marks as $mark) {
            $this->checkMark($mark);
            $this->marks[] = $mark;
        }

        return $this;
    }

    /**
     * Returns the first mark of a class, or null when the node does not have it.
     *
     * @template T of MarkNode
     *
     * @param class-string<T> $class
     *
     * @return null|T
     */
    public function getMark(string $class): ?MarkNode
    {
        return array_find($this->marks, static fn (MarkNode $mark): bool => $mark instanceof $class);
    }

    /**
     * Removes the marks of the given classes.
     *
     * @param class-string<MarkNode> ...$classes
     */
    public function unmark(string ...$classes): static
    {
        $this->marks = array_values(array_filter($this->marks, static fn (MarkNode $mark): bool => !array_any($classes, static fn (string $class): bool => $mark instanceof $class)));

        return $this;
    }

    /**
     * Replaces the marks of a class by what a function returns for each of them: a mark (the same one to keep it) or a list
     * of marks, empty to remove it.
     *
     * @template T of MarkNode
     *
     * @param class-string<T>                        $class
     * @param \Closure(T): (list<MarkNode>|MarkNode) $transformer
     *
     * @throws \InvalidArgumentException when the ADF schema does not allow a mark on the node
     */
    public function transformMarks(string $class, \Closure $transformer): static
    {
        $marks = [];

        foreach ($this->marks as $mark) {
            $replacements = $mark instanceof $class ? $transformer($mark) : $mark;

            foreach ($replacements instanceof MarkNode ? [$replacements] : $replacements as $replacement) {
                // a loaded mark stays, even where the schema does not allow it
                if ($replacement !== $mark) {
                    $this->checkMark($replacement);
                }

                $marks[] = $replacement;
            }
        }

        $this->marks = $marks;

        return $this;
    }

    #[\Override]
    public function withAttributes(array $attributes): static
    {
        $copy = parent::withAttributes($attributes);
        $copy->marks = $this->marks;

        return $copy;
    }

    #[\Override]
    public function getAttributes(): array
    {
        $localId = $this->localId ?? (static::REQUIRES_LOCAL_ID ? '' : null);

        return parent::getAttributes() + (null === $localId ? [] : ['localId' => $localId]);
    }

    #[\Override]
    public function jsonSerialize(): array
    {
        return parent::jsonSerialize() + ([] === $this->marks ? [] : ['marks' => $this->marks]);
    }

    #[\Override]
    protected static function hydrate(array $data, bool $strict): static
    {
        $attributes = self::arrayOf($data, 'attrs');
        $localId = static::HAS_LOCAL_ID ? new Attributes(static::TYPE, $attributes)->string('localId') : null;

        if (static::HAS_LOCAL_ID) {
            unset($attributes['localId']);
        }

        $node = parent::hydrate(['attrs' => $attributes] + $data, $strict);
        $node->localId = $localId;
        $node->loadMarks($data, $strict);

        return $node;
    }

    /**
     * Loads any node, whatever its type.
     *
     * @param array<array-key, mixed> $data
     */
    protected static function loadNode(array $data, bool $strict): self
    {
        $type = self::typeOf($data);
        $class = Schema::NODES[$type] ?? null;

        if ($strict) {
            return null === $class ? throw new \InvalidArgumentException(\sprintf('Unknown node type "%s".', $type)) : $class::load($data, true);
        }

        try {
            return null === $class ? UnknownNode::load($data) : $class::load($data);
        } catch (\InvalidArgumentException) {
            return UnknownNode::load($data);
        }
    }

    /**
     * @param array<array-key, mixed> $data
     */
    protected function loadMarks(array $data, bool $strict): void
    {
        foreach (self::listOf($data, 'marks') as $markData) {
            $mark = MarkNode::loadMark($markData, $strict);

            if ($strict) {
                $this->mark($mark);
            } else {
                $this->marks[] = $mark;
            }
        }
    }

    protected function setParent(self $parent): void
    {
        // the builders tell the type of the parent
        $this->parent = $parent; // @phpstan-ignore assign.propertyType
    }

    private function checkMark(MarkNode $mark): void
    {
        if (!$mark instanceof UnknownMark && !$mark instanceof ChangeMark && !\in_array($mark::class, static::ALLOWED_MARKS, true)) {
            throw new \InvalidArgumentException(\sprintf('Invalid mark "%s" for node "%s".', $mark->getType(), $this->getType()));
        }
    }
}
