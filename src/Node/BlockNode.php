<?php

declare(strict_types=1);

namespace DH\Adf\Node;

/**
 * Node with a content.
 *
 * @template-covariant TParent of Node = Node
 *
 * @extends Node<TParent>
 */
abstract class BlockNode extends Node
{
    /**
     * Nodes the ADF schema allows in the content.
     *
     * @var list<class-string<Node>>
     */
    protected const array ALLOWED_CONTENT = [];

    /** @var list<Node> */
    private array $content = [];

    /**
     * @return list<Node>
     */
    public function getContent(): array
    {
        return $this->content;
    }

    /**
     * Tells whether the ADF schema allows a node in the content of this one.
     */
    public function accepts(Node $node): bool
    {
        return array_any(static::ALLOWED_CONTENT, static fn (string $class): bool => $node instanceof $class);
    }

    /**
     * Adds nodes to the content.
     *
     * @throws \InvalidArgumentException when the ADF schema does not allow a node in this one
     */
    public function append(Node ...$nodes): static
    {
        foreach ($nodes as $node) {
            if (!$this->accepts($node)) {
                throw new \InvalidArgumentException(\sprintf('Invalid content type "%s" for node "%s".', $node->getType(), $this->getType()));
            }

            $this->add($node);
        }

        return $this;
    }

    #[\Override]
    public function jsonSerialize(): array
    {
        return parent::jsonSerialize() + ['content' => $this->content];
    }

    #[\Override]
    protected static function hydrate(array $data, bool $strict): static
    {
        $node = parent::hydrate($data, $strict);

        foreach (self::listOf($data, 'content') as $childData) {
            $child = self::loadNode($childData, $strict);

            if ($strict) {
                $node->append($child);
            } else {
                $node->add($child);
            }
        }

        return $node;
    }

    private function add(Node $node): void
    {
        $node->setParent($this);
        $this->content[] = $node;
    }
}
