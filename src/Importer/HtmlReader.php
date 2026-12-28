<?php

declare(strict_types=1);

namespace DH\Adf\Importer;

use DH\Adf\Enum\Alignment;
use DH\Adf\Enum\MediaLayout;
use DH\Adf\Enum\PanelType;
use DH\Adf\Enum\SubsupType;
use DH\Adf\Enum\TableLayout;
use DH\Adf\Enum\TaskState;
use DH\Adf\Node\Block\BlockCard;
use DH\Adf\Node\Block\Blockquote;
use DH\Adf\Node\Block\BulletList;
use DH\Adf\Node\Block\CodeBlock;
use DH\Adf\Node\Block\DecisionList;
use DH\Adf\Node\Block\Document;
use DH\Adf\Node\Block\EmbedCard;
use DH\Adf\Node\Block\Expand;
use DH\Adf\Node\Block\Heading;
use DH\Adf\Node\Block\LayoutSection;
use DH\Adf\Node\Block\MediaSingle;
use DH\Adf\Node\Block\OrderedList;
use DH\Adf\Node\Block\Panel;
use DH\Adf\Node\Block\Paragraph;
use DH\Adf\Node\Block\Rule;
use DH\Adf\Node\Block\Table;
use DH\Adf\Node\Block\TaskList;
use DH\Adf\Node\Child\Caption;
use DH\Adf\Node\Child\DecisionItem;
use DH\Adf\Node\Child\LayoutColumn;
use DH\Adf\Node\Child\ListItem;
use DH\Adf\Node\Child\Media;
use DH\Adf\Node\Child\TableCell;
use DH\Adf\Node\Child\TableHeader;
use DH\Adf\Node\Child\TableRow;
use DH\Adf\Node\Child\TaskItem;
use DH\Adf\Node\Inline\Date;
use DH\Adf\Node\Inline\Emoji;
use DH\Adf\Node\Inline\Hardbreak;
use DH\Adf\Node\Inline\InlineCard;
use DH\Adf\Node\Inline\Status;
use DH\Adf\Node\Inline\Text;
use DH\Adf\Node\InlineNode;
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
use DH\Adf\Url;
use Dom\Element;
use Dom\HTMLDocument;
use Dom\HTMLElement;

/**
 * Reads the elements of an HTML page as the nodes of a document.
 *
 * @internal
 */
final readonly class HtmlReader
{
    /**
     * Written after the bracket of a text which looks like the marker of an alert, and removed from the texts. It is a
     * private use character.
     */
    public const string ESCAPE = "\u{E001}";

    /** Lists beyond this depth are read as paragraphs: json_encode() refuses more than 512 levels. */
    private const int MAX_LIST_DEPTH = 50;

    /** Elements whose content is not a text to read. */
    private const array SKIPPED_TAGS = [
        'audio', 'canvas', 'datalist', 'head', 'iframe', 'input', 'noembed', 'noframes', 'noscript', 'object', 'script', 'select', 'style', 'svg',
        'template', 'textarea', 'title', 'video',
    ];

    /** Elements which start a new line. */
    private const array BLOCK_TAGS = [
        'address', 'article', 'aside', 'body', 'caption', 'center', 'dd', 'dialog', 'div', 'dl', 'dt', 'fieldset', 'figcaption', 'footer', 'form', 'header',
        'hgroup', 'legend', 'li', 'main', 'nav', 'p', 'search', 'section', 'summary', 'tbody', 'td', 'tfoot', 'th', 'thead', 'tr',
    ];

    private const array ALERTS = [
        'note' => PanelType::Info,
        'tip' => PanelType::Tip,
        'important' => PanelType::Note,
        'warning' => PanelType::Warning,
        'caution' => PanelType::Error,
    ];

    /**
     * @param array<string, \Closure> $readers
     * @param bool                    $isMarkdown whether the HTML comes from Markdown: the alerts of GitHub are read, and the
     *                                            empty header Markdown requires in a table is left out
     */
    public function __construct(
        private bool $includeMedia,
        private array $readers,
        private bool $isMarkdown = false,
    ) {}

    public function read(string $html): Document
    {
        $body = HTMLDocument::createFromString($html, LIBXML_NOERROR, 'UTF-8')->body;

        return new Document()->append(...Fitter::fit($body instanceof HTMLElement ? $this->readBlocks($body, new Context()) : [], new Document()));
    }

    /**
     * @return list<Node>
     */
    private function readBlocks(\Dom\Node $parent, Context $context): array
    {
        $flow = new Flow();
        $this->readChildren($parent, $context, $flow);

        return $flow->getBlocks($context->alignment);
    }

    private function readChildren(\Dom\Node $parent, Context $context, Flow $flow): void
    {
        for ($child = $parent->firstChild; $child instanceof \Dom\Node; $child = $child->nextSibling) {
            $this->readNode($child, $context, $flow);
        }
    }

    private function readNode(\Dom\Node $node, Context $context, Flow $flow): void
    {
        if ($node instanceof \Dom\Text) {
            $flow->addText($this->unescape($node->data), $context->getTextMarks(), $context->has(Code::class));

            return;
        }

        if (!$node instanceof Element) {
            return;
        }

        $nodes = $this->readCustom($node);

        if (null === $nodes) {
            $this->readElement($node, $context, $flow);

            return;
        }

        foreach ($nodes as $custom) {
            if ($custom instanceof InlineNode) {
                $flow->addInline($custom);
            } else {
                $flow->addBlocks($context->alignment, $custom);
            }
        }
    }

    /**
     * Reads an element with the reader given for it, if any.
     *
     * @return null|list<Node>
     */
    private function readCustom(Element $element): ?array
    {
        foreach ($this->readers as $selector => $reader) {
            $nodes = $element->matches($selector) ? $reader($element) : null;

            if (null === $nodes) {
                continue;
            }

            $list = [];

            foreach (\is_array($nodes) ? $nodes : [$nodes] as $node) {
                $list[] = $node instanceof Node ? $node : throw new \UnexpectedValueException(\sprintf('The reader of "%s" has to return a node, a list of nodes or null.', $selector));
            }

            return $list;
        }

        return null;
    }

    private function readElement(Element $element, Context $context, Flow $flow): void
    {
        $tag = $element->localName;
        $style = Style::of($element);

        if (\in_array($tag, self::SKIPPED_TAGS, true) || $element->hasAttribute('hidden') || 'none' === $style->get('display')) {
            return;
        }

        if ('br' === $tag) {
            $flow->addInline(new Hardbreak());

            return;
        }

        if ('img' === $tag) {
            $this->readImage($element, $context, $flow);

            return;
        }

        $inner = $this->align($element, $style, $context);
        $inline = $this->readInlineNode($element, $style);

        if ($inline instanceof InlineNode) {
            $flow->addInline($inline);

            return;
        }

        $blocks = $this->readBlock($element, $style, $inner);

        if (null !== $blocks) {
            $flow->addBlocks($context->alignment, ...$blocks);
        } elseif (\in_array($tag, self::BLOCK_TAGS, true)) {
            $flow->endParagraph($context->alignment);
            $inner = $this->mark($element, $style, $inner, false);
            $this->readChildren($element, $inner, $flow);
            $flow->endParagraph($inner->alignment);
        } else {
            $this->readChildren($element, $this->mark($element, $style, $context, true), $flow);
        }
    }

    /**
     * Reads an element which is a block of its own, or returns null for the other ones.
     *
     * @return null|list<Node>
     */
    private function readBlock(Element $element, Style $style, Context $context): ?array
    {
        return match ($element->localName) {
            'h1', 'h2', 'h3', 'h4', 'h5', 'h6' => $this->readHeading($element, $this->mark($element, $style, $context, false)),
            'ul', 'ol', 'menu' => $this->readList($element, $this->mark($element, $style, $context, false)),
            'blockquote' => $this->readQuote($element, $context->align(null)),
            'pre' => [$this->readCode($element)],
            'hr' => [new Rule()],
            'table' => $this->readTable($element, $style, $context->align(null)),
            'details' => [$this->readDetails($element, $context->align(null))],
            'figure' => $this->readFigure($element, $context->align(null)),
            'div' => $this->readClass($element, $style, $context->align(null)),
            default => null,
        };
    }

    /**
     * Reads the classes the HtmlExporter gives to the elements HTML does not have, and the alerts of GitHub.
     *
     * @return null|list<Node>
     */
    private function readClass(Element $element, Style $style, Context $context): ?array
    {
        $classes = $element->classList;

        if ($classes->contains('adf-panel')) {
            $type = PanelType::tryFrom($this->getClassSuffix($element, 'adf-panel-') ?? '') ?? PanelType::Info;
            $icon = PanelType::Custom === $type ? mb_trim($element->querySelector('.adf-panel-icon')->textContent ?? '') : '';
            $color = $style->getColor('background-color');

            return $this->createPanels($element->querySelector('.adf-panel-content') ?? $element, $context, static fn (): Panel => new Panel($type, panelIconText: '' === $icon ? null : $icon, panelColor: $color));
        }

        $alert = $classes->contains('markdown-alert') ? $this->getClassSuffix($element, 'markdown-alert-') : null;

        if (isset(self::ALERTS[$alert ?? ''])) {
            $element->querySelector('.markdown-alert-title')?->remove();

            return $this->createPanels($element, $context, static fn (): Panel => new Panel(self::ALERTS[$alert]));
        }

        if ($classes->contains('adf-layout')) {
            return $this->readLayout($element, $context);
        }

        if ($classes->contains('adf-block-card') || $classes->contains('adf-embed-card')) {
            $url = $this->getUrl($element->querySelector('a'), 'href');

            return null === $url ? null : [$classes->contains('adf-block-card') ? new BlockCard($url) : new EmbedCard($url)];
        }

        return null;
    }

    private function readInlineNode(Element $element, Style $style): ?InlineNode
    {
        $classes = $element->classList;
        $text = $this->getText($element);

        return match (true) {
            !str_contains($element->className, 'adf-') || '' === $text => null,
            $classes->contains('adf-status') => new Status($text, $style->getColor('background-color') ?? match ($color = $this->getClassSuffix($element, 'adf-status-')) {
                'purple', 'blue', 'red', 'yellow', 'green' => $color,
                default => 'neutral',
            }),
            $classes->contains('adf-emoji') => $this->readEmoji($element, $text),
            $classes->contains('adf-date') => $this->readDate($element),
            $classes->contains('adf-inline-card') => null === ($url = $this->getUrl($element, 'href')) ? null : new InlineCard($url),
            default => null,
        };
    }

    private function readEmoji(Element $element, string $text): ?Emoji
    {
        $name = $element->getAttribute('title') ?? '';

        return 1 === preg_match('/^:[^:\s]+:$/D', $name) ? new Emoji($name, text: $name === $text ? null : $text) : null;
    }

    private function readDate(Element $element): ?Date
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $element->getAttribute('datetime') ?? '', new \DateTimeZone('UTC'));

        return false === $date ? null : new Date($date);
    }

    /**
     * @return list<Node>
     */
    private function readHeading(Element $element, Context $context): array
    {
        $level = (int) mb_substr($element->localName, 1);

        // an image in a heading goes between two of them
        return array_map(
            static fn (Node $block): Node => $block instanceof Paragraph ? new Heading($level)->append(...$block->getContent())->mark(...$block->getMarks()) : $block,
            $this->readBlocks($element, $context),
        );
    }

    /**
     * @return list<Node>
     */
    private function readQuote(Element $element, Context $context): array
    {
        $alert = $this->isMarkdown ? $this->takeAlert($element) : null;

        if ($alert instanceof PanelType) {
            return $this->createPanels($element, $context, static fn (): Panel => new Panel($alert));
        }

        $blocks = Fitter::fit($this->readBlocks($element, $context), new Blockquote());

        return [] === $blocks ? [] : Fitter::wrap(static fn (): Blockquote => new Blockquote(), $blocks);
    }

    /**
     * Removes the marker of a GitHub alert, `[!NOTE]` alone on the first line of a quote, and returns the type of its panel.
     */
    private function takeAlert(Element $element): ?PanelType
    {
        $first = $element->firstElementChild;
        $text = $first?->firstChild;

        if ('p' !== $first?->localName || !$text instanceof \Dom\Text) {
            return null;
        }

        $next = $text->nextSibling;
        $isBreak = $next instanceof Element && 'br' === $next->localName;

        if (1 !== preg_match('/^\s*\[!(\w+)\][ \t]*(\n|$)/D', $text->data, $matches) || ('' === $matches[2] && $next instanceof \Dom\Node && !$isBreak)) {
            return null;
        }

        $alert = self::ALERTS[mb_strtolower($matches[1])] ?? null;

        if ($alert instanceof PanelType) {
            $text->data = mb_substr($text->data, mb_strlen($matches[0]));

            if ('' === $matches[2] && $isBreak) {
                $next->remove();
            }
        }

        return $alert;
    }

    /**
     * @param \Closure(): Panel $create
     *
     * @return list<Node>
     */
    private function createPanels(Element $element, Context $context, \Closure $create): array
    {
        return Fitter::wrap($create, $this->readBlocks($element, $context));
    }

    private function readCode(Element $element): CodeBlock
    {
        // the line breaks of some editors
        foreach ($element->querySelectorAll('br') as $break) {
            $break->replaceWith("\n");
        }

        $text = mb_rtrim($this->unescape($element->textContent ?? ''), "\n");
        $block = new CodeBlock($this->getLanguage($element));

        return '' === $text ? $block : $block->append(new Text($text));
    }

    private function getLanguage(Element $element): ?string
    {
        foreach ([$element->querySelector('code'), $element, $element->parentElement] as $candidate) {
            if (!$candidate instanceof Element) {
                continue;
            }

            $language = $candidate->getAttribute('data-language');

            foreach (['language-', 'lang-', 'highlight-source-'] as $prefix) {
                $language ??= $this->getClassSuffix($candidate, $prefix);
            }

            if (null !== $language && '' !== $language) {
                return $language;
            }
        }

        return null;
    }

    private function readDetails(Element $element, Context $context): Expand
    {
        $title = null;

        for ($child = $element->firstElementChild; $child instanceof Element; $child = $child->nextElementSibling) {
            if ('summary' === $child->localName) {
                $title = $this->getText($child);
                $child->remove();

                break;
            }
        }

        return Fitter::fill(new Expand('' === $title ? null : $title), $this->readBlocks($element, $context));
    }

    /**
     * @return null|list<Node>
     */
    private function readLayout(Element $element, Context $context): ?array
    {
        $columns = [];

        for ($child = $element->firstElementChild; $child instanceof Element; $child = $child->nextElementSibling) {
            if ($child->classList->contains('adf-layout-column')) {
                $columns[] = $child;
            }
        }

        // what the schema allows
        if (\count($columns) < 2 || \count($columns) > 3) {
            return null;
        }

        $layout = new LayoutSection();

        foreach ($columns as $column) {
            $style = Style::of($column);
            $valign = match ($style->get('align-self')) {
                'start' => 'top',
                'center' => 'middle',
                'end' => 'bottom',
                default => null,
            };
            $width = min(100, $style->getNumber('width', '%') ?? round(100 / \count($columns), 2));
            $layout->append(Fitter::fill(new LayoutColumn($width, $valign), $this->readBlocks($column, $context)));
        }

        return [$layout];
    }

    /**
     * @return list<Node>
     */
    private function readFigure(Element $element, Context $context): array
    {
        $caption = $element->querySelector('figcaption');
        $caption?->remove();
        $blocks = $this->readBlocks($element, $context);
        $captionBlocks = $caption instanceof Element ? $this->readBlocks($caption, $context) : [];

        if (1 !== \count($blocks) || !$blocks[0] instanceof MediaSingle) {
            return [...$blocks, ...$captionBlocks];
        }

        $media = new MediaSingle(MediaLayout::tryFrom($this->getClassSuffix($element, 'adf-mediasingle-') ?? '') ?? MediaLayout::Center)->append(...$blocks[0]->getContent());
        $line = Fitter::toLines($captionBlocks);

        if (null === $line || !array_all($line, new Caption()->accepts(...))) {
            return [$media, ...$captionBlocks];
        }

        return [[] === $line ? $media : $media->append(new Caption()->append(...$line))];
    }

    private function readImage(Element $element, Context $context, Flow $flow): void
    {
        $alt = mb_trim($element->getAttribute('alt') ?? '');
        $url = $this->getUrl($element, 'src');
        $url = null !== $url && str_starts_with($url, '//') ? 'https:'.$url : $url;
        $width = $this->getNumber($element, 'width');
        $height = $this->getNumber($element, 'height');

        // Jira and Confluence can only show an image of the web; GitHub and others write the emojis as images
        if (!$this->includeMedia || null === $url || 1 !== preg_match('~^https?://~i', $url) || $element->classList->contains('emoji')) {
            $flow->addText($alt, $context->getTextMarks());

            return;
        }

        // an image which tells that an email was read
        if (1 === $width && 1 === $height) {
            return;
        }

        $media = Media::external($url, '' === $alt ? null : $alt, $width, $height);
        $link = array_find($context->marks, static fn (MarkNode $mark): bool => $mark instanceof Link);

        if ($link instanceof Link) {
            $media->mark($link);
        }

        $flow->addBlocks($context->alignment, new MediaSingle(MediaLayout::Center)->append($media));
    }

    /**
     * @return list<Node>
     */
    private function readList(Element $element, Context $context): array
    {
        $isTooDeep = $context->depth >= self::MAX_LIST_DEPTH;
        $context = $context->inList();

        /** @var list<array{list<Node>, null|TaskState}> $items */
        $items = [];

        for ($child = $element->firstChild; $child instanceof \Dom\Node; $child = $child->nextSibling) {
            if ($child instanceof Element && 'li' === $child->localName && null === $this->readCustom($child)) {
                $items[] = [$this->readBlocks($child, $this->mark($child, Style::of($child), $context, false)), $this->getTaskState($child)];

                continue;
            }

            $flow = new Flow();
            $this->readNode($child, $context, $flow);
            $blocks = $flow->getBlocks(null);

            if ([] === $blocks) {
                continue;
            }

            // some editors write a nested list after its item
            $last = array_key_last($items);

            if (null !== $last && $child instanceof Element && \in_array($child->localName, ['ul', 'ol'], true)) {
                $items[$last] = [[...$items[$last][0], ...$blocks], $items[$last][1]];
            } else {
                $items[] = [$blocks, null];
            }
        }

        if ($isTooDeep) {
            return array_merge(...array_map(static fn (array $item): array => $item[0], $items));
        }

        if ('ol' !== $element->localName) {
            $list = $element->classList->contains('adf-decision-list') ? $this->createDecisionList($items) : $this->createTaskList($items);

            if (null !== $list) {
                return [$list];
            }
        }

        return $this->createLists($items, 'ol' === $element->localName ? max(0, (int) ($element->getAttribute('start') ?? 1)) : null);
    }

    /**
     * @param list<array{list<Node>, null|TaskState}> $items
     */
    private function createDecisionList(array $items): ?DecisionList
    {
        $list = new DecisionList();

        foreach ($items as [$blocks]) {
            $line = Fitter::toLines($blocks);

            if (null === $line) {
                return null;
            }

            $list->append(new DecisionItem()->append(...$line));
        }

        return [] === $items ? null : $list;
    }

    /**
     * Creates a list of tasks, or returns null when an item is not a task or has more than texts and tasks.
     *
     * @param list<array{list<Node>, null|TaskState}> $items
     */
    private function createTaskList(array $items): ?TaskList
    {
        $list = new TaskList();
        $hasTask = false;

        foreach ($items as [$blocks, $state]) {
            $nested = [];

            while ([] !== $blocks && $blocks[array_key_last($blocks)] instanceof TaskList) {
                array_unshift($nested, array_pop($blocks));
            }

            $line = Fitter::toLines($blocks);

            if (null === $line || (null === $state && ([] !== $line || [] === $nested))) {
                return null;
            }

            if (null !== $state) {
                $list->append(new TaskItem($state)->append(...$line));
                $hasTask = true;
            }

            $list->append(...$nested);
        }

        return $hasTask ? $list : null;
    }

    /**
     * Creates a list. The blocks an item cannot contain, a table for example, go after the item, and the list goes on after
     * them.
     *
     * @param list<array{list<Node>, null|TaskState}> $items
     * @param null|int                                $order number of the first item of a numbered list
     *
     * @return list<Node>
     */
    private function createLists(array $items, ?int $order): array
    {
        $output = [];
        $list = null;

        foreach ($items as $index => [$blocks, $state]) {
            if (null !== $state) {
                $text = $blocks[0] ?? null;
                $line = $text instanceof Paragraph ? $text->getContent() : [];
                $blocks = [new TaskList()->append(new TaskItem($state)->append(...$line)), ...\array_slice($blocks, $text instanceof Paragraph ? 1 : 0)];
            }

            $item = new ListItem();
            $blocks = Fitter::fit($blocks, $item);
            $count = 0;

            while (isset($blocks[$count]) && $item->accepts($blocks[$count])) {
                ++$count;
            }

            if ($count > 0 || [] === $blocks) {
                if (null === $list) {
                    $number = null === $order || 1 === $order + $index ? null : $order + $index;
                    $output[] = $list = null === $order ? new BulletList() : new OrderedList($number);
                }

                $list->append($item->append(...([] === $blocks ? [new Paragraph()] : \array_slice($blocks, 0, $count))));
            }

            if ($count < \count($blocks)) {
                $output = [...$output, ...\array_slice($blocks, $count)];
                $list = null;
            }
        }

        return $output;
    }

    /**
     * Returns the state of the task an item is, or null when it is not a task.
     */
    private function getTaskState(Element $item): ?TaskState
    {
        $checkbox = $this->findCheckbox($item);

        if ($checkbox instanceof Element) {
            return $checkbox->hasAttribute('checked') ? TaskState::Done : TaskState::Todo;
        }

        return match ($item->getAttribute('data-checked')) {
            'true' => TaskState::Done,
            'false' => TaskState::Todo,
            default => null,
        };
    }

    /**
     * Returns the checkbox an item starts with, false when it starts with something else, or null when it is empty.
     */
    private function findCheckbox(\Dom\Node $parent): Element|false|null
    {
        for ($child = $parent->firstChild; $child instanceof \Dom\Node; $child = $child->nextSibling) {
            if ($child instanceof \Dom\Text && '' !== mb_trim($child->data)) {
                return false;
            }

            if (!$child instanceof Element) {
                continue;
            }

            if ('input' === $child->localName) {
                return 'checkbox' === mb_strtolower($child->getAttribute('type') ?? '') ? $child : false;
            }

            $found = \in_array($child->localName, ['ul', 'ol', 'img', 'table', 'pre'], true) ? false : $this->findCheckbox($child);

            if (null !== $found) {
                return $found;
            }
        }

        return null;
    }

    /**
     * @return list<Node>
     */
    private function readTable(Element $element, Style $style, Context $context): array
    {
        $captions = [];
        $rows = [];

        for ($child = $element->firstElementChild; $child instanceof Element; $child = $child->nextElementSibling) {
            if ('caption' === $child->localName) {
                $captions = [...$captions, ...$this->readBlocks($child, $context)];
            } elseif (\in_array($child->localName, ['thead', 'tbody', 'tfoot'], true)) {
                for ($row = $child->firstElementChild; $row instanceof Element; $row = $row->nextElementSibling) {
                    $rows[] = $row;
                }
            } else {
                $rows[] = $child;
            }
        }

        $hasNumbers = false;
        $output = [];

        foreach ($rows as $row) {
            $cells = [];

            for ($cell = $row->firstElementChild; $cell instanceof Element; $cell = $cell->nextElementSibling) {
                if ($cell->classList->contains('adf-table-number')) {
                    $hasNumbers = true;
                } elseif ('td' === $cell->localName || 'th' === $cell->localName) {
                    $cells[] = $cell;
                }
            }

            $isEmptyHeader = $this->isMarkdown && [] === $output && \count($rows) > 1 && array_all($cells, fn (Element $cell): bool => 'th' === $cell->localName && '' === $this->getText($cell) && !$cell->firstElementChild instanceof Element);

            if ([] !== $cells && !$isEmptyHeader) {
                $output[] = new TableRow()->append(...array_map(fn (Element $cell): Node => $this->readCell($cell, $context), $cells));
            }
        }

        if ([] === $output) {
            return $captions;
        }

        $table = new Table(TableLayout::tryFrom($this->getClassSuffix($element, 'adf-table-') ?? ''), $hasNumbers ? true : null, $element->classList->contains('adf-table') ? $style->getNumber('width', 'px') : null);

        return [...$captions, $table->append(...$output)];
    }

    /**
     * @return TableCell<Node>|TableHeader<Node>
     */
    private function readCell(Element $element, Context $context): TableCell|TableHeader
    {
        $style = Style::of($element);
        $background = $style->getBackground() ?? Style::toHexadecimal($element->getAttribute('bgcolor') ?? '');
        $arguments = [
            '#ffffff' === $background ? null : $background,
            $this->getSpan($element, 'colspan'),
            $this->getSpan($element, 'rowspan'),
            null,
            match ($style->get('vertical-align')) {
                'top' => 'top',
                'middle' => 'middle',
                'bottom' => 'bottom',
                default => null,
            },
        ];
        $context = $this->mark($element, $style, $this->align($element, $style, $context), false);

        return Fitter::fill('th' === $element->localName ? new TableHeader(...$arguments) : new TableCell(...$arguments), $this->readBlocks($element, $context));
    }

    private function getSpan(Element $element, string $attribute): ?int
    {
        // the limit of the browsers
        $span = min(1_000, (int) ($element->getAttribute($attribute) ?? 1));

        return $span > 1 ? $span : null;
    }

    private function align(Element $element, Style $style, Context $context): Context
    {
        $value = $style->get('text-align');
        $value = '' === $value ? mb_strtolower($element->getAttribute('align') ?? '') : $value;

        return match (true) {
            'center' === $value || 'center' === $element->localName => $context->align(Alignment::Center),
            'right' === $value, 'end' === $value => $context->align(Alignment::End),
            '' !== $value => $context->align(null),
            default => $context,
        };
    }

    /**
     * Adds the marks an element gives to its texts, from its name and from its style.
     */
    private function mark(Element $element, Style $style, Context $context, bool $isInline): Context
    {
        $mark = match ($element->localName) {
            'b', 'strong', 'dt' => new Strong(),
            'i', 'em', 'cite', 'dfn', 'var' => new Em(),
            'u', 'ins' => new Underline(),
            's', 'del', 'strike' => new Strike(),
            'code', 'kbd', 'samp', 'tt' => new Code(),
            'sub' => new Subsup(SubsupType::Sub),
            'sup' => new Subsup(SubsupType::Sup),
            'mark' => new BackgroundColor('#ffff00'),
            'a' => $this->readLink($element),
            default => null,
        };
        $context = $mark instanceof MarkNode ? $context->with($mark) : $context;

        $context = match (1) {
            preg_match('/^(?:bold|bolder|[6-9]00)$/D', $style->get('font-weight')) => $context->has(Strong::class) ? $context : $context->with(new Strong()),
            preg_match('/^(?:normal|lighter|[1-5]00)$/D', $style->get('font-weight')) => $context->without(Strong::class),
            default => $context,
        };
        $context = match ($style->get('font-style')) {
            'italic', 'oblique' => $context->has(Em::class) ? $context : $context->with(new Em()),
            'normal' => $context->without(Em::class),
            default => $context,
        };

        $decoration = $style->get('text-decoration').' '.$style->get('text-decoration-line');

        // the links are already underlined
        if (str_contains($decoration, 'underline') && !$context->has(Underline::class) && !$context->has(Link::class)) {
            $context = $context->with(new Underline());
        }

        if (str_contains($decoration, 'line-through') && !$context->has(Strike::class)) {
            $context = $context->with(new Strike());
        }

        $color = $style->getColor('color') ?? ('font' === $element->localName ? Style::toHexadecimal($element->getAttribute('color') ?? '') : null);

        // the editors write their default colors everywhere: they would not be readable in dark mode
        if (null !== $color) {
            $context = '#000000' === $color ? $context->without(TextColor::class) : $context->with(new TextColor($color));
        }

        if (!$isInline) {
            return $context;
        }

        $background = $style->getBackground();

        if (null !== $background) {
            $context = '#ffffff' === $background ? $context->without(BackgroundColor::class) : $context->with(new BackgroundColor($background));
        }

        return match ($style->get('vertical-align')) {
            'sub' => $context->with(new Subsup(SubsupType::Sub)),
            'super' => $context->with(new Subsup(SubsupType::Sup)),
            default => $context,
        };
    }

    private function readLink(Element $element): ?Link
    {
        $url = $this->getUrl($element, 'href');
        $title = $element->getAttribute('title');

        return null === $url ? null : new Link($url, '' === $title ? null : $title);
    }

    /**
     * Returns the URL of an element, or null when it is missing or not safe.
     */
    private function getUrl(?Element $element, string $attribute): ?string
    {
        // what the browsers remove
        $url = (string) preg_replace('/^[\x00-\x20]+|[\t\r\n]+|[\x00-\x20]+$/D', '', $element?->getAttribute($attribute) ?? '');

        return '' !== $url && Url::isSafe($url) ? $url : null;
    }

    private function getNumber(Element $element, string $attribute): ?int
    {
        return 1 === preg_match('/^\s*([1-9]\d{0,5})(?:\.\d+)?(?:px)?\s*$/D', $element->getAttribute($attribute) ?? '', $matches) ? (int) $matches[1] : null;
    }

    private function unescape(string $text): string
    {
        return $this->isMarkdown ? str_replace(self::ESCAPE, '', $text) : $text;
    }

    private function getText(Element $element): string
    {
        return mb_trim((string) preg_replace('/\s+/', ' ', $element->textContent ?? ''));
    }

    /**
     * Returns the end of the first class which starts with a prefix.
     */
    private function getClassSuffix(Element $element, string $prefix): ?string
    {
        return 1 === preg_match('/(?:^|\s)'.preg_quote($prefix, '/').'(\S+)/', $element->className, $matches) ? $matches[1] : null;
    }
}
