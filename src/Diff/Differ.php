<?php

declare(strict_types=1);

namespace DH\Adf\Diff;

use DH\Adf\Node\Block\CodeBlock;
use DH\Adf\Node\Block\Document;
use DH\Adf\Node\Block\Heading;
use DH\Adf\Node\Block\LayoutSection;
use DH\Adf\Node\Block\Paragraph;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Child\Caption;
use DH\Adf\Node\Child\DecisionItem;
use DH\Adf\Node\Child\TableRow;
use DH\Adf\Node\Child\TaskItem;
use DH\Adf\Node\Inline\Text;
use DH\Adf\Node\InlineNode;
use DH\Adf\Node\MarkNode;
use DH\Adf\Node\Node;
use DH\Adf\Node\UnknownNode;

/**
 * Compares two versions of a document: the blocks first, then the words of the ones which look alike.
 *
 * The local IDs are not compared: they do not show, and the editors change them.
 */
final class Differ
{
    /**
     * From 0 to 1: how much two blocks have to look alike to be two versions of the same one.
     */
    private const float SIMILARITY = 0.4;

    /**
     * Beyond this number of comparisons, the blocks between two unchanged ones are considered as replaced.
     */
    private const int MAX_COMPARISONS = 10_000;

    /** @var list<Change> */
    private array $changes = [];

    /** @var \WeakMap<Node, string> */
    private \WeakMap $signatures;

    /** @var \WeakMap<Node, array<array-key, int>> */
    private \WeakMap $words;

    public function __construct()
    {
        $this->reset();
    }

    public function compare(Document $old, Document $new): Diff
    {
        // the documents can change between two comparisons
        $this->reset();

        $document = $new->withContent($this->mergeBlocks($old, $new));
        $diff = new Diff($document, $this->changes);
        $this->reset();

        return $diff;
    }

    private function reset(): void
    {
        $this->changes = [];
        $this->signatures = new \WeakMap();
        $this->words = new \WeakMap();
    }

    /**
     * Compares the children of two nodes, and returns the ones of both.
     *
     * @return list<Node>
     */
    private function mergeBlocks(BlockNode $oldParent, BlockNode $newParent): array
    {
        $old = $oldParent->getContent();
        $new = $newParent->getContent();
        $matches = Sequence::match(array_map($this->sign(...), $old), array_map($this->sign(...), $new));
        $matches[] = [\count($old), \count($new)];
        $merged = [];
        $i = $j = 0;

        foreach ($matches as [$oldIndex, $newIndex]) {
            array_push($merged, ...$this->mergeGap(
                \array_slice($old, $i, $oldIndex - $i),
                \array_slice($new, $j, $newIndex - $j),
                // the cells of a row and the columns of a layout have a place
                $newParent instanceof TableRow || $newParent instanceof LayoutSection,
                1 === \count($old) && 1 === \count($new),
            ));

            if (isset($new[$newIndex])) {
                $merged[] = clone $new[$newIndex];
            }

            [$i, $j] = [$oldIndex + 1, $newIndex + 1];
        }

        return $merged;
    }

    /**
     * Compares the nodes between two unchanged ones.
     *
     * @param list<Node> $old
     * @param list<Node> $new
     *
     * @return list<Node>
     */
    private function mergeGap(array $old, array $new, bool $havePlaces, bool $areAlone): array
    {
        if ($havePlaces) {
            $pairs = [];

            for ($i = 0; $i < min(\count($old), \count($new)); ++$i) {
                $pairs[] = [$i, $i];
            }
        } elseif (1 === \count($old) && 1 === \count($new) && self::areComparable($old[0], $new[0]) && ($areAlone || !self::isText($new[0]))) {
            // the content tells what changed, even when nothing is left of it
            $pairs = [[0, 0]];
        } else {
            $pairs = $this->pair($old, $new);
        }

        $pairs[] = [\count($old), \count($new)];
        $merged = [];
        $i = $j = 0;

        foreach ($pairs as [$oldIndex, $newIndex]) {
            foreach (\array_slice($old, $i, $oldIndex - $i) as $node) {
                $this->changes[] = new Change(ChangeType::Removed, $node, null);
                $merged[] = self::mark($node, new Deleted());
            }

            foreach (\array_slice($new, $j, $newIndex - $j) as $node) {
                $this->changes[] = new Change(ChangeType::Added, null, $node);
                $merged[] = self::mark($node, new Inserted());
            }

            if (isset($old[$oldIndex], $new[$newIndex])) {
                array_push($merged, ...$this->mergePair($old[$oldIndex], $new[$newIndex]));
            }

            [$i, $j] = [$oldIndex + 1, $newIndex + 1];
        }

        return $merged;
    }

    /**
     * Compares two versions of a node.
     *
     * @return list<Node>
     */
    private function mergePair(Node $old, Node $new): array
    {
        if (!$old instanceof BlockNode || !$new instanceof BlockNode) {
            $this->changes[] = new Change(ChangeType::Changed, $old, $new);

            return [self::mark($old, new Deleted()), self::mark($new, new Inserted())];
        }

        if (self::isText($new) || self::isText($old) || $new instanceof CodeBlock) {
            $this->changes[] = new Change(ChangeType::Changed, $old, $new);

            return [$new->withContent($new instanceof CodeBlock ? self::mergeLines($old, $new) : $this->mergeTexts($old, $new))];
        }

        if ($this->signShell($old) !== $this->signShell($new)) {
            $this->changes[] = new Change(ChangeType::Changed, $old, $new);
        }

        return [$new->withContent($this->mergeBlocks($old, $new))];
    }

    /**
     * Finds the nodes which look alike, in the same order.
     *
     * @param list<Node> $old
     * @param list<Node> $new
     *
     * @return list<array{int, int}>
     */
    private function pair(array $old, array $new): array
    {
        if ([] === $old || [] === $new || \count($old) * \count($new) > self::MAX_COMPARISONS) {
            return [];
        }

        // same principle as Sequence, with a similarity instead of an equality
        $scores = [\count($old) => array_fill(0, \count($new) + 1, 0.0)];
        $similarities = [];

        for ($i = \count($old) - 1; $i >= 0; --$i) {
            $scores[$i][\count($new)] = 0.0;

            for ($j = \count($new) - 1; $j >= 0; --$j) {
                $similarity = $this->compareWords($old[$i], $new[$j]);
                $similarities[$i][$j] = $similarity;
                $scores[$i][$j] = max($scores[$i + 1][$j], $scores[$i][$j + 1], $similarity >= self::SIMILARITY ? $scores[$i + 1][$j + 1] + $similarity : 0.0);
            }
        }

        $pairs = [];
        $i = $j = 0;

        while (isset($old[$i], $new[$j])) {
            if ($similarities[$i][$j] >= self::SIMILARITY && $scores[$i][$j] === $scores[$i + 1][$j + 1] + $similarities[$i][$j]) {
                $pairs[] = [$i++, $j++];
            } elseif ($scores[$i][$j] === $scores[$i + 1][$j]) {
                ++$i;
            } else {
                ++$j;
            }
        }

        return $pairs;
    }

    /**
     * Compares the words of two texts, and returns the nodes of both.
     *
     * @return list<Node>
     */
    private function mergeTexts(BlockNode $old, BlockNode $new): array
    {
        $oldTokens = $this->tokenize($old);
        $newTokens = $this->tokenize($new);
        $matches = Sequence::match(array_column($oldTokens, 'signature'), array_column($newTokens, 'signature'));
        $matches[] = [\count($oldTokens), \count($newTokens)];

        /** @var list<array{old: list<array{node: Node, text: null|string, signature: string}>, new: list<array{node: Node, text: null|string, signature: string}>, isChange: bool}> $runs */
        $runs = [];
        $i = $j = 0;

        foreach ($matches as [$oldIndex, $newIndex]) {
            if ($oldIndex > $i || $newIndex > $j) {
                $runs[] = ['old' => \array_slice($oldTokens, $i, $oldIndex - $i), 'new' => \array_slice($newTokens, $j, $newIndex - $j), 'isChange' => true];
            }

            if (isset($newTokens[$newIndex])) {
                $last = array_key_last($runs);

                if (null === $last || $runs[$last]['isChange']) {
                    $runs[] = ['old' => [], 'new' => [], 'isChange' => false];
                    $last = \count($runs) - 1;
                }

                $runs[$last]['old'][] = $oldTokens[$oldIndex];
                $runs[$last]['new'][] = $newTokens[$newIndex];
            }

            [$i, $j] = [$oldIndex + 1, $newIndex + 1];
        }

        // several replaced words in a row are easier to read as a single change
        for ($i = 1; $i < \count($runs) - 1; ++$i) {
            $isReplaced = ([] !== $runs[$i - 1]['old'] || [] !== $runs[$i + 1]['old']) && ([] !== $runs[$i - 1]['new'] || [] !== $runs[$i + 1]['new']);

            if (!$runs[$i]['isChange'] && $isReplaced && array_all($runs[$i]['new'], static fn (array $token): bool => null !== $token['text'] && '' === mb_trim($token['text']))) {
                array_splice($runs, $i - 1, 3, [[
                    'old' => [...$runs[$i - 1]['old'], ...$runs[$i]['old'], ...$runs[$i + 1]['old']],
                    'new' => [...$runs[$i - 1]['new'], ...$runs[$i]['new'], ...$runs[$i + 1]['new']],
                    'isChange' => true,
                ]]);
                --$i;
            }
        }

        $merged = [];

        foreach ($runs as $run) {
            if ($run['isChange']) {
                array_push($merged, ...self::join($run['old'], new Deleted()));
            }

            array_push($merged, ...self::join($run['new'], $run['isChange'] ? new Inserted() : null));
        }

        return $merged;
    }

    /**
     * Compares the lines of two blocks of code.
     *
     * @return list<Node>
     */
    private static function mergeLines(BlockNode $old, BlockNode $new): array
    {
        $oldLines = self::getLines($old);
        $newLines = self::getLines($new);
        $matches = Sequence::match($oldLines, $newLines);
        $matches[] = [\count($oldLines), \count($newLines)];

        /** @var list<array{null|ChangeMark, string}> $lines */
        $lines = [];
        $i = $j = 0;
        $deleted = new Deleted();
        $inserted = new Inserted();

        foreach ($matches as [$oldIndex, $newIndex]) {
            foreach (\array_slice($oldLines, $i, $oldIndex - $i) as $line) {
                $lines[] = [$deleted, $line];
            }

            foreach (\array_slice($newLines, $j, $newIndex - $j) as $line) {
                $lines[] = [$inserted, $line];
            }

            if (isset($newLines[$newIndex])) {
                $lines[] = [null, $newLines[$newIndex]];
            }

            [$i, $j] = [$oldIndex + 1, $newIndex + 1];
        }

        $merged = [];
        $text = '';

        foreach ($lines as $i => [$mark, $line]) {
            $next = $lines[$i + 1] ?? null;
            $text .= $line.(null === $next ? '' : "\n");

            if ('' === $text || (null !== $next && $next[0] === $mark)) {
                continue;
            }

            $node = new Text($text);
            $merged[] = $mark instanceof ChangeMark ? $node->mark($mark) : $node;
            $text = '';
        }

        return $merged;
    }

    /**
     * Returns the words, spaces and other nodes of a text, with a signature which tells the marks too.
     *
     * @return list<array{node: Node, text: null|string, signature: string}>
     */
    private function tokenize(BlockNode $parent): array
    {
        $tokens = [];

        foreach ($parent->getContent() as $node) {
            if (!$node instanceof Text) {
                $tokens[] = ['node' => $node, 'text' => null, 'signature' => $this->sign($node)];

                continue;
            }

            $marks = self::signMarks($node);

            foreach (self::split($node->getText()) as $text) {
                $tokens[] = ['node' => $node, 'text' => $text, 'signature' => $text."\0".$marks];
            }
        }

        return $tokens;
    }

    /**
     * Puts the words of a text together again.
     *
     * @param list<array{node: Node, text: null|string, signature: string}> $tokens
     *
     * @return list<Node>
     */
    private static function join(array $tokens, ?ChangeMark $mark): array
    {
        $nodes = [];
        $text = '';

        foreach ($tokens as $i => ['node' => $node, 'text' => $word]) {
            $text .= $word;
            $next = $tokens[$i + 1]['node'] ?? null;

            if ($node instanceof Text) {
                if ($next === $node) {
                    continue;
                }

                $node = $node->withText($text);
                $text = '';
            } else {
                $node = clone $node;
            }

            $nodes[] = $mark instanceof ChangeMark ? $node->mark($mark) : $node;
        }

        return $nodes;
    }

    /**
     * Copies a node which is in a single version, and marks its texts and the blocks which have none.
     */
    private static function mark(Node $node, ChangeMark $mark): Node
    {
        if (!$node instanceof BlockNode) {
            return (clone $node)->mark($mark);
        }

        return $node->withContent(array_map(static fn (Node $child): Node => self::mark($child, $mark), $node->getContent()));
    }

    /**
     * Tells whether two nodes can be two versions of the same one.
     */
    private static function areComparable(Node $old, Node $new): bool
    {
        return $old instanceof BlockNode && $old->getType() === $new->getType() && $old::class === $new::class;
    }

    /**
     * Tells whether the content of a node is a text, with its inline nodes.
     */
    private static function isText(Node $node): bool
    {
        return $node instanceof Paragraph || $node instanceof Heading || $node instanceof Caption || $node instanceof TaskItem || $node instanceof DecisionItem
            || ($node instanceof UnknownNode && array_any($node->getContent(), static fn (Node $child): bool => $child instanceof InlineNode));
    }

    /**
     * Returns the part of the words two nodes have in common, from 0 to 1.
     */
    private function compareWords(Node $old, Node $new): float
    {
        if (!self::areComparable($old, $new)) {
            return 0.0;
        }

        $oldWords = $this->countWords($old);
        $newWords = $this->countWords($new);
        $total = array_sum($oldWords) + array_sum($newWords);
        $common = 0;

        foreach (array_intersect_key($oldWords, $newWords) as $word => $count) {
            $common += min($count, $newWords[$word]);
        }

        return 0 === $total ? 0.0 : 2 * $common / $total;
    }

    /**
     * @return array<array-key, int>
     */
    private function countWords(Node $node): array
    {
        if (isset($this->words[$node])) {
            return $this->words[$node];
        }

        $words = [];

        foreach ($node instanceof BlockNode ? $node->walk() : [] as $child) {
            if ($child instanceof Text) {
                array_push($words, ...array_filter(self::split($child->getText()), static fn (string $word): bool => 1 === preg_match('/[\p{L}\p{N}]/u', $word)));
            } elseif (!$child instanceof BlockNode) {
                $words[] = $this->sign($child);
            }
        }

        return $this->words[$node] = array_count_values($words);
    }

    /**
     * Returns what two nodes have to share to be the same.
     */
    private function sign(Node $node): string
    {
        return $this->signatures[$node] ??= hash('xxh128', $this->signShell($node)."\0".$this->signContent($node));
    }

    /**
     * Same, without the content of the node.
     */
    private function signShell(Node $node): string
    {
        return $node->getType()."\0".self::signAttributes($node->getAttributes())."\0".self::signMarks($node);
    }

    private function signContent(Node $node): string
    {
        if ($node instanceof Text) {
            return $node->getText();
        }

        $signature = '';
        $marks = null;

        foreach ($node instanceof BlockNode ? $node->getContent() : [] as $child) {
            if (!$child instanceof Text) {
                $signature .= "\0".$this->sign($child);
                $marks = null;

                continue;
            }

            // a text can be split without any visible change
            $childMarks = self::signMarks($child);
            $signature .= ($childMarks === $marks ? '' : "\0".$childMarks."\0").$child->getText();
            $marks = $childMarks;
        }

        return $signature;
    }

    private static function signMarks(Node $node): string
    {
        $marks = array_map(static fn (MarkNode $mark): string => $mark->getType().self::signAttributes($mark->getAttributes()), $node->getMarks());
        sort($marks);

        return implode("\1", $marks);
    }

    /**
     * @param array<array-key, mixed> $attributes
     */
    private static function signAttributes(array $attributes): string
    {
        unset($attributes['localId']);
        ksort($attributes);

        return json_encode($attributes, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    /**
     * @return list<string> words, spaces and other characters
     */
    private static function split(string $text): array
    {
        return false === preg_match_all('/\s+|[\p{L}\p{M}\p{N}_]+|./su', $text, $matches) ? [$text] : $matches[0];
    }

    /**
     * @return list<string>
     */
    private static function getLines(BlockNode $code): array
    {
        $text = implode('', array_map(static fn (Node $node): string => $node instanceof Text ? $node->getText() : '', $code->getContent()));

        return '' === $text ? [] : explode("\n", $text);
    }
}
