<?php

declare(strict_types=1);

namespace DH\Adf\Exporter;

use DH\Adf\Diff\ChangeMark;
use DH\Adf\Diff\Deleted;
use DH\Adf\Node\Block\BlockCard;
use DH\Adf\Node\Block\EmbedCard;
use DH\Adf\Node\Block\Expand;
use DH\Adf\Node\Block\Extension;
use DH\Adf\Node\Block\Rule;
use DH\Adf\Node\Child\Media;
use DH\Adf\Node\Child\NestedExpand;
use DH\Adf\Node\Child\TableCell;
use DH\Adf\Node\Child\TableHeader;
use DH\Adf\Node\Element;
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
use DH\Adf\Node\Mark\Link;
use DH\Adf\Node\MarkNode;
use DH\Adf\Node\Node;

/**
 * Exports a document to a text without any syntax: for a search index, a notification, a summary...
 */
final class PlainTextExporter extends AbstractTextExporter
{
    /**
     * @param bool                                   $includeLinkUrls whether the URL of a link is written after its text
     * @param array<class-string<Element>, \Closure> $renderers       Custom renderers, by class of node or of mark:
     *                                                                `fn (Node $node, string $content, ExporterInterface $exporter): string`
     */
    public function __construct(
        private readonly bool $includeLinkUrls = false,
        array $renderers = [],
    ) {
        parent::__construct(includeMedia: true, renderers: $renderers);
    }

    #[\Override]
    protected function renderInline(array $nodes): string
    {
        $output = '';

        foreach ($nodes as $i => $node) {
            $marks = $node->getMarks();
            $next = ($nodes[$i + 1] ?? null)?->getMarks() ?? [];
            $change = $node->getMark(ChangeMark::class);

            // the texts of a link are exported one by one: its URL comes after the last one
            $marks = array_values(array_filter($marks, fn (MarkNode $mark): bool => ($mark !== $change || $this->hasRenderer($mark)) && (!$mark instanceof Link || !self::hasMark($next, $mark))));
            $content = $this->renderMarks($marks, $this->renderCustom($node, '') ?? $this->renderNode($node, ''), $node);

            // same for the texts of a change
            if ($change instanceof ChangeMark && !$this->hasRenderer($change)) {
                [$start, $end] = self::getDelimiters($change);
                $content = (self::hasMark(($nodes[$i - 1] ?? null)?->getMarks() ?? [], $change) ? '' : $start).$content.(self::hasMark($next, $change) ? '' : $end);
            }

            $output .= $content;
        }

        return $output;
    }

    #[\Override]
    protected function renderGrid(array $rows, bool $hasHeader): string
    {
        return implode("\n", array_map(static fn (array $cells): string => mb_rtrim(implode(' | ', $cells)), $rows));
    }

    #[\Override]
    protected function renderNode(Node $node, string $content): string
    {
        return match (true) {
            $node instanceof Text => $node->getText(),
            $node instanceof Hardbreak => "\n",
            $node instanceof Mention => $node->getText() ?? '@'.$node->getId(),
            $node instanceof Emoji => $node->getText() ?? ':'.$node->getShortName().':',
            $node instanceof Date => $node->getDate()->format('Y-m-d'),
            $node instanceof Status, $node instanceof Placeholder => $node->getText(),
            $node instanceof InlineCard, $node instanceof BlockCard => $this->renderCard($node),
            $node instanceof EmbedCard => $node->getUrl(),
            $node instanceof InlineExtension, $node instanceof Extension => $node->getText() ?? '',
            $node instanceof Media, $node instanceof MediaInline => $node->getAlt() ?? '',
            $node instanceof Rule => '---',
            $node instanceof Expand, $node instanceof NestedExpand => implode("\n\n", array_filter([$node->getTitle() ?? '', $content], static fn (string $text): bool => '' !== $text)),
            $node instanceof TableCell, $node instanceof TableHeader => mb_trim((string) preg_replace('/\s+/', ' ', $content)),
            default => $content,
        };
    }

    #[\Override]
    protected function renderMark(MarkNode $mark, string $content, Node $node): string
    {
        if ($mark instanceof ChangeMark) {
            [$start, $end] = self::getDelimiters($mark);

            return $start.$content.$end;
        }

        return $this->includeLinkUrls && $mark instanceof Link && $mark->getHref() !== $content && self::isSafeUrl($mark->getHref()) ? \sprintf('%s (%s)', $content, $mark->getHref()) : $content;
    }

    /**
     * Returns what is written around a change, as `git diff --word-diff` does.
     *
     * @return array{string, string}
     */
    private static function getDelimiters(ChangeMark $mark): array
    {
        return $mark instanceof Deleted ? ['[-', '-]'] : ['{+', '+}'];
    }

    private function renderCard(BlockCard|InlineCard $card): string
    {
        [$name, $url] = self::describeCard($card);

        return $this->includeLinkUrls && null !== $url && $url !== $name ? \sprintf('%s (%s)', $name, $url) : $name;
    }
}
