<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Node\Inline\Text;
use DH\Adf\Node\Node;

trait TextBuilder
{
    /**
     * Adds a text.
     */
    public function text(string $text): static
    {
        return $this->append(new Text($text));
    }

    abstract public function append(Node ...$nodes): static;
}
