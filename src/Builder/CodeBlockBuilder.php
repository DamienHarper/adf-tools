<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Node\Block\CodeBlock;
use DH\Adf\Node\Node;

trait CodeBlockBuilder
{
    /**
     * Adds a block of code.
     *
     * @param null|string $language        Language of the code, such as `php`
     * @param null|string $uniqueId        Identifier of the block
     * @param null|bool   $wrap            Whether the long lines are wrapped
     * @param null|bool   $hideLineNumbers Whether the line numbers are hidden
     *
     * @return CodeBlock<static>
     */
    public function codeBlock(?string $language = null, ?string $uniqueId = null, ?bool $wrap = null, ?bool $hideLineNumbers = null): CodeBlock
    {
        /** @var CodeBlock<static> $node */
        $node = new CodeBlock($language, $uniqueId, $wrap, $hideLineNumbers);
        $this->append($node);

        return $node;
    }

    abstract public function append(Node ...$nodes): static;
}
