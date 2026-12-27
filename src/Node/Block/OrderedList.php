<?php

declare(strict_types=1);

namespace DH\Adf\Node\Block;

use DH\Adf\Builder\ListItemBuilder;
use DH\Adf\Node\Attributes;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Child\ListItem;
use DH\Adf\Node\Node;

/**
 * Numbered list.
 *
 * @template-covariant TParent of Node = Node
 *
 * @extends BlockNode<TParent>
 *
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/orderedList
 */
final class OrderedList extends BlockNode
{
    use ListItemBuilder;

    public const string TYPE = 'orderedList';

    protected const array ALLOWED_CONTENT = [
        ListItem::class,
    ];

    /**
     * @param null|int $order Number of the first item
     */
    public function __construct(
        private readonly ?int $order = null,
    ) {
        if (null !== $order && $order < 0) {
            throw new \InvalidArgumentException(\sprintf('Invalid order %d for "orderedList": it cannot be negative.', $order));
        }
    }

    public function getOrder(): ?int
    {
        return $this->order;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'order' => $this->order,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self($attributes->int('order'));
    }
}
