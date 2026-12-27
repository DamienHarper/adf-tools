<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Node\Child\DecisionItem;
use DH\Adf\Node\Node;

trait DecisionItemBuilder
{
    /**
     * Adds a decision.
     *
     * @param string      $state   State of the decision
     * @param null|string $localId Identifier of the node in the document
     *
     * @return DecisionItem<static>
     */
    public function item(string $state = 'DECIDED', ?string $localId = null): DecisionItem
    {
        /** @var DecisionItem<static> $node */
        $node = new DecisionItem($state, $localId);
        $this->append($node);

        return $node;
    }

    abstract public function append(Node ...$nodes): static;
}
