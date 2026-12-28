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

    #[\Override]
    public function __clone()
    {
        parent::__clone();

        $this->setContent(array_map(static fn (Node $node): Node => clone $node, $this->content));
    }

    /**
     * @return list<Node>
     */
    public function getContent(): array
    {
        return $this->content;
    }

    /**
     * Tells whether the ADF schema allows a node in the content of this one. An unknown node, which comes from a
     * loaded document, can go anywhere.
     */
    public function accepts(Node $node): bool
    {
        return $node instanceof UnknownNode || array_any(static::ALLOWED_CONTENT, static fn (string $class): bool => $node instanceof $class);
    }

    /**
     * Adds nodes to the content.
     *
     * @throws \InvalidArgumentException when the ADF schema does not allow a node in this one
     */
    public function append(Node ...$nodes): static
    {
        foreach ($nodes as $node) {
            $this->check($node);
            $this->add($node);
        }

        return $this;
    }

    /**
     * Goes through all the nodes inside this one, in the order of the document: each node comes before its content.
     *
     * @return \Generator<int, Node>
     */
    public function walk(): \Generator
    {
        foreach ($this->content as $node) {
            yield $node;

            if ($node instanceof self) {
                // not "yield from", which would repeat the keys
                foreach ($node->walk() as $descendant) {
                    yield $descendant;
                }
            }
        }
    }

    /**
     * Returns the nodes of a class inside this one, whatever their depth, in the order of the document.
     *
     * @template T of Node
     *
     * @param class-string<T>        $class  Class of the nodes; an abstract one, such as `InlineNode`, is fine
     * @param null|\Closure(T): bool $filter Tells whether a node is kept
     *
     * @return list<T>
     */
    public function find(string $class, ?\Closure $filter = null): array
    {
        self::checkClass($class);
        $nodes = [];

        foreach ($this->walk() as $node) {
            if ($node instanceof $class && (!$filter instanceof \Closure || $filter($node))) {
                $nodes[] = $node;
            }
        }

        return $nodes;
    }

    /**
     * Returns the first node of a class inside this one, or null when there is none.
     *
     * @template T of Node
     *
     * @param class-string<T>        $class  Class of the node
     * @param null|\Closure(T): bool $filter Tells whether a node is the one
     *
     * @return null|T
     */
    public function findFirst(string $class, ?\Closure $filter = null): ?Node
    {
        self::checkClass($class);

        foreach ($this->walk() as $node) {
            if ($node instanceof $class && (!$filter instanceof \Closure || $filter($node))) {
                return $node;
            }
        }

        return null;
    }

    /**
     * Replaces a node inside this one, whatever its depth, by any number of nodes. The replaced node can be one of them, or
     * be inside one of them.
     *
     * @throws \InvalidArgumentException when the node is not inside this one, or when the ADF schema does not allow a
     *                                   replacement at its place
     */
    public function replace(Node $node, Node ...$replacements): static
    {
        // looked for from here: the parent of the node is already another one when a replacement contains it
        foreach ([$this, ...$this->find(self::class)] as $parent) {
            $index = array_search($node, $parent->content, true);

            if (false !== $index) {
                $parent->setContent([
                    ...\array_slice($parent->content, 0, $index),
                    ...$parent->checkReplacements($node, array_values($replacements)),
                    ...\array_slice($parent->content, $index + 1),
                ]);

                return $this;
            }
        }

        throw new \InvalidArgumentException(\sprintf('The "%s" node is not inside this "%s" node.', $node->getType(), $this->getType()));
    }

    /**
     * Removes a node inside this one, whatever its depth.
     *
     * @throws \InvalidArgumentException when the node is not inside this one
     */
    public function remove(Node $node): static
    {
        return $this->replace($node);
    }

    /**
     * Replaces the nodes of a class inside this one, whatever their depth, by what a function returns for each of them:
     * a node (the same one to keep it) or a list of nodes, empty to remove it. The nodes inside a node are replaced before it,
     * and the replacements are not replaced again.
     *
     * The node is changed: clone it before to keep the original.
     *
     * @template T of Node
     *
     * @param class-string<T>                $class
     * @param \Closure(T): (list<Node>|Node) $transformer
     *
     * @throws \InvalidArgumentException when the ADF schema does not allow a replacement at the place of the node
     */
    public function transform(string $class, \Closure $transformer): static
    {
        self::checkClass($class);
        $content = [];

        foreach ($this->content as $node) {
            if ($node instanceof self) {
                $node->transform($class, $transformer);
            }

            if (!$node instanceof $class) {
                $content[] = $node;

                continue;
            }

            $replacements = $transformer($node);
            array_push($content, ...$this->checkReplacements($node, $replacements instanceof Node ? [$replacements] : $replacements));
        }

        $this->setContent($content);

        return $this;
    }

    /**
     * Returns a copy of the node with another content, which is not checked.
     *
     * @param list<Node> $content
     *
     * @internal
     */
    public function withContent(array $content): static
    {
        // the current content is not copied for nothing
        $current = $this->content;
        $this->content = [];
        $copy = clone $this;
        $this->content = $current;
        $copy->setContent($content);

        return $copy;
    }

    #[\Override]
    public function withAttributes(array $attributes): static
    {
        $copy = parent::withAttributes($attributes);
        $copy->setContent(array_map(static fn (Node $node): Node => clone $node, $this->content));

        return $copy;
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

    /**
     * Sets the content without checking it.
     *
     * @param list<Node> $content
     */
    private function setContent(array $content): void
    {
        $this->content = [];

        foreach ($content as $node) {
            $this->add($node);
        }
    }

    /**
     * @param list<Node> $replacements
     *
     * @return list<Node>
     */
    private function checkReplacements(Node $node, array $replacements): array
    {
        foreach ($replacements as $replacement) {
            // a loaded node stays where it was, even where the schema does not allow it
            if ($replacement !== $node) {
                $this->check($replacement);
            }
        }

        return $replacements;
    }

    private function check(Node $node): void
    {
        if (!$this->accepts($node)) {
            throw new \InvalidArgumentException(\sprintf('Invalid content type "%s" for node "%s".', $node->getType(), $this->getType()));
        }
    }

    private static function checkClass(string $class): void
    {
        if (!is_a($class, Node::class, true)) {
            throw new \InvalidArgumentException(\sprintf('"%s" is not a class of nodes.', $class));
        }
    }

    private function add(Node $node): void
    {
        $node->setParent($this);
        $this->content[] = $node;
    }
}
