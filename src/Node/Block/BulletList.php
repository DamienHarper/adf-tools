<?php

declare(strict_types=1);

namespace DH\Adf\Node\Block;

use DH\Adf\Builder\ListItemBuilder;
use DH\Adf\Node\Attributes;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Child\ListItem;
use DH\Adf\Node\Node;

/**
 * Bullet list.
 *
 * @template-covariant TParent of Node = Node
 *
 * @extends BlockNode<TParent>
 *
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/bulletList
 */
final class BulletList extends BlockNode
{
    use ListItemBuilder;

    public const string TYPE = 'bulletList';

    protected const array ALLOWED_CONTENT = [
        ListItem::class,
    ];

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self();
    }
}
