<?php

declare(strict_types=1);

namespace DH\Adf\Exporter;

use DH\Adf\Diff\ChangeMark;
use DH\Adf\Diff\Deleted;
use DH\Adf\Diff\Inserted;
use DH\Adf\Enum\PanelType;
use DH\Adf\Node\Block\BlockCard;
use DH\Adf\Node\Block\Blockquote;
use DH\Adf\Node\Block\CodeBlock;
use DH\Adf\Node\Block\Document;
use DH\Adf\Node\Block\EmbedCard;
use DH\Adf\Node\Block\Expand;
use DH\Adf\Node\Block\Extension;
use DH\Adf\Node\Block\Heading;
use DH\Adf\Node\Block\OrderedList;
use DH\Adf\Node\Block\Panel;
use DH\Adf\Node\Block\Paragraph;
use DH\Adf\Node\Block\Rule;
use DH\Adf\Node\Child\Caption;
use DH\Adf\Node\Child\DecisionItem;
use DH\Adf\Node\Child\Media;
use DH\Adf\Node\Child\NestedExpand;
use DH\Adf\Node\Child\TableCell;
use DH\Adf\Node\Child\TableHeader;
use DH\Adf\Node\Child\TaskItem;
use DH\Adf\Node\Inline\Date;
use DH\Adf\Node\Inline\Emoji;
use DH\Adf\Node\Inline\Hardbreak;
use DH\Adf\Node\Inline\InlineCard;
use DH\Adf\Node\Inline\InlineExtension;
use DH\Adf\Node\Inline\MediaInline;
use DH\Adf\Node\Inline\Mention;
use DH\Adf\Node\Inline\Placeholder;
use DH\Adf\Node\Inline\Status;
use DH\Adf\Node\Inline\Text;
use DH\Adf\Node\Mark\Code;
use DH\Adf\Node\Mark\Em;
use DH\Adf\Node\Mark\Link;
use DH\Adf\Node\Mark\Strike;
use DH\Adf\Node\Mark\Strong;
use DH\Adf\Node\Mark\Subsup;
use DH\Adf\Node\Mark\Underline;
use DH\Adf\Node\MarkNode;
use DH\Adf\Node\Node;

/**
 * Exports a document to GitHub Flavored Markdown. What Markdown cannot tell is written in HTML (underline, subscript...)
 * or left out (colors, alignment...).
 *
 * The values of the document are escaped and the unsafe links are left out, but a Markdown renderer can add its own
 * syntax: to show a document in a page, use the HtmlExporter.
 */
final class MarkdownExporter extends AbstractTextExporter
{
    /**
     * Stands for a line break until the content of a block is complete: how to write it depends on the block. It is a
     * private use character, removed from the texts.
     */
    private const string BREAK = "\u{E000}";

    private const string LINE_BREAK = "\\\n";

    #[\Override]
    protected function getSeparator(Node $previous, Node $next, string $output, bool $isInItem): string
    {
        // two lists in a row would be read as a single one
        if (self::isList($previous) && self::isList($next) && ($previous instanceof OrderedList) === ($next instanceof OrderedList)) {
            return "\n\n<!-- -->\n\n";
        }

        // only a list which starts at 1, and whose first item is not empty, can go right after a text
        if (1 !== preg_match('/^(?:-|1\.) \S/', $output)) {
            return "\n\n";
        }

        return parent::getSeparator($previous, $next, $output, $isInItem);
    }

    #[\Override]
    protected function renderInline(array $nodes): string
    {
        $output = $this->renderRun(array_map(function (Node $node): array {
            $marks = array_values(array_filter($node->getMarks(), $this->isWritten(...)));
            // what changed goes around the other marks
            usort($marks, static fn (MarkNode $a, MarkNode $b): int => $b instanceof ChangeMark <=> $a instanceof ChangeMark);

            return [$node, $marks];
        }, $nodes), ' ', ' ');

        // the line breaks at the end of a block are not visible
        return str_replace(self::BREAK, self::LINE_BREAK, (string) preg_replace('/[\s'.self::BREAK.']+$/uD', '', mb_ltrim($output)));
    }

    #[\Override]
    protected function renderGrid(array $rows, bool $hasHeader): string
    {
        $width = \count($rows[0]);

        // a Markdown table always has a header
        if (!$hasHeader) {
            array_unshift($rows, array_fill(0, $width, ''));
        }

        $lines = array_map(static fn (array $cells): string => '| '.implode(' | ', $cells).' |', $rows);
        array_splice($lines, 1, 0, ['|'.str_repeat(' --- |', $width)]);

        return implode("\n", $lines);
    }

    #[\Override]
    protected function renderNode(Node $node, string $content): string
    {
        return match (true) {
            // inline nodes
            $node instanceof Text => self::escape($node->getText()),
            $node instanceof Hardbreak => self::BREAK,
            $node instanceof Mention => self::escape($node->getText() ?? '@'.$node->getId()),
            $node instanceof Emoji => self::escape($node->getText() ?? ':'.$node->getShortName().':'),
            $node instanceof Date => $node->getDate()->format('Y-m-d'),
            $node instanceof Status, $node instanceof Placeholder => self::escape($node->getText()),
            $node instanceof InlineExtension, $node instanceof Extension => self::escape($node->getText() ?? ''),
            $node instanceof InlineCard, $node instanceof BlockCard => $this->renderCard($node),
            $node instanceof Media, $node instanceof MediaInline => $this->renderImage($node),

            // blocks
            $node instanceof Paragraph, $node instanceof DecisionItem, $node instanceof TaskItem => self::escapeLines($content),
            $node instanceof Heading => $this->renderHeading($node, $content),
            $node instanceof CodeBlock => $this->renderCodeBlock($node),
            $node instanceof Blockquote => $this->quote($content),
            $node instanceof Panel => $this->renderPanel($node, $content),
            $node instanceof Rule => '---',
            $node instanceof Expand, $node instanceof NestedExpand => $this->renderExpand($node, $content),
            $node instanceof Caption => $this->renderCaption($content),
            $node instanceof EmbedCard => $this->renderLink($node->getUrl(), self::escape($node->getUrl())),
            $node instanceof TableCell, $node instanceof TableHeader => self::toSingleLine($content),
            default => $content,
        };
    }

    #[\Override]
    protected function renderMark(MarkNode $mark, string $content, Node $node): string
    {
        // the marks of the texts are exported by renderRun(), these are the ones of the blocks
        if ($mark instanceof ChangeMark) {
            $tag = $mark instanceof Deleted ? 'del' : 'ins';

            // Markdown is not read right after a tag which starts a block
            return \sprintf($node instanceof Rule ? "<%1\$s>\n\n%2\$s\n\n</%1\$s>" : '<%1$s>%2$s</%1$s>', $tag, $content);
        }

        return $mark instanceof Link ? $this->renderLink($mark->getHref(), $content) : $content;
    }

    /**
     * Exports a run of inline nodes. A mark shared by several nodes in a row is written once, around all of them.
     *
     * @param list<array{Node, list<MarkNode>}> $items  nodes, with their marks not written yet
     * @param string                            $before character before the run
     * @param string                            $after  character after the run
     */
    private function renderRun(array $items, string $before, string $after): string
    {
        $pieces = [];

        for ($i = 0; $i < \count($items); $i += $length) {
            [$node, $marks] = $items[$i];
            [$mark, $length] = $this->findWidestMark($items, $i);

            if (!$mark instanceof MarkNode) {
                $pieces[] = $this->isLeftOut($node) ? '' : $this->renderCustom($node, '') ?? $this->renderNode($node, '');

                continue;
            }

            $run = array_map(static fn (array $item): array => [$item[0], self::without($mark, $item[1])], \array_slice($items, $i, $length));
            $pieces[] = $mark instanceof Code ? $this->renderCode($run, $mark) : [$mark, $run];
        }

        // what is around a mark tells how to write it
        $output = '';

        foreach ($pieces as $i => $piece) {
            $previous = '' === $output ? $before : mb_substr(mb_strcut($output, -4), -1);
            $next = $after;

            for ($j = $i + 1; isset($pieces[$j]); ++$j) {
                if ('' !== $pieces[$j]) {
                    $next = \is_string($pieces[$j]) ? mb_substr($pieces[$j], 0, 1) : $this->findFirstCharacter(...$pieces[$j]);

                    break;
                }
            }

            $output .= \is_string($piece) ? $piece : $this->renderMarkedRun($piece[0], $piece[1], $previous, $next);
        }

        return $output;
    }

    /**
     * Tells whether a mark can be written: Markdown has nothing for the colors nor the annotations.
     */
    private function isWritten(MarkNode $mark): bool
    {
        return $this->hasRenderer($mark) || match (true) {
            $mark instanceof Link => self::isSafeUrl($mark->getHref()),
            $mark instanceof Code, $mark instanceof Strong, $mark instanceof Em, $mark instanceof Strike, $mark instanceof Underline, $mark instanceof Subsup, $mark instanceof ChangeMark => true,
            default => false,
        };
    }

    /**
     * @param list<array{Node, list<MarkNode>}> $items
     */
    private function renderMarkedRun(MarkNode $mark, array $items, string $before, string $after): string
    {
        $content = $this->renderRun($items, '.', '.');
        $custom = $this->renderCustom($mark, $content);

        if (null !== $custom) {
            return $custom;
        }

        // Markdown does not allow spaces and line breaks right inside a mark: they go around it
        preg_match('/^([\s'.self::BREAK.']*)(.*?)([\s'.self::BREAK.']*)$/usD', $content, $matches);
        [, $start, $content, $end] = $matches + ['', '', '', ''];

        if ('' === $content) {
            return $start.$end;
        }

        $before = '' === $start ? $before : ' ';
        $after = '' === $end ? $after : ' ';

        return $start.match (true) {
            $mark instanceof Link => ('!' === $before ? '<!-- -->' : '').$this->renderLink($mark->getHref(), $content, $mark->getTitle()),
            $mark instanceof Strong => self::canDelimit('**', $content, $before, $after) ? '**'.$content.'**' : '<strong>'.$content.'</strong>',
            $mark instanceof Strike, $mark instanceof Deleted => self::canDelimit('~~', $content, $before, $after) ? '~~'.$content.'~~' : '<del>'.$content.'</del>',
            $mark instanceof Em => match (true) {
                self::canDelimit('_', $content, $before, $after) => '_'.$content.'_',
                self::canDelimit('*', $content, $before, $after) => '*'.$content.'*',
                default => '<em>'.$content.'</em>',
            },
            $mark instanceof Subsup => \sprintf('<%1$s>%2$s</%1$s>', $mark->getSubType()->value, $content),
            $mark instanceof Inserted => '<ins>'.$content.'</ins>',
            default => '<u>'.$content.'</u>',
        }.$end;
    }

    /**
     * Returns the mark of a node that goes on over the most nodes after it, and their number.
     *
     * @param list<array{Node, list<MarkNode>}> $items
     *
     * @return array{null|MarkNode, int}
     */
    private function findWidestMark(array $items, int $start): array
    {
        $widest = null;
        $width = 1;

        foreach ($items[$start][1] as $mark) {
            $length = 1;

            while (isset($items[$start + $length]) && self::hasMark($items[$start + $length][1], $mark)) {
                ++$length;
            }

            // the code is always the innermost mark: nothing is interpreted inside
            if (null === $widest || $widest instanceof Code || (!$mark instanceof Code && $length > $width)) {
                [$widest, $width] = [$mark, $length];
            }
        }

        return [$widest, $width];
    }

    /**
     * @param list<array{Node, list<MarkNode>}> $items
     */
    private function findFirstCharacter(MarkNode $mark, array $items): string
    {
        // unknown: a letter is the safest guess
        if ($this->hasRenderer($mark)) {
            return 'a';
        }

        $node = $items[0][0];

        // a mark starts with a punctuation character, after the spaces of its text
        return $node instanceof Hardbreak || ($node instanceof Text && 1 === preg_match('/^\s/', $node->getText())) ? ' ' : '.';
    }

    /**
     * @param list<array{Node, list<MarkNode>}> $items
     */
    private function renderCode(array $items, Code $mark): string
    {
        $text = implode('', array_map(static fn (array $item): string => $item[0] instanceof Text ? $item[0]->getText() : '', $items));

        return $this->renderCustom($mark, self::escape($text)) ?? self::code($text);
    }

    private function renderHeading(Heading $heading, string $content): string
    {
        $content = str_replace(self::LINE_BREAK, '<br>', mb_trim($content));

        // the "#" at the end of a heading are not a part of it
        $content = preg_replace('/(?<=^|\s)(#+)$/', '\\\$1', $content);

        return mb_rtrim(($this->isInCell ? '' : str_repeat('#', $heading->getLevel()).' ').$content);
    }

    private function renderCodeBlock(CodeBlock $block): string
    {
        $language = (string) preg_replace('/[`\s].*/s', '', $block->getLanguage() ?? '');
        $text = implode('', array_map(static fn (Node $node): string => $node instanceof Text ? $node->getText() : '', $block->getContent()));

        if (array_any($block->getContent(), static fn (Node $node): bool => $node->getMark(ChangeMark::class) instanceof ChangeMark)) {
            $language = 'diff';
            $text = self::renderCodeDiff($block);
        }

        if ($this->isInCell) {
            return implode("\n", array_map(static fn (string $line): string => '' === mb_trim($line) ? '' : self::code($line), explode("\n", $text)));
        }

        $fence = str_repeat('`', max(3, self::countBackticks($text) + 1));

        return $fence.$language."\n".$text.(str_ends_with($text, "\n") || '' === $text ? '' : "\n").$fence;
    }

    /**
     * Writes "+", "-" or a space before each line of a compared code.
     */
    private static function renderCodeDiff(CodeBlock $block): string
    {
        $lines = [];

        foreach ($block->getContent() as $node) {
            $mark = $node->getMark(ChangeMark::class);
            $prefix = $mark instanceof ChangeMark ? ($mark instanceof Deleted ? '-' : '+') : ' ';
            $text = $node instanceof Text ? preg_replace('/\n$/D', '', $node->getText()) : '';
            array_push($lines, ...array_map(static fn (string $line): string => $prefix.$line, explode("\n", (string) $text)));
        }

        return implode("\n", $lines);
    }

    private function renderPanel(Panel $panel, string $content): string
    {
        // GitHub shows the alerts at the root of a document only
        if ($panel->getParent() instanceof Node && !$panel->getParent() instanceof Document) {
            return $this->quote($content);
        }

        $alert = match ($panel->getPanelType()) {
            PanelType::Info, PanelType::Custom => 'NOTE',
            PanelType::Note => 'IMPORTANT',
            PanelType::Tip, PanelType::Success => 'TIP',
            PanelType::Warning => 'WARNING',
            PanelType::Error => 'CAUTION',
        };

        return $this->quote(mb_rtrim(\sprintf("[!%s]\n%s", $alert, $content)));
    }

    private function renderExpand(Expand|NestedExpand $expand, string $content): string
    {
        $title = mb_trim((string) $expand->getTitle());

        return ('' === $title ? '' : '**'.self::escape($title).'**').('' === $title || '' === $content ? '' : "\n\n").$content;
    }

    private function renderCaption(string $content): string
    {
        $content = mb_trim($content);

        return '' === $content ? '' : '<em>'.$content.'</em>';
    }

    private function renderImage(Media|MediaInline $media): string
    {
        $url = $this->getMediaUrl($media);

        return null === $url ? '' : '!'.$this->renderLink($url, self::escape($media->getAlt() ?? ''));
    }

    private function renderCard(BlockCard|InlineCard $card): string
    {
        [$name, $url] = self::describeCard($card);

        return null === $url ? self::escape($name) : $this->renderLink($url, self::escape($name));
    }

    /**
     * Exports a link, or its content alone when its URL is not safe.
     */
    private function renderLink(string $url, string $content, ?string $title = null): string
    {
        if (!self::isSafeUrl($url)) {
            return $content;
        }

        $url = (string) preg_replace_callback('/[\x00-\x20\x7F<>()\\\`|]/', static fn (array $matches): string => rawurlencode($matches[0]), $url);
        $title = null === $title || '' === $title ? '' : \sprintf(' "%s"', str_replace('"', '\"', self::escape($title)));

        return \sprintf('[%s](%s%s)', $content, self::escapeEntities($url), $title);
    }

    private function quote(string $content): string
    {
        return $this->isInCell || '' === $content ? $content : (string) preg_replace(['/^(?=.)/m', '/^$/m'], ['> ', '>'], $content);
    }

    /**
     * Tells whether a delimiter opens and closes a mark around a content.
     *
     * @see https://spec.commonmark.org/0.31.2/#left-flanking-delimiter-run
     */
    private static function canDelimit(string $delimiter, string $content, string $before, string $after): bool
    {
        $isSpace = static fn (string $character): bool => 1 === preg_match('/^[\s\p{Z}'.self::BREAK.']$/u', $character);
        $isPunctuation = static fn (string $character): bool => 1 === preg_match('/^[\p{P}\p{S}]$/u', $character);
        $first = mb_substr($content, 0, 1);
        $last = mb_substr($content, -1);

        // the characters of two delimiters would be mixed up
        if (\in_array($delimiter[0], [$before, $after, $first, $last], true)) {
            return false;
        }

        if ($isSpace($first) || $isSpace($last)) {
            return false;
        }

        if ('_' === $delimiter) {
            return ($isSpace($before) || $isPunctuation($before)) && ($isSpace($after) || $isPunctuation($after));
        }

        return (!$isPunctuation($first) || $isSpace($before) || $isPunctuation($before)) && (!$isPunctuation($last) || $isSpace($after) || $isPunctuation($after));
    }

    /**
     * @param list<MarkNode> $marks
     *
     * @return list<MarkNode>
     */
    private static function without(MarkNode $mark, array $marks): array
    {
        return array_values(array_filter($marks, static fn (MarkNode $other): bool => !self::hasMark([$other], $mark)));
    }

    /**
     * Escapes the characters which have a meaning anywhere in a line.
     */
    private static function escape(string $text): string
    {
        $text = (string) preg_replace('/\s*\n\s*/', ' ', str_replace(self::BREAK, '', mb_scrub($text, 'UTF-8')));
        $text = (string) preg_replace('/[\\\`*\[\]<~]|(?<![\p{L}\p{N}])_|_(?![\p{L}\p{N}])/u', '\\\$0', $text);

        return self::escapeEntities($text);
    }

    /**
     * Escapes the characters which have a meaning at the start of a line.
     */
    private static function escapeLines(string $text): string
    {
        $lines = explode("\n", mb_trim($text));

        foreach ($lines as $i => $line) {
            $line = mb_ltrim($line);
            $line = (string) preg_replace('/^(?:>|#{1,6}(?=\s|$)|[-+](?=\s|$)|-(?=[-\s]*$)|:?-(?=[-:|\s]*$)|=(?==*\s*$)|\|)/', '\\\$0', $line);
            $lines[$i] = preg_replace('/^(\d{1,9})([.)])(?=\s|$)/', '$1\\\$2', $line);
        }

        return implode("\n", $lines);
    }

    private static function escapeEntities(string $text): string
    {
        return (string) preg_replace('/&(?=#?\w+;)/', '&amp;', $text);
    }

    private static function code(string $text): string
    {
        $text = str_replace("\n", ' ', $text);

        if ('' === $text) {
            return '';
        }

        $delimiter = str_repeat('`', self::countBackticks($text) + 1);
        // a space on each side is removed by the parsers
        $space = 1 === preg_match('/^`|`$|^ .*[^ ].* $/s', $text) ? ' ' : '';

        return $delimiter.$space.$text.$space.$delimiter;
    }

    /**
     * Returns the length of the longest run of backticks.
     */
    private static function countBackticks(string $text): int
    {
        preg_match_all('/`+/', $text, $matches);

        return max([0, ...array_map(\strlen(...), $matches[0])]);
    }

    /**
     * Writes the content of a cell on a single line.
     */
    private static function toSingleLine(string $content): string
    {
        $content = str_replace([self::LINE_BREAK, '|'], ['<br>', '\|'], mb_trim($content));

        return (string) preg_replace('/\n+\s*/', '<br>', $content);
    }
}
