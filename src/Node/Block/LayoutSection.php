<?php

declare(strict_types=1);

namespace DH\Adf\Node\Block;

use DH\Adf\Builder\LayoutColumnBuilder;
use DH\Adf\Node\Attributes;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Child\LayoutColumn;
use DH\Adf\Node\Mark\Breakout;
use DH\Adf\Node\Node;

/**
 * Section divided into columns.
 *
 * @template-covariant TParent of Node = Node
 *
 * @extends BlockNode<TParent>
 */
final class LayoutSection extends BlockNode
{
    use LayoutColumnBuilder;

    public const string TYPE = 'layoutSection';

    protected const array ALLOWED_CONTENT = [
        LayoutColumn::class,
    ];

    protected const array ALLOWED_MARKS = [
        Breakout::class,
    ];

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self();
    }
}
