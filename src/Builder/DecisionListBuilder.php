<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Node\Block\DecisionList;
use DH\Adf\Node\Node;

trait DecisionListBuilder
{
    /**
     * Adds a list of decisions.
     *
     * @param null|string $localId Identifier of the node in the document
     *
     * @return DecisionList<static>
     */
    public function decisionList(?string $localId = null): DecisionList
    {
        /** @var DecisionList<static> $node */
        $node = new DecisionList($localId);
        $this->append($node);

        return $node;
    }

    abstract public function append(Node ...$nodes): static;
}
