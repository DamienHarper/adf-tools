<?php

declare(strict_types=1);

namespace DH\Adf\Importer;

use DH\Adf\Enum\Alignment;
use DH\Adf\Node\Block\Paragraph;
use DH\Adf\Node\Inline\Hardbreak;
use DH\Adf\Node\Inline\Text;
use DH\Adf\Node\InlineNode;
use DH\Adf\Node\MarkNode;
use DH\Adf\Node\Node;

/**
 * Blocks being read. The texts in a row make a paragraph, whose spaces are collapsed as a browser does.
 *
 * @internal
 */
final class Flow
{
    /** @var list<Node> */
    private array $blocks = [];

    /** @var list<InlineNode> nodes of the current paragraph, before the current text */
    private array $line = [];

    private string $text = '';

    /** @var list<MarkNode> marks of the current text */
    private array $marks = [];

    /** Whether the current text ends with a space that would not be visible at the end of a line. */
    private bool $hasTrailingSpace = false;

    /** Whether a space at this place would not be visible. */
    private bool $isAfterSpace = true;

    /**
     * @param list<MarkNode> $marks
     */
    public function addText(string $text, array $marks, bool $keepSpaces = false): void
    {
        $text = (string) preg_replace($keepSpaces ? '/[\t\n\r\f]/' : '/[ \t\n\r\f]+/', ' ', $text);

        if (!$keepSpaces && $this->isAfterSpace) {
            $text = mb_ltrim($text, ' ');
        }

        if ('' === $text) {
            return;
        }

        if (json_encode($this->marks) !== json_encode($marks)) {
            $this->endText();
            $this->marks = $marks;
        }

        $this->text .= $text;
        $this->isAfterSpace = !$keepSpaces && str_ends_with($text, ' ');
        $this->hasTrailingSpace = $this->isAfterSpace;
    }

    public function addInline(InlineNode $node): void
    {
        $isBreak = $node instanceof Hardbreak;
        $this->endText($isBreak);
        $this->line[] = $node;
        $this->isAfterSpace = $isBreak;
    }

    /**
     * Adds blocks, after the end of the current paragraph.
     */
    public function addBlocks(?Alignment $alignment, Node ...$blocks): void
    {
        $this->endParagraph($alignment);

        foreach ($blocks as $block) {
            $this->blocks[] = $block;
        }
    }

    public function endParagraph(?Alignment $alignment): void
    {
        $this->endText(true);
        $nodes = $this->line;
        $this->line = [];
        $this->isAfterSpace = true;

        // the line breaks at the end of a paragraph are not visible
        while ([] !== $nodes && $nodes[array_key_last($nodes)] instanceof Hardbreak) {
            array_pop($nodes);
        }

        // the editors write an empty paragraph with a non-breaking space
        if (array_all($nodes, static fn (InlineNode $node): bool => $node instanceof Hardbreak || ($node instanceof Text && 1 === preg_match('/^[\s\x{A0}\x{200B}\x{FEFF}]*$/uD', $node->getText()) && !Fitter::isCode($node)))) {
            return;
        }

        $paragraph = new Paragraph()->append(...$nodes);
        $this->blocks[] = $alignment instanceof Alignment ? $paragraph->align($alignment) : $paragraph;
    }

    /**
     * @return list<Node>
     */
    public function getBlocks(?Alignment $alignment): array
    {
        $this->endParagraph($alignment);

        return $this->blocks;
    }

    /**
     * Adds the current text to the line, without the space it ends with when nothing visible comes after it.
     */
    private function endText(bool $isEndOfLine = false): void
    {
        $text = $isEndOfLine && $this->hasTrailingSpace ? mb_rtrim($this->text, ' ') : $this->text;

        if ('' !== $text) {
            $this->line[] = new Text($text, ...$this->marks);
        }

        $this->text = '';
        $this->hasTrailingSpace = false;
    }
}
