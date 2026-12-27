<?php

declare(strict_types=1);

namespace DH\Adf\Node\Block;

use DH\Adf\Builder\BulletListBuilder;
use DH\Adf\Builder\CodeBlockBuilder;
use DH\Adf\Builder\ExtensionBuilder;
use DH\Adf\Builder\MediaGroupBuilder;
use DH\Adf\Builder\MediaSingleBuilder;
use DH\Adf\Builder\OrderedListBuilder;
use DH\Adf\Builder\ParagraphBuilder;
use DH\Adf\Node\Attributes;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Node;

/**
 * Quote.
 *
 * @template-covariant TParent of Node = Node
 *
 * @extends BlockNode<TParent>
 *
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/blockquote
 */
final class Blockquote extends BlockNode
{
    use BulletListBuilder;
    use CodeBlockBuilder;
    use ExtensionBuilder;
    use MediaGroupBuilder;
    use MediaSingleBuilder;
    use OrderedListBuilder;
    use ParagraphBuilder;

    public const string TYPE = 'blockquote';

    protected const array ALLOWED_CONTENT = [
        BulletList::class,
        CodeBlock::class,
        Extension::class,
        MediaGroup::class,
        MediaSingle::class,
        OrderedList::class,
        Paragraph::class,
    ];

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self();
    }
}
