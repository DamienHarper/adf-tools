<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Node\Block\Paragraph;
use DH\Adf\Node\Node;

trait ParagraphBuilder
{
    /**
     * Adds a paragraph.
     *
     * @return Paragraph<static>
     */
    public function paragraph(): Paragraph
    {
        /** @var Paragraph<static> $node */
        $node = new Paragraph();
        $this->append($node);

        return $node;
    }

    abstract public function append(Node ...$nodes): static;
}
