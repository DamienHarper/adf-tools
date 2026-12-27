<?php

declare(strict_types=1);

namespace DH\Adf\Exporter;

use DH\Adf\Node\Block\BulletList;
use DH\Adf\Node\Block\CodeBlock;
use DH\Adf\Node\Block\DecisionList;
use DH\Adf\Node\Block\Heading;
use DH\Adf\Node\Block\OrderedList;
use DH\Adf\Node\Block\Paragraph;
use DH\Adf\Node\Block\Table;
use DH\Adf\Node\Block\TaskList;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Child\BlockTaskItem;
use DH\Adf\Node\Child\Caption;
use DH\Adf\Node\Child\DecisionItem;
use DH\Adf\Node\Child\ListItem;
use DH\Adf\Node\Child\TableCell;
use DH\Adf\Node\Child\TableHeader;
use DH\Adf\Node\Child\TableRow;
use DH\Adf\Node\Child\TaskItem;
use DH\Adf\Node\InlineNode;
use DH\Adf\Node\MarkNode;
use DH\Adf\Node\Node;
use DH\Adf\Node\UnknownNode;

/**
 * Base of the exporters to a text, where the layout is made of lines: blank lines between the blocks, indented lists.
 */
abstract class AbstractTextExporter extends AbstractExporter
{
    /**
     * Whether the exported node is in a cell of a table, which has a single line.
     */
    protected bool $isInCell = false;

    #[\Override]
    public function export(Node $node): string
    {
        return $node instanceof InlineNode ? $this->renderInline([$node]) : $this->render($node);
    }

    #[\Override]
    protected function renderContent(BlockNode $node): string
    {
        $content = $node->getContent();

        return match (true) {
            $node instanceof Paragraph, $node instanceof Heading, $node instanceof Caption, $node instanceof TaskItem, $node instanceof DecisionItem, $node instanceof CodeBlock => $this->renderInline($content),
            $node instanceof UnknownNode && array_any($content, static fn (Node $child): bool => $child instanceof InlineNode) => $this->renderInline($content),
            $node instanceof BulletList, $node instanceof OrderedList, $node instanceof DecisionList, $node instanceof TaskList => $this->renderItems($node),
            $node instanceof ListItem, $node instanceof BlockTaskItem => $this->renderBlocks($content, true),
            $node instanceof Table => $this->renderRows($node),
            default => $this->renderBlocks($content),
        };
    }

    /**
     * Exports the nodes of a line of text.
     *
     * @param list<Node> $nodes
     */
    abstract protected function renderInline(array $nodes): string;

    /**
     * Exports the rows of a table, whose cells are already exported. Every row has the same number of cells.
     *
     * @param list<list<string>> $rows
     */
    abstract protected function renderGrid(array $rows, bool $hasHeader): string;

    /**
     * Returns what separates two blocks, by default a blank line.
     */
    protected function getSeparator(Node $previous, Node $next, string $output, bool $isInItem): string
    {
        // a list goes right after the text of its item
        return $isInItem && $previous instanceof Paragraph && self::isList($next) ? "\n" : "\n\n";
    }

    /**
     * Returns the marker of an item of a list.
     */
    protected function getMarker(BulletList|DecisionList|OrderedList|TaskList $list, Node $item, int $index): string
    {
        return match (true) {
            $item instanceof TaskItem, $item instanceof BlockTaskItem => $item->isOpen() ? '- [ ] ' : '- [x] ',
            $list instanceof OrderedList => (($list->getOrder() ?? 1) + $index).'. ',
            default => '- ',
        };
    }

    /**
     * Tells whether a list of marks has a mark of the same type, with the same attributes.
     *
     * @param list<MarkNode> $marks
     */
    protected static function hasMark(array $marks, MarkNode $mark): bool
    {
        return array_any($marks, static fn (MarkNode $other): bool => $other->getType() === $mark->getType() && $other->getAttributes() === $mark->getAttributes());
    }

    protected static function isList(Node $node): bool
    {
        return $node instanceof BulletList || $node instanceof OrderedList || $node instanceof TaskList || $node instanceof DecisionList;
    }

    /**
     * Indents every line but the first one, and leaves the blank lines empty.
     */
    protected static function indent(string $text, string $indentation): string
    {
        return (string) preg_replace('/\n(?=[^\n])/', "\n".$indentation, $text);
    }

    /**
     * @param list<Node> $nodes
     */
    private function renderBlocks(array $nodes, bool $isInItem = false): string
    {
        $output = '';
        $previous = null;

        foreach ($nodes as $node) {
            // a text without paragraph: not valid, but the content of an unknown node can be anything
            $block = $this->export($node);

            if ('' === $block) {
                continue;
            }

            $output .= ($previous instanceof Node ? $this->getSeparator($previous, $node, $block, $isInItem) : '').$block;
            $previous = $node;
        }

        return $output;
    }

    private function renderItems(BulletList|DecisionList|OrderedList|TaskList $list): string
    {
        $items = [];
        $index = 0;

        foreach ($list->getContent() as $item) {
            if ($item instanceof TaskList) {
                $nested = $this->render($item);

                // a nested list belongs to the task before it
                if ([] !== $items && '' !== $nested) {
                    $items[array_key_last($items)] .= "\n  ".self::indent($nested, '  ');
                } elseif ('' !== $nested) {
                    $items[] = $nested;
                }

                continue;
            }

            $marker = $this->getMarker($list, $item, $index++);
            // the box of a task is a part of its text
            $width = mb_strlen($item instanceof TaskItem || $item instanceof BlockTaskItem ? '- ' : $marker);
            $items[] = mb_rtrim($marker.self::indent($this->render($item), str_repeat(' ', $width)), ' ');
        }

        // a blank line between the items only when one of them has several blocks
        return implode(array_any($items, static fn (string $item): bool => str_contains($item, "\n\n")) ? "\n\n" : "\n", $items);
    }

    private function renderRows(Table $table): string
    {
        $grid = [];
        $number = 0;
        $rows = array_values(array_filter($table->getContent(), static fn (Node $row): bool => $row instanceof TableRow));

        foreach ($rows as $y => $row) {
            $x = 0;
            $cells = $row->getContent();
            $isHeader = self::isHeader($row);
            $grid[$y] ??= [];

            if ($table->isNumberColumnEnabled()) {
                $grid[$y][$x++] = $isHeader ? '' : (string) ++$number;
            }

            foreach ($cells as $cell) {
                // the place is taken by a cell of a row above
                while (isset($grid[$y][$x])) {
                    ++$x;
                }

                $text = $this->renderCell($cell);
                $colspan = $cell instanceof TableCell || $cell instanceof TableHeader ? max(1, $cell->getColspan() ?? 1) : 1;
                $rowspan = $cell instanceof TableCell || $cell instanceof TableHeader ? max(1, $cell->getRowspan() ?? 1) : 1;

                // a span cannot go beyond the table, and a document can ask for any number
                for ($i = 0; $i < min($rowspan, \count($rows) - $y); ++$i) {
                    for ($j = 0; $j < min($colspan, 1_000); ++$j) {
                        $grid[$y + $i][$x + $j] ??= 0 === $i && 0 === $j ? $text : '';
                    }
                }
            }
        }

        if ([] === $grid) {
            return '';
        }

        $width = max(array_map(static fn (array $row): int => [] === $row ? 0 : max(array_keys($row)) + 1, $grid));
        $lines = [];

        foreach ($grid as $cells) {
            $lines[] = array_map(static fn (int $x): string => $cells[$x] ?? '', $width > 0 ? range(0, $width - 1) : []);
        }

        return $width > 0 ? $this->renderGrid($lines, self::isHeader($rows[0])) : '';
    }

    private function renderCell(Node $cell): string
    {
        $isInCell = $this->isInCell;
        $this->isInCell = true;

        try {
            return $this->render($cell);
        } finally {
            $this->isInCell = $isInCell;
        }
    }

    private static function isHeader(TableRow $row): bool
    {
        return [] !== $row->getContent() && array_all($row->getContent(), static fn (Node $cell): bool => $cell instanceof TableHeader);
    }
}
