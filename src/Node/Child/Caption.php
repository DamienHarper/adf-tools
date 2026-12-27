<?php

declare(strict_types=1);

namespace DH\Adf\Node\Child;

use DH\Adf\Builder\CaptionContentBuilder;
use DH\Adf\Node\Attributes;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Inline\Date;
use DH\Adf\Node\Inline\Emoji;
use DH\Adf\Node\Inline\Hardbreak;
use DH\Adf\Node\Inline\InlineCard;
use DH\Adf\Node\Inline\Mention;
use DH\Adf\Node\Inline\Placeholder;
use DH\Adf\Node\Inline\Status;
use DH\Adf\Node\Inline\Text;
use DH\Adf\Node\Node;

/**
 * Caption of a single media.
 *
 * @template-covariant TParent of Node = Node
 *
 * @extends BlockNode<TParent>
 */
final class Caption extends BlockNode
{
    use CaptionContentBuilder;

    public const string TYPE = 'caption';

    protected const array ALLOWED_CONTENT = [
        Date::class,
        Emoji::class,
        Hardbreak::class,
        InlineCard::class,
        Mention::class,
        Placeholder::class,
        Status::class,
        Text::class,
    ];

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self();
    }
}
