<?php

declare(strict_types=1);

namespace DH\Adf\Node\Child;

use DH\Adf\Builder\BulletListBuilder;
use DH\Adf\Builder\CodeBlockBuilder;
use DH\Adf\Builder\ExtensionBuilder;
use DH\Adf\Builder\MediaSingleBuilder;
use DH\Adf\Builder\OrderedListBuilder;
use DH\Adf\Builder\ParagraphBuilder;
use DH\Adf\Builder\TaskListBuilder;
use DH\Adf\Node\Attributes;
use DH\Adf\Node\Block\BulletList;
use DH\Adf\Node\Block\CodeBlock;
use DH\Adf\Node\Block\Extension;
use DH\Adf\Node\Block\MediaSingle;
use DH\Adf\Node\Block\OrderedList;
use DH\Adf\Node\Block\Paragraph;
use DH\Adf\Node\Block\TaskList;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Node;

/**
 * Item of a bullet list or of a numbered list.
 *
 * @template-covariant TParent of Node = Node
 *
 * @extends BlockNode<TParent>
 *
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/listItem
 */
final class ListItem extends BlockNode
{
    use BulletListBuilder;
    use CodeBlockBuilder;
    use ExtensionBuilder;
    use MediaSingleBuilder;
    use OrderedListBuilder;
    use ParagraphBuilder;
    use TaskListBuilder;

    public const string TYPE = 'listItem';

    protected const array ALLOWED_CONTENT = [
        BulletList::class,
        CodeBlock::class,
        Extension::class,
        MediaSingle::class,
        OrderedList::class,
        Paragraph::class,
        TaskList::class,
    ];

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self();
    }
}
