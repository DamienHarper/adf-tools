<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Node\Block\Blockquote;
use DH\Adf\Node\Node;

trait BlockquoteBuilder
{
    /**
     * Adds a quote.
     *
     * @return Blockquote<static>
     */
    public function blockquote(): Blockquote
    {
        /** @var Blockquote<static> $node */
        $node = new Blockquote();
        $this->append($node);

        return $node;
    }

    abstract public function append(Node ...$nodes): static;
}
