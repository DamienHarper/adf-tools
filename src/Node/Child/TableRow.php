<?php

declare(strict_types=1);

namespace DH\Adf\Node\Child;

use DH\Adf\Builder\TableCellBuilder;
use DH\Adf\Builder\TableHeaderBuilder;
use DH\Adf\Node\Attributes;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Node;

/**
 * Row of a table.
 *
 * @template-covariant TParent of Node = Node
 *
 * @extends BlockNode<TParent>
 *
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/table_row
 */
final class TableRow extends BlockNode
{
    use TableCellBuilder;
    use TableHeaderBuilder;

    public const string TYPE = 'tableRow';

    protected const array ALLOWED_CONTENT = [
        TableCell::class,
        TableHeader::class,
    ];

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self();
    }
}
