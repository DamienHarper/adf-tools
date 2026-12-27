<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Node\Block\Rule;
use DH\Adf\Node\Node;

trait RuleBuilder
{
    /**
     * Adds a horizontal rule.
     *
     * @return Rule<static>
     */
    public function rule(): Rule
    {
        /** @var Rule<static> $node */
        $node = new Rule();
        $this->append($node);

        return $node;
    }

    abstract public function append(Node ...$nodes): static;
}
