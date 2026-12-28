<?php

declare(strict_types=1);

namespace DH\Adf\Splitter;

use DH\Adf\Exporter\MarkdownExporter;
use DH\Adf\Exporter\PlainTextExporter;
use DH\Adf\Node\Block\Blockquote;
use DH\Adf\Node\Block\BulletList;
use DH\Adf\Node\Block\DecisionList;
use DH\Adf\Node\Block\Document;
use DH\Adf\Node\Block\Expand;
use DH\Adf\Node\Block\Heading;
use DH\Adf\Node\Block\LayoutSection;
use DH\Adf\Node\Block\OrderedList;
use DH\Adf\Node\Block\Panel;
use DH\Adf\Node\Block\Table;
use DH\Adf\Node\Block\TaskList;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Child\LayoutColumn;
use DH\Adf\Node\Child\TableCell;
use DH\Adf\Node\Child\TableHeader;
use DH\Adf\Node\Child\TableRow;
use DH\Adf\Node\Node;

/**
 * Splits a document at its headings, for a search index or a language model.
 */
final readonly class SectionSplitter
{
    /** @var \Closure(string): int */
    private \Closure $length;

    /**
     * @param int                        $maxLevel  Level of the headings that start a section, up to this one; the other ones
     *                                              are a part of the content
     * @param null|int                   $maxLength Length of a section, beyond which it is split between two blocks, two items
     *                                              of a list or two rows of a table. A longer block, such as a paragraph, is
     *                                              never cut.
     * @param null|\Closure(string): int $length    Returns the length of a Markdown text, for example its number of tokens;
     *                                              by default, its number of characters
     */
    public function __construct(
        private int $maxLevel = 6,
        private ?int $maxLength = null,
        ?\Closure $length = null,
    ) {
        if ($maxLevel < 1 || $maxLevel > 6) {
            throw new \InvalidArgumentException(\sprintf('Invalid level %d: it goes from 1 to 6.', $maxLevel));
        }

        if (null !== $maxLength && $maxLength < 1) {
            throw new \InvalidArgumentException(\sprintf('Invalid length %d: it has to be positive.', $maxLength));
        }

        $this->length = $length ?? mb_strlen(...);
    }

    /**
     * Returns the sections of a document, in its order. A heading without content before the next one makes no section, but
     * it is in the titles of the ones under it.
     *
     * @return list<Section>
     */
    public function split(Document $document): array
    {
        $exporter = new PlainTextExporter();
        $sections = [];
        $titles = [];
        $heading = null;
        $content = [];

        foreach (self::withoutLayouts($document) as $node) {
            if (!$node instanceof Heading || $node->getLevel() > $this->maxLevel) {
                $content[] = clone $node;

                continue;
            }

            $title = mb_trim((string) preg_replace('/\s+/u', ' ', $exporter->export($node)));

            // the editors leave empty headings
            if ('' === $title) {
                continue;
            }

            array_push($sections, ...$this->createSections($titles, $heading, $content));
            $titles = array_filter($titles, static fn (int $level): bool => $level < $node->getLevel(), ARRAY_FILTER_USE_KEY);
            $titles[$node->getLevel()] = $title;
            $heading = $node;
            $content = [];
        }

        return [...$sections, ...$this->createSections($titles, $heading, $content)];
    }

    /**
     * @param array<int, string> $titles  by level
     * @param list<Node>         $content
     *
     * @return list<Section>
     */
    private function createSections(array $titles, ?Heading $heading, array $content): array
    {
        if ([] === $content) {
            return [];
        }

        $sections = [];

        foreach ($this->splitContent(new Document()->withContent($content), static fn (BlockNode $node): BlockNode => $node) as $i => $document) {
            $sections[] = new Section(array_values($titles), $heading, $document, $i + 1);
        }

        return $sections;
    }

    /**
     * Splits a node between its children, as few times as possible.
     *
     * @template T of BlockNode
     *
     * @param T                              $node
     * @param \Closure(BlockNode): BlockNode $wrap puts a part of the node in what is around it, whose length counts too
     *
     * @return non-empty-list<T>
     */
    private function splitContent(BlockNode $node, \Closure $wrap): array
    {
        if ($this->fits($wrap($node))) {
            return [$node];
        }

        $parts = [];
        // what each part starts with
        $start = $node instanceof Table ? self::getHeaderRows($node) : [];
        $current = $start;
        $index = 0;
        $wrapChild = static fn (BlockNode $child): BlockNode => $wrap($node->withContent([...$start, $child]));

        foreach (\array_slice($node->getContent(), \count($start)) as $child) {
            foreach (self::isSplittable($child) ? $this->splitContent($child, $wrapChild) : [$child] as $piece) {
                if ($current !== $start && !$this->fits($wrap(self::createPart($node, [...$current, $piece], $index)))) {
                    $parts[] = self::createPart($node, $current, $index);
                    $index += \count($current);
                    $current = $start;
                }

                $current[] = $piece;
            }
        }

        $parts[] = self::createPart($node, $current, $index);

        return $parts;
    }

    /**
     * @template T of BlockNode
     *
     * @param T          $node
     * @param list<Node> $content
     * @param int        $index   number of children in the parts before
     *
     * @return T
     */
    private static function createPart(BlockNode $node, array $content, int $index): BlockNode
    {
        // copies: the header of a table is in several parts
        $part = $node->withContent(array_map(static fn (Node $child): Node => clone $child, $content));

        // the numbers of a list go on
        return $part instanceof OrderedList && $index > 0 ? $part->withAttributes(['order' => ($part->getOrder() ?? 1) + $index]) : $part;
    }

    private function fits(BlockNode $node): bool
    {
        return null === $this->maxLength || ($this->length)(new MarkdownExporter()->export($node)) <= $this->maxLength;
    }

    /**
     * @phpstan-assert-if-true BlockNode $node
     */
    private static function isSplittable(Node $node): bool
    {
        return $node instanceof BulletList || $node instanceof OrderedList || $node instanceof TaskList || $node instanceof DecisionList
            || $node instanceof Panel || $node instanceof Expand || $node instanceof Blockquote
            // a merged cell goes over several rows
            || ($node instanceof Table && !array_any([...$node->find(TableCell::class), ...$node->find(TableHeader::class)], static fn (TableCell|TableHeader $cell): bool => ($cell->getRowspan() ?? 1) > 1));
    }

    /**
     * @return list<Node> first rows which only have headers
     */
    private static function getHeaderRows(Table $table): array
    {
        $rows = [];

        foreach ($table->getContent() as $row) {
            if (!$row instanceof TableRow || [] === $row->getContent() || !array_all($row->getContent(), static fn (Node $cell): bool => $cell instanceof TableHeader)) {
                return $rows;
            }

            $rows[] = $row;
        }

        // nothing but headers
        return [];
    }

    /**
     * Returns the blocks of a document, the ones of its columns included: Confluence can put a whole page in a layout.
     *
     * @return list<Node>
     */
    private static function withoutLayouts(BlockNode $node): array
    {
        $blocks = [];

        foreach ($node->getContent() as $child) {
            array_push($blocks, ...($child instanceof LayoutSection || $child instanceof LayoutColumn ? self::withoutLayouts($child) : [$child]));
        }

        return $blocks;
    }
}
