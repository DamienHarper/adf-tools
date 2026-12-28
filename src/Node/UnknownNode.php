<?php

declare(strict_types=1);

namespace DH\Adf\Node;

/**
 * Loaded node this library does not know, or whose attributes are not valid. It is serialized as it was, with its content.
 *
 * @template-covariant TParent of Node = Node
 *
 * @extends BlockNode<TParent>
 */
final class UnknownNode extends BlockNode
{
    /** What an unknown node can contain is unknown too. */
    protected const array ALLOWED_CONTENT = [
        Node::class,
    ];

    protected const bool HAS_LOCAL_ID = false;

    /** @var array<array-key, mixed> */
    private array $data = [];

    private function __construct() {}

    #[\Override]
    public static function load(array $data, bool $strict = false): static
    {
        $node = self::hydrate($data, $strict);
        $node->data = $data;

        return $node;
    }

    #[\Override]
    public function getType(): string
    {
        return self::typeOf($this->data);
    }

    /**
     * Returns the decoded JSON form of the node.
     *
     * @return array<array-key, mixed>
     */
    public function getData(): array
    {
        return $this->data;
    }

    #[\Override]
    public function jsonSerialize(): array
    {
        $data = $this->data;

        if (isset($data['content']) || [] !== $this->getContent()) {
            $data['content'] = $this->getContent();
        }

        if (isset($data['marks']) || [] !== $this->getMarks()) {
            $data['marks'] = $this->getMarks();
        }

        return $data;
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self();
    }
}
