<?php

declare(strict_types=1);

namespace DH\Adf\Demo;

/**
 * Element of a HTML code, with its tags as they are written.
 */
final readonly class HtmlElement implements \Stringable
{
    private const array BLOCKS = [
        'blockquote', 'details', 'div', 'figcaption', 'figure', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'hr', 'li', 'ol', 'p', 'pre',
        'summary', 'table', 'tbody', 'td', 'th', 'thead', 'tr', 'ul',
    ];

    /**
     * @param list<self|string> $children elements and texts
     */
    public function __construct(
        public string $name,
        public string $open,
        public array $children,
        public string $close,
    ) {}

    #[\Override]
    public function __toString(): string
    {
        return $this->open.implode('', $this->children).$this->close;
    }

    public function isBlock(): bool
    {
        return \in_array($this->name, self::BLOCKS, true);
    }

    public function hasBlock(): bool
    {
        return array_any($this->children, static fn (self|string $child): bool => $child instanceof self && $child->isBlock());
    }
}
