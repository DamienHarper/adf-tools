<?php

declare(strict_types=1);

namespace DH\Adf\Node\Block;

use DH\Adf\Builder\DecisionItemBuilder;
use DH\Adf\Node\Attributes;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Child\DecisionItem;
use DH\Adf\Node\Node;

/**
 * List of decisions.
 *
 * @template-covariant TParent of Node = Node
 *
 * @extends BlockNode<TParent>
 */
final class DecisionList extends BlockNode
{
    use DecisionItemBuilder;

    public const string TYPE = 'decisionList';

    protected const array ALLOWED_CONTENT = [
        DecisionItem::class,
    ];

    protected const bool REQUIRES_LOCAL_ID = true;

    /**
     * @param null|string $localId Identifier of the node in the document
     */
    public function __construct(
        ?string $localId = null,
    ) {
        $this->setLocalId($localId);
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self();
    }
}
