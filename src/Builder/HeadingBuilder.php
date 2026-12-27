<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Node\Block\Heading;
use DH\Adf\Node\Node;

trait HeadingBuilder
{
    /**
     * Adds a heading.
     *
     * @param int $level Level, from 1 to 6
     *
     * @return Heading<static>
     */
    public function heading(int $level): Heading
    {
        /** @var Heading<static> $node */
        $node = new Heading($level);
        $this->append($node);

        return $node;
    }

    abstract public function append(Node ...$nodes): static;
}
