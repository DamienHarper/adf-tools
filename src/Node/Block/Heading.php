<?php

declare(strict_types=1);

namespace DH\Adf\Node\Block;

use DH\Adf\Builder\AlignmentBuilder;
use DH\Adf\Builder\InlineNodeBuilder;
use DH\Adf\Node\Attributes;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\InlineNode;
use DH\Adf\Node\Mark\Alignment;
use DH\Adf\Node\Mark\Indentation;
use DH\Adf\Node\Node;

/**
 * Heading.
 *
 * @template-covariant TParent of Node = Node
 *
 * @extends BlockNode<TParent>
 *
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/heading
 */
final class Heading extends BlockNode
{
    use AlignmentBuilder;
    use InlineNodeBuilder;

    public const string TYPE = 'heading';

    protected const array ALLOWED_CONTENT = [
        InlineNode::class,
    ];

    protected const array ALLOWED_MARKS = [
        Alignment::class,
        Indentation::class,
    ];

    /**
     * @param int $level Level, from 1 to 6
     */
    public function __construct(
        private readonly int $level,
    ) {
        if ($level < 1 || $level > 6) {
            throw new \InvalidArgumentException(\sprintf('Invalid level %d for "heading": it goes from 1 to 6.', $level));
        }
    }

    public function getLevel(): int
    {
        return $this->level;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'level' => $this->level,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self($attributes->requiredInt('level'));
    }
}
