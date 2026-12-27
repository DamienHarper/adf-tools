<?php

declare(strict_types=1);

namespace DH\Adf\Node\Block;

use DH\Adf\Builder\MediaBuilder;
use DH\Adf\Node\Attributes;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Child\Media;
use DH\Adf\Node\Node;

/**
 * Group of media.
 *
 * @template-covariant TParent of Node = Node
 *
 * @extends BlockNode<TParent>
 *
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/mediaGroup
 */
final class MediaGroup extends BlockNode
{
    use MediaBuilder;

    public const string TYPE = 'mediaGroup';

    protected const array ALLOWED_CONTENT = [
        Media::class,
    ];

    protected const bool HAS_LOCAL_ID = false;

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self();
    }
}
