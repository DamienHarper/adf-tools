<?php

declare(strict_types=1);

namespace DH\Adf\Node\Block;

use DH\Adf\Builder\AlignmentBuilder;
use DH\Adf\Builder\InlineNodeBuilder;
use DH\Adf\Node\Attributes;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\InlineNode;
use DH\Adf\Node\Mark\Alignment;
use DH\Adf\Node\Mark\FontSize;
use DH\Adf\Node\Mark\Indentation;
use DH\Adf\Node\Node;

/**
 * Paragraph.
 *
 * @template-covariant TParent of Node = Node
 *
 * @extends BlockNode<TParent>
 *
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/paragraph
 */
final class Paragraph extends BlockNode
{
    use AlignmentBuilder;
    use InlineNodeBuilder;

    public const string TYPE = 'paragraph';

    protected const array ALLOWED_CONTENT = [
        InlineNode::class,
    ];

    protected const array ALLOWED_MARKS = [
        Alignment::class,
        FontSize::class,
        Indentation::class,
    ];

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self();
    }
}
