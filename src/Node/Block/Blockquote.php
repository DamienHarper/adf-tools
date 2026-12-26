<?php

declare(strict_types=1);

namespace DH\Adf\Node\Block;

use DH\Adf\Builder\BulletListBuilder;
use DH\Adf\Builder\CodeblockBuilder;
use DH\Adf\Builder\ExtensionBuilder;
use DH\Adf\Builder\MediaGroupBuilder;
use DH\Adf\Builder\MediaSingleBuilder;
use DH\Adf\Builder\OrderedListBuilder;
use DH\Adf\Builder\ParagraphBuilder;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Inline\Extension;
use JsonSerializable;

/**
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/blockquote
 */
class Blockquote extends BlockNode implements JsonSerializable
{
    use BulletListBuilder;
    use CodeblockBuilder;
    use ExtensionBuilder;
    use MediaGroupBuilder;
    use MediaSingleBuilder;
    use OrderedListBuilder;
    use ParagraphBuilder;

    protected string $type = 'blockquote';
    protected array $allowedContentTypes = [
        BulletList::class,
        CodeBlock::class,
        Extension::class,
        MediaGroup::class,
        MediaSingle::class,
        OrderedList::class,
        Paragraph::class,
    ];
}
