<?php

declare(strict_types=1);

namespace DH\Adf\Importer;

use DH\Adf\Node\Block\BlockCard;
use DH\Adf\Node\Block\Blockquote;
use DH\Adf\Node\Block\Document;
use DH\Adf\Node\Block\EmbedCard;
use DH\Adf\Node\Block\Expand;
use DH\Adf\Node\Block\Heading;
use DH\Adf\Node\Block\LayoutSection;
use DH\Adf\Node\Block\Panel;
use DH\Adf\Node\Block\Paragraph;
use DH\Adf\Node\Block\Table;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Child\LayoutColumn;
use DH\Adf\Node\Child\NestedExpand;
use DH\Adf\Node\Child\TableCell;
use DH\Adf\Node\Child\TableHeader;
use DH\Adf\Node\Inline\Hardbreak;
use DH\Adf\Node\Inline\InlineCard;
use DH\Adf\Node\Inline\Text;
use DH\Adf\Node\Mark\Code;
use DH\Adf\Node\Mark\Strong;
use DH\Adf\Node\MarkNode;
use DH\Adf\Node\Node;

/**
 * Adapts blocks to the place they go to: HTML and Markdown allow nearly everything anywhere, the ADF schema does not.
 *
 * @internal
 */
final class Fitter
{
    /**
     * Turns the blocks a container does not allow into ones it allows, when their content can be told otherwise: a heading
     * becomes a paragraph in bold, a quote its paragraphs... The other ones, such as a table in a list, are returned as is.
     *
     * @param list<Node> $blocks
     *
     * @return list<Node>
     */
    public static function fit(array $blocks, BlockNode $container): array
    {
        $output = [];

        foreach ($blocks as $block) {
            if ($block instanceof Paragraph && [] === $block->getContent()) {
                continue;
            }

            $fitted = match (true) {
                $container->accepts($block) => [self::withAllowedMarks($block, $container)],
                $block instanceof Heading => [new Paragraph()->append(...self::strengthen($block->getContent()))],
                $block instanceof Blockquote, $block instanceof Panel => self::fit($block->getContent(), $container),
                $block instanceof LayoutSection => self::fit(self::getGrandchildren($block), $container),
                $block instanceof Expand, $block instanceof NestedExpand => self::fitExpand($block, $container),
                $block instanceof BlockCard => [new Paragraph()->append(new InlineCard($block->getUrl(), $block->getData()))],
                $block instanceof EmbedCard => [new Paragraph()->append(new InlineCard($block->getUrl()))],
                $block instanceof Table && ($container instanceof TableCell || $container instanceof TableHeader) => self::fit(self::flatten($block), $container),
                default => [$block],
            };

            foreach ($fitted as $node) {
                $output[] = $node;
            }
        }

        return $output;
    }

    /**
     * Puts blocks in a container. The ones it does not allow go between two containers.
     *
     * @param \Closure(): BlockNode $create
     * @param list<Node>            $blocks
     *
     * @return non-empty-list<Node>
     */
    public static function wrap(\Closure $create, array $blocks): array
    {
        $output = [];
        $container = null;

        foreach (self::fit($blocks, $create()) as $block) {
            if (!$create()->accepts($block)) {
                $output[] = $block;
                $container = null;

                continue;
            }

            if (!$container instanceof BlockNode) {
                $output[] = $container = $create();
            }

            $container->append($block);
        }

        return [] === $output ? [$create()->append(new Paragraph())] : $output;
    }

    /**
     * Puts blocks in a container, which has to allow them once they are adapted.
     *
     * @template T of BlockNode
     *
     * @param T          $container
     * @param list<Node> $blocks
     *
     * @return T
     */
    public static function fill(BlockNode $container, array $blocks): BlockNode
    {
        $blocks = self::fit($blocks, $container);

        return $container->append(...([] === $blocks ? [new Paragraph()] : $blocks));
    }

    /**
     * Returns the content of paragraphs on separate lines, or null when a block is not a paragraph.
     *
     * @param list<Node> $blocks
     *
     * @return null|list<Node>
     */
    public static function toLines(array $blocks): ?array
    {
        $nodes = [];

        foreach ($blocks as $block) {
            if (!$block instanceof Paragraph) {
                return null;
            }

            $nodes = [...$nodes, ...([] === $nodes ? [] : [new Hardbreak()]), ...$block->getContent()];
        }

        return $nodes;
    }

    public static function isCode(Text $text): bool
    {
        return array_any($text->getMarks(), static fn (MarkNode $mark): bool => $mark instanceof Code);
    }

    /**
     * @return list<Node>
     */
    private static function fitExpand(Expand|NestedExpand $expand, BlockNode $container): array
    {
        if ($container->accepts(new Expand())) {
            return [new Expand($expand->getTitle())->append(...$expand->getContent())];
        }

        $nested = new NestedExpand($expand->getTitle());

        if ($container->accepts($nested)) {
            $blocks = self::fit($expand->getContent(), $nested);

            if (array_all($blocks, $nested->accepts(...))) {
                return [$nested->append(...([] === $blocks ? [new Paragraph()] : $blocks))];
            }
        }

        $title = null === $expand->getTitle() ? [] : [new Paragraph()->append(new Text($expand->getTitle(), new Strong()))];

        return self::fit([...$title, ...$expand->getContent()], $container);
    }

    /**
     * Turns a table into the blocks of its cells, or into a paragraph per row when each cell is a single line.
     *
     * @return list<Node>
     */
    private static function flatten(Table $table): array
    {
        $lines = [];

        foreach ($table->getContent() as $row) {
            $line = [];

            foreach ($row instanceof BlockNode ? $row->getContent() : [] as $cell) {
                $content = $cell instanceof BlockNode ? $cell->getContent() : [];

                if (1 !== \count($content) || !$content[0] instanceof Paragraph) {
                    return self::getGrandchildren($table);
                }

                $line = [...$line, ...([] === $line ? [] : [new Text(' | ')]), ...$content[0]->getContent()];
            }

            $lines[] = new Paragraph()->append(...self::mergeTexts($line));
        }

        return $lines;
    }

    /**
     * Returns the blocks of the cells of a table, or of the columns of a layout.
     *
     * @return list<Node>
     */
    private static function getGrandchildren(LayoutSection|Table $block): array
    {
        $blocks = [];

        foreach ($block->getContent() as $child) {
            foreach ($child instanceof BlockNode ? $child->getContent() : [] as $grandchild) {
                if ($block instanceof LayoutSection) {
                    $blocks[] = $grandchild;

                    continue;
                }

                foreach ($grandchild instanceof BlockNode ? $grandchild->getContent() : [] as $node) {
                    $blocks[] = $node;
                }
            }
        }

        return $blocks;
    }

    /**
     * Removes the alignment where the schema does not allow it.
     */
    private static function withAllowedMarks(Node $block, BlockNode $container): Node
    {
        if ([] === $block->getMarks() || $container instanceof Document || $container instanceof LayoutColumn || $container instanceof TableCell || $container instanceof TableHeader) {
            return $block;
        }

        return match (true) {
            $block instanceof Paragraph => new Paragraph()->append(...$block->getContent()),
            $block instanceof Heading => new Heading($block->getLevel())->append(...$block->getContent()),
            default => $block,
        };
    }

    /**
     * @param list<Node> $nodes
     *
     * @return list<Node>
     */
    private static function strengthen(array $nodes): array
    {
        return self::mergeTexts(array_map(static function (Node $node): Node {
            if (!$node instanceof Text || self::isCode($node) || array_any($node->getMarks(), static fn (MarkNode $mark): bool => $mark instanceof Strong)) {
                return $node;
            }

            return new Text($node->getText(), ...$node->getMarks(), ...[new Strong()]);
        }, $nodes));
    }

    /**
     * Merges the texts in a row which have the same marks.
     *
     * @param list<Node> $nodes
     *
     * @return list<Node>
     */
    private static function mergeTexts(array $nodes): array
    {
        $output = [];

        foreach ($nodes as $node) {
            $previous = [] === $output ? null : $output[array_key_last($output)];

            if ($node instanceof Text && $previous instanceof Text && json_encode($previous->getMarks()) === json_encode($node->getMarks())) {
                array_pop($output);
                $node = new Text($previous->getText().$node->getText(), ...$node->getMarks());
            }

            $output[] = $node;
        }

        return $output;
    }
}
