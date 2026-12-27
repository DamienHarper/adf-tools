<?php

declare(strict_types=1);

namespace DH\Adf\Node\Child;

use DH\Adf\Builder\InlineNodeBuilder;
use DH\Adf\Node\Attributes;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\InlineNode;
use DH\Adf\Node\Node;

/**
 * Decision.
 *
 * @template-covariant TParent of Node = Node
 *
 * @extends BlockNode<TParent>
 */
final class DecisionItem extends BlockNode
{
    use InlineNodeBuilder;

    public const string TYPE = 'decisionItem';

    protected const array ALLOWED_CONTENT = [
        InlineNode::class,
    ];

    protected const bool REQUIRES_LOCAL_ID = true;

    /**
     * @param string      $state   State of the decision
     * @param null|string $localId Identifier of the node in the document
     */
    public function __construct(
        private readonly string $state = 'DECIDED',
        ?string $localId = null,
    ) {
        $this->setLocalId($localId);
    }

    public function getState(): string
    {
        return $this->state;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'state' => $this->state,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self($attributes->requiredString('state'));
    }
}
