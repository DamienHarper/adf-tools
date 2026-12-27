<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Enum\SubsupType;
use DH\Adf\Node\Inline\Text;
use DH\Adf\Node\Mark\BackgroundColor;
use DH\Adf\Node\Mark\Code;
use DH\Adf\Node\Mark\Em;
use DH\Adf\Node\Mark\Link;
use DH\Adf\Node\Mark\Strike;
use DH\Adf\Node\Mark\Strong;
use DH\Adf\Node\Mark\Subsup;
use DH\Adf\Node\Mark\TextColor;
use DH\Adf\Node\Mark\Underline;
use DH\Adf\Node\MarkNode;
use DH\Adf\Node\Node;

trait MarkedTextBuilder
{
    /**
     * Adds a text.
     */
    public function text(string $text, MarkNode ...$marks): static
    {
        return $this->append(new Text($text, ...$marks));
    }

    /**
     * Adds a bold text.
     */
    public function strong(string $text): static
    {
        return $this->append(new Text($text, new Strong()));
    }

    /**
     * Adds an italic text.
     */
    public function em(string $text): static
    {
        return $this->append(new Text($text, new Em()));
    }

    /**
     * Adds an underlined text.
     */
    public function underline(string $text): static
    {
        return $this->append(new Text($text, new Underline()));
    }

    /**
     * Adds a struck through text.
     */
    public function strike(string $text): static
    {
        return $this->append(new Text($text, new Strike()));
    }

    /**
     * Adds an inline code.
     */
    public function code(string $text): static
    {
        return $this->append(new Text($text, new Code()));
    }

    /**
     * Adds a subscript.
     */
    public function sub(string $text): static
    {
        return $this->append(new Text($text, new Subsup(SubsupType::Sub)));
    }

    /**
     * Adds a superscript.
     */
    public function sup(string $text): static
    {
        return $this->append(new Text($text, new Subsup(SubsupType::Sup)));
    }

    /**
     * Adds a colored text.
     *
     * @param string $color Color, such as `#ff5630`
     */
    public function color(string $text, string $color): static
    {
        return $this->append(new Text($text, new TextColor($color)));
    }

    /**
     * Adds a highlighted text.
     *
     * @param string $color Color, such as `#fedec8`
     */
    public function backgroundColor(string $text, string $color): static
    {
        return $this->append(new Text($text, new BackgroundColor($color)));
    }

    /**
     * Adds a link.
     */
    public function link(string $text, string $href, ?string $title = null): static
    {
        return $this->append(new Text($text, new Link($href, $title)));
    }

    abstract public function append(Node ...$nodes): static;
}
