<?php

declare(strict_types=1);

namespace DH\Adf\Exporter;

use DH\Adf\Diff\Deleted;
use DH\Adf\Diff\Inserted;
use DH\Adf\Enum\Alignment as AlignmentValue;
use DH\Adf\Enum\MediaLayout;
use DH\Adf\Enum\PanelType;
use DH\Adf\Enum\StatusColor;
use DH\Adf\Enum\TableLayout;
use DH\Adf\Node\Block\BlockCard;
use DH\Adf\Node\Block\Blockquote;
use DH\Adf\Node\Block\BodiedExtension;
use DH\Adf\Node\Block\BulletList;
use DH\Adf\Node\Block\CodeBlock;
use DH\Adf\Node\Block\DecisionList;
use DH\Adf\Node\Block\Document;
use DH\Adf\Node\Block\EmbedCard;
use DH\Adf\Node\Block\Expand;
use DH\Adf\Node\Block\Extension;
use DH\Adf\Node\Block\Heading;
use DH\Adf\Node\Block\LayoutSection;
use DH\Adf\Node\Block\MediaGroup;
use DH\Adf\Node\Block\MediaSingle;
use DH\Adf\Node\Block\OrderedList;
use DH\Adf\Node\Block\Panel;
use DH\Adf\Node\Block\Paragraph;
use DH\Adf\Node\Block\Rule;
use DH\Adf\Node\Block\Table;
use DH\Adf\Node\Block\TaskList;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Child\BlockTaskItem;
use DH\Adf\Node\Child\Caption;
use DH\Adf\Node\Child\DecisionItem;
use DH\Adf\Node\Child\LayoutColumn;
use DH\Adf\Node\Child\ListItem;
use DH\Adf\Node\Child\Media;
use DH\Adf\Node\Child\NestedExpand;
use DH\Adf\Node\Child\TableCell;
use DH\Adf\Node\Child\TableHeader;
use DH\Adf\Node\Child\TableRow;
use DH\Adf\Node\Child\TaskItem;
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
use DH\Adf\Node\Mark\Alignment;
use DH\Adf\Node\Mark\BackgroundColor;
use DH\Adf\Node\Mark\Border;
use DH\Adf\Node\Mark\Breakout;
use DH\Adf\Node\Mark\Code;
use DH\Adf\Node\Mark\Em;
use DH\Adf\Node\Mark\FontSize;
use DH\Adf\Node\Mark\Indentation;
use DH\Adf\Node\Mark\Link;
use DH\Adf\Node\Mark\Strike;
use DH\Adf\Node\Mark\Strong;
use DH\Adf\Node\Mark\Subsup;
use DH\Adf\Node\Mark\TextColor;
use DH\Adf\Node\Mark\Underline;
use DH\Adf\Node\MarkNode;
use DH\Adf\Node\Node;

/**
 * Exports a document to HTML. Every value of the document is escaped, and its URLs and colors are checked.
 */
final class HtmlExporter extends AbstractExporter
{
    /**
     * @param null|string                            $containerClass Class of the `<div>` around a document, or null to export
     *                                                               the content of the document alone
     * @param bool                                   $includeMedia   Whether the images and files are exported
     * @param null|\Closure                          $mediaUrl       Returns the URL of a media hosted by Atlassian, which its
     *                                                               document does not have, or null to leave it out:
     *                                                               `fn (Media|MediaInline $media): ?string`
     * @param array<class-string<Element>, \Closure> $renderers      Custom renderers, by class of node or of mark:
     *                                                               `fn (Node $node, string $content, ExporterInterface $exporter): string`.
     *                                                               The content is the exported one, and the result is
     *                                                               written as is: escape the values of the node.
     */
    public function __construct(
        private readonly ?string $containerClass = 'adf-container',
        bool $includeMedia = false,
        ?\Closure $mediaUrl = null,
        array $renderers = [],
    ) {
        parent::__construct($includeMedia, $mediaUrl, $renderers);
    }

    #[\Override]
    public function export(Node $node): string
    {
        return $this->render($node);
    }

    /**
     * Escapes a value for HTML: between two tags or in a quoted attribute.
     */
    public static function escape(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }

    #[\Override]
    protected function renderContent(BlockNode $node): string
    {
        if (!$node instanceof Table || !$node->isNumberColumnEnabled()) {
            return parent::renderContent($node);
        }

        $output = '';
        $number = 0;

        foreach ($node->getContent() as $row) {
            if (!$row instanceof TableRow) {
                $output .= $this->render($row);

                continue;
            }

            // the rows of headers have no number
            $isHeader = [] !== $row->getContent() && array_all($row->getContent(), static fn (Node $cell): bool => $cell instanceof TableHeader);
            $output .= $this->renderWithContent($row, \sprintf('<td class="adf-table-number">%s</td>', $isHeader ? '' : ++$number).$this->renderContent($row));
        }

        return $output;
    }

    #[\Override]
    protected function renderNode(Node $node, string $content): string
    {
        return match (true) {
            // inline nodes
            $node instanceof Text => self::escapeText($node->getText()),
            $node instanceof Hardbreak => '<br>',
            $node instanceof Mention => self::tag('span', self::escapeText($node->getText() ?? '@'.$node->getId()), ['class' => 'adf-mention']),
            $node instanceof Emoji => self::tag('span', self::escapeText($node->getText() ?? ':'.$node->getShortName().':'), ['class' => 'adf-emoji', 'title' => ':'.$node->getShortName().':']),
            $node instanceof Date => self::tag('time', $node->getDate()->format('Y-m-d'), ['class' => 'adf-date', 'datetime' => $node->getDate()->format('Y-m-d')]),
            $node instanceof Status => $this->renderStatus($node),
            $node instanceof InlineCard => $this->renderCardLink($node, ['class' => 'adf-inline-card']),
            $node instanceof Placeholder => self::tag('span', self::escapeText($node->getText()), ['class' => 'adf-placeholder']),
            $node instanceof InlineExtension => self::tag('span', self::escapeText($node->getText()), ['class' => 'adf-extension', 'data-extension-key' => $node->getExtensionKey()]),
            $node instanceof Media, $node instanceof MediaInline => $this->renderMedia($node),

            // text blocks
            $node instanceof Paragraph => self::tag('p', $content),
            $node instanceof Heading => self::tag('h'.$node->getLevel(), $content),
            $node instanceof CodeBlock => self::tag('pre', self::tag('code', $content, ['class' => null === $node->getLanguage() ? null : 'language-'.$node->getLanguage()])),
            $node instanceof Blockquote => self::tag('blockquote', $content),
            $node instanceof Rule => '<hr>',

            // lists
            $node instanceof BulletList => self::tag('ul', $content),
            $node instanceof OrderedList => self::tag('ol', $content, ['start' => \in_array($node->getOrder(), [null, 1], true) ? null : (string) $node->getOrder()]),
            $node instanceof ListItem => self::tag('li', $content),
            $node instanceof TaskList => $this->renderTaskList($node, $content),
            $node instanceof TaskItem => self::tag('li', self::tag('label', self::checkbox($node->isOpen()).$content), ['class' => 'adf-task']),
            $node instanceof BlockTaskItem => self::tag('li', self::checkbox($node->isOpen()).$content, ['class' => 'adf-task']),
            $node instanceof DecisionList => self::tag('ul', $content, ['class' => 'adf-decision-list']),
            $node instanceof DecisionItem => self::tag('li', $content, ['class' => 'adf-decision']),

            // tables
            $node instanceof Table => $this->renderTable($node, $content),
            $node instanceof TableRow => self::tag('tr', $content),
            $node instanceof TableCell, $node instanceof TableHeader => $this->renderCell($node, $content),

            // other blocks
            $node instanceof Panel => $this->renderPanel($node, $content),
            $node instanceof Expand, $node instanceof NestedExpand => self::tag(
                'details',
                self::tag('summary', self::escapeText($node->getTitle()), ['class' => 'adf-expand-title']).self::tag('div', $content, ['class' => 'adf-expand-body']),
                ['class' => 'adf-expand'],
            ),
            $node instanceof LayoutSection => self::tag('div', $content, ['class' => 'adf-layout', 'style' => 'display: flex']),
            $node instanceof LayoutColumn => self::tag('div', $content, ['class' => 'adf-layout-column', 'style' => self::style([
                'width' => $node->getWidth().'%',
                'align-self' => match ($node->getValign()?->value) {
                    'top' => 'start',
                    'middle' => 'center',
                    'bottom' => 'end',
                    default => null,
                },
            ])]),
            $node instanceof MediaSingle => '' === $content ? '' : self::tag('figure', $content, ['class' => 'adf-mediasingle'.($node->getLayout() instanceof MediaLayout ? ' adf-mediasingle-'.$node->getLayout()->value : '')]),
            $node instanceof Caption => self::tag('figcaption', $content),
            $node instanceof MediaGroup => '' === $content ? '' : self::tag('div', $content, ['class' => 'adf-mediagroup']),
            $node instanceof BlockCard => self::tag('div', $this->renderCardLink($node), ['class' => 'adf-block-card']),
            $node instanceof EmbedCard => self::tag('div', $this->renderLink($node->getUrl(), self::escapeText($node->getUrl())), ['class' => 'adf-embed-card']),
            $node instanceof Extension => self::tag('div', self::escapeText($node->getText()), ['class' => 'adf-extension', 'data-extension-key' => $node->getExtensionKey()]),
            $node instanceof BodiedExtension => self::tag('div', $content, ['class' => 'adf-extension', 'data-extension-key' => $node->getExtensionKey()]),
            $node instanceof Document => null === $this->containerClass ? $content : self::tag('div', $content, ['class' => $this->containerClass]),

            // synchronized and unknown nodes: their content, if any
            default => $content,
        };
    }

    #[\Override]
    protected function renderMark(MarkNode $mark, string $content, Node $node): string
    {
        return match (true) {
            $mark instanceof Strong => self::tag('strong', $content),
            $mark instanceof Em => self::tag('em', $content),
            $mark instanceof Underline => self::tag('u', $content),
            $mark instanceof Strike => self::tag('s', $content),
            $mark instanceof Code => self::tag('code', $content),
            $mark instanceof Subsup => self::tag($mark->getSubType()->value, $content),
            $mark instanceof Link => $this->renderLink($mark->getHref(), $content, ['title' => $mark->getTitle()]),
            $mark instanceof TextColor => self::styled('span', $content, ['color' => self::color($mark->getColor())]),
            $mark instanceof BackgroundColor => self::styled('span', $content, ['background-color' => self::color($mark->getColor())]),
            $mark instanceof Border => self::styled('span', $content, ['border' => null === self::color($mark->getColor()) ? null : \sprintf('%dpx solid %s', $mark->getSize(), $mark->getColor())]),
            $mark instanceof Alignment => self::styled('div', $content, ['text-align' => AlignmentValue::Center === $mark->getAlign() ? 'center' : 'end']),
            $mark instanceof Indentation => self::styled('div', $content, ['margin-inline-start' => \sprintf('%dpx', 30 * $mark->getLevel())]),
            $mark instanceof FontSize => self::tag('div', $content, ['class' => 'adf-font-size-'.$mark->getFontSize()]),
            $mark instanceof Breakout => self::tag('div', $content, ['class' => 'adf-breakout-'.$mark->getMode()->value]),
            $mark instanceof Inserted => self::tag('ins', $content, ['class' => 'adf-inserted']),
            $mark instanceof Deleted => self::tag('del', $content, ['class' => 'adf-deleted']),
            default => $content,
        };
    }

    private function renderStatus(Status $status): string
    {
        $named = StatusColor::tryFrom($status->getColor());

        return self::tag('span', self::escapeText($status->getText()), [
            'class' => 'adf-status adf-status-'.($named->value ?? 'custom'),
            'style' => $named instanceof StatusColor ? null : self::style(['background-color' => self::color($status->getColor())]),
        ]);
    }

    private function renderPanel(Panel $panel, string $content): string
    {
        $type = $panel->getPanelType();
        $icon = PanelType::Custom === $type ? self::escapeText($panel->getPanelIconText() ?? $panel->getPanelIcon()) : PanelIcon::of($type);

        return self::tag(
            'div',
            ('' === $icon ? '' : self::tag('div', self::tag('span', $icon, ['role' => 'img', 'aria-label' => 'Panel '.$type->value]), ['class' => 'adf-panel-icon']))
                .self::tag('div', $content, ['class' => 'adf-panel-content']),
            ['class' => 'adf-panel adf-panel-'.$type->value, 'style' => self::style(['background-color' => self::color($panel->getPanelColor())])],
        );
    }

    private function renderTaskList(TaskList $list, string $content): string
    {
        $output = self::tag('ul', $content, ['class' => 'adf-task-list', 'style' => 'list-style-type: none']);

        // a list cannot be the child of another one in HTML
        return $list->getParent() instanceof TaskList ? self::tag('li', $output) : $output;
    }

    private function renderTable(Table $table, string $content): string
    {
        return self::tag('table', self::tag('tbody', $content), [
            'class' => 'adf-table'.($table->getLayout() instanceof TableLayout ? ' adf-table-'.$table->getLayout()->value : ''),
            'style' => self::style(['width' => null === $table->getWidth() ? null : $table->getWidth().'px']),
        ]);
    }

    private function renderCell(TableCell|TableHeader $cell, string $content): string
    {
        $colwidth = $cell->getColwidth();

        return self::tag($cell instanceof TableHeader ? 'th' : 'td', $content, [
            'colspan' => null === $cell->getColspan() ? null : (string) $cell->getColspan(),
            'rowspan' => null === $cell->getRowspan() ? null : (string) $cell->getRowspan(),
            'style' => self::style([
                'background-color' => self::color($cell->getBackground()),
                'width' => null === $colwidth || [] === $colwidth ? null : array_sum($colwidth).'px',
                'vertical-align' => $cell->getValign()?->value,
            ]),
        ]);
    }

    private function renderMedia(Media|MediaInline $media): string
    {
        $url = $this->getMediaUrl($media);

        if (null === $url) {
            return '';
        }

        return \sprintf('<img%s>', self::attributes([
            'class' => 'adf-media',
            'src' => $url,
            'alt' => (string) $media->getAlt(),
            'width' => null === $media->getWidth() ? null : (string) round($media->getWidth()),
            'height' => null === $media->getHeight() ? null : (string) round($media->getHeight()),
        ]));
    }

    /**
     * @param array<string, null|string> $attributes
     */
    private function renderCardLink(BlockCard|InlineCard $card, array $attributes = []): string
    {
        [$name, $url] = self::describeCard($card);

        return null === $url ? self::tag('span', self::escapeText($name), $attributes) : $this->renderLink($url, self::escapeText($name), $attributes);
    }

    /**
     * Exports a link, or its content alone when its URL is not safe.
     *
     * @param array<string, null|string> $attributes
     */
    private function renderLink(string $url, string $content, array $attributes = []): string
    {
        return self::isSafeUrl($url) ? self::tag('a', $content, ['href' => $url] + $attributes) : $content;
    }

    private static function checkbox(bool $isOpen): string
    {
        return \sprintf('<input class="adf-task-checkbox" type="checkbox" disabled%s>', $isOpen ? '' : ' checked');
    }

    /**
     * @param array<string, null|string> $styles
     */
    private static function styled(string $name, string $content, array $styles): string
    {
        $style = self::style($styles);

        return null === $style ? $content : self::tag($name, $content, ['style' => $style]);
    }

    /**
     * @param array<string, null|string> $attributes the null ones are left out
     */
    private static function tag(string $name, string $content, array $attributes = []): string
    {
        return \sprintf('<%1$s%2$s>%3$s</%1$s>', $name, self::attributes($attributes), $content);
    }

    /**
     * @param array<string, null|string> $attributes
     */
    private static function attributes(array $attributes): string
    {
        $output = '';

        foreach ($attributes as $name => $value) {
            if (null !== $value) {
                $output .= \sprintf(' %s="%s"', $name, self::escape($value));
            }
        }

        return $output;
    }

    /**
     * @param array<string, null|string> $styles the null ones are left out
     */
    private static function style(array $styles): ?string
    {
        $declarations = [];

        foreach ($styles as $property => $value) {
            if (null !== $value) {
                $declarations[] = $property.': '.$value;
            }
        }

        return [] === $declarations ? null : implode('; ', $declarations);
    }

    /**
     * Returns a color when it is a CSS color and nothing else: it is written in a style attribute.
     */
    private static function color(?string $color): ?string
    {
        return null !== $color && 1 === preg_match('/^(?:#[0-9a-f]{3,8}|[a-z]+|(?:rgb|hsl)a?\([0-9a-z\s.,%\/+-]+\)|var\(--[a-z0-9-]+(?:,\s*#[0-9a-f]{3,8})?\))$/iD', $color) ? $color : null;
    }

    private static function escapeText(?string $text): string
    {
        return htmlspecialchars((string) $text, ENT_NOQUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}
