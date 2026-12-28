<?php

declare(strict_types=1);

namespace DH\Adf\Template;

use DH\Adf\Node\Block\CodeBlock;
use DH\Adf\Node\Block\Document;
use DH\Adf\Node\Block\Paragraph;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Element;
use DH\Adf\Node\Inline\Hardbreak;
use DH\Adf\Node\Inline\Text;
use DH\Adf\Node\InlineNode;
use DH\Adf\Node\MarkNode;
use DH\Adf\Node\Node;

/**
 * Document with variables, such as `{{ client }}`, in its texts and in its attributes.
 *
 * @phpstan-type Value null|float|int|list<Node>|Node|string|\Stringable
 */
final readonly class Template
{
    private const string VARIABLE = '/\{\{\s*([\p{L}_][\p{L}\p{N}_.-]*)\s*\}\}/u';

    /**
     * Attributes which are a URL.
     */
    private const array URLS = ['href', 'url'];

    private Document $document;

    /** @var list<string> */
    private array $variables;

    /**
     * @param Document $document Document with the variables, which is not changed
     */
    public function __construct(Document $document)
    {
        $this->document = clone $document;

        foreach ([$this->document, ...$this->document->find(BlockNode::class)] as $parent) {
            self::joinVariables($parent);
        }

        $this->variables = $this->findVariables();
    }

    /**
     * Returns the names of the variables of the template.
     *
     * @return list<string>
     */
    public function getVariables(): array
    {
        return $this->variables;
    }

    /**
     * Returns the document with the values of the variables. The variables written in a value are not replaced.
     *
     * A text gets the marks of its variable, and its line breaks. Nodes are put as they are: inline ones in the text, blocks
     * instead of the paragraph when it only has the variable. The content of a document is put as blocks.
     *
     * @param array<string, Value> $variables     values, by name
     * @param bool                 $ignoreMissing whether a variable without value is left in the document, instead of throwing
     *                                            an exception
     *
     * @throws \InvalidArgumentException when a value is missing, or cannot be put at the place of its variable
     */
    public function render(array $variables, bool $ignoreMissing = false): Document
    {
        $missing = array_values(array_diff($this->variables, array_keys($variables)));

        if (!$ignoreMissing && [] !== $missing) {
            throw new \InvalidArgumentException(\sprintf('Missing values for the variables: "%s".', implode('", "', $missing)));
        }

        $values = [];

        foreach (array_diff($this->variables, $missing) as $name) {
            $values[$name] = self::normalize($name, $variables[$name]);
        }

        $document = clone $this->document;
        $blocks = self::findBlocks($document, $values);

        // a single pass, which does not go through the values
        return $document->transform(Node::class, static function (Node $node) use ($values, $blocks): array|Node {
            if (isset($blocks[$node])) {
                return self::copy($blocks[$node]);
            }

            $node->transformMarks(MarkNode::class, static fn (MarkNode $mark): MarkNode => self::renderAttributes($mark, $values));

            if (!$node instanceof Text) {
                return self::renderAttributes($node, $values);
            }

            return $node->getParent() instanceof Paragraph && isset($blocks[$node->getParent()]) ? $node : self::renderText($node, $values);
        });
    }

    /**
     * Puts together the variables written across several texts: the editors split a text where its marks change.
     */
    private static function joinVariables(BlockNode $parent): void
    {
        $runs = [[]];

        foreach ($parent->getContent() as $node) {
            if ($node instanceof Text) {
                $runs[array_key_last($runs)][] = $node;
            } else {
                $runs[] = [];
            }
        }

        foreach ($runs as $run) {
            $text = implode('', array_map(static fn (Text $node): string => $node->getText(), $run));

            if (\count($run) < 2 || !str_contains($text, '{{')) {
                continue;
            }

            preg_match_all(self::VARIABLE, $text, $matches, PREG_OFFSET_CAPTURE);
            $start = 0;
            // end of the last variable, which can be after the text it starts in
            $written = 0;

            foreach ($run as $node) {
                $end = $start + mb_strlen($node->getText(), '8bit');
                $from = max($start, $written);
                $written = max($from, $end);

                foreach ($matches[0] as [$variable, $offset]) {
                    if ($offset >= $start && $offset < $end) {
                        $written = max($written, $offset + mb_strlen($variable, '8bit'));
                    }
                }

                $joined = mb_strcut($text, $from, $written - $from);
                $start = $end;

                if ($joined !== $node->getText()) {
                    $parent->replace($node, ...('' === $joined ? [] : [$node->withText($joined)]));
                }
            }
        }
    }

    /**
     * @return list<string>
     */
    private function findVariables(): array
    {
        $names = [];

        foreach ($this->document->walk() as $node) {
            $values = $node instanceof Text ? [$node->getText()] : [];

            foreach ([$node, ...$node->getMarks()] as $element) {
                $attributes = $element->getAttributes();
                array_walk_recursive($attributes, static function (mixed $value) use (&$values): void {
                    $values[] = $value;
                });
            }

            foreach ($values as $value) {
                if (\is_string($value)) {
                    preg_match_all(self::VARIABLE, $value, $matches);
                    $names = [...$names, ...$matches[1]];
                }
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * @return list<Node>|string
     */
    private static function normalize(string $name, mixed $value): array|string
    {
        if ($value instanceof Document) {
            return $value->getContent();
        }

        if ($value instanceof Node) {
            return [$value];
        }

        if (\is_array($value)) {
            $nodes = array_values(array_filter($value, static fn (mixed $node): bool => $node instanceof Node));

            if ($nodes === $value) {
                return $nodes;
            }
        }

        if (null === $value || \is_string($value) || \is_int($value) || \is_float($value) || $value instanceof \Stringable) {
            return (string) $value;
        }

        throw new \InvalidArgumentException(\sprintf('Invalid value for the variable "%s": it has to be a text, a number, a node or a list of nodes, not "%s".', $name, get_debug_type($value)));
    }

    /**
     * Finds the paragraphs which only have a variable, when its value is made of blocks.
     *
     * @param array<string, list<Node>|string> $values
     *
     * @return \SplObjectStorage<Node, list<Node>>
     */
    private static function findBlocks(Document $document, array $values): \SplObjectStorage
    {
        /** @var \SplObjectStorage<Node, list<Node>> $blocks */
        $blocks = new \SplObjectStorage();

        foreach ($document->find(Paragraph::class) as $paragraph) {
            $content = $paragraph->getContent();

            if (1 !== \count($content) || !$content[0] instanceof Text || 1 !== preg_match(self::VARIABLE, $text = mb_trim($content[0]->getText()), $matches) || $matches[0] !== $text) {
                continue;
            }

            $value = $values[$matches[1]] ?? '';

            if (\is_array($value) && !array_any($value, static fn (Node $node): bool => $node instanceof InlineNode)) {
                $blocks[$paragraph] = $value;
            }
        }

        return $blocks;
    }

    /**
     * @param array<string, list<Node>|string> $values
     *
     * @return list<Node>
     */
    private static function renderText(Text $text, array $values): array
    {
        return $text->replaceMatches(self::VARIABLE, static function (array $match) use ($text, $values): array|string {
            $value = $values[$match[1]] ?? $match[0];

            if (\is_array($value)) {
                return self::copy($value);
            }

            $lines = preg_split('/\r\n|\r|\n/', $value);

            // a line break is a node, except in a block of code
            if (false === $lines || 1 === \count($lines) || $text->getParent() instanceof CodeBlock) {
                return $value;
            }

            $nodes = [];

            foreach ($lines as $i => $line) {
                if ($i > 0) {
                    $nodes[] = new Hardbreak();
                }

                if ('' !== $line) {
                    $nodes[] = $text->withText($line);
                }
            }

            return $nodes;
        });
    }

    /**
     * @template T of Element
     *
     * @param T                                $element
     * @param array<string, list<Node>|string> $values
     *
     * @return T
     */
    private static function renderAttributes(Element $element, array $values): Element
    {
        $changes = [];

        foreach ($element->getAttributes() as $name => $attribute) {
            $value = self::renderAttribute($name, $attribute, $values);

            if ($value !== $attribute) {
                $changes[$name] = $value;
            }
        }

        return [] === $changes ? $element : $element->withAttributes($changes);
    }

    /**
     * @param array<string, list<Node>|string> $values
     */
    private static function renderAttribute(int|string $name, mixed $attribute, array $values): mixed
    {
        if (\is_array($attribute)) {
            $rendered = [];

            foreach ($attribute as $key => $item) {
                $rendered[$key] = self::renderAttribute($key, $item, $values);
            }

            return $rendered;
        }

        if (!\is_string($attribute)) {
            return $attribute;
        }

        $isUrl = \in_array($name, self::URLS, true);

        return preg_replace_callback(self::VARIABLE, static function (array $match) use ($name, $values, $isUrl): string {
            [$variable, $offset] = $match[0];
            $value = $values[$match[1][0]] ?? null;

            if (\is_array($value)) {
                throw new \InvalidArgumentException(\sprintf('Invalid value for the variable "%s": the attribute "%s" cannot have nodes.', $match[1][0], $name));
            }

            // the start of a URL is a URL, the rest is a part of it
            return null !== $value && $isUrl && $offset > 0 ? rawurlencode($value) : $value ?? $variable;
        }, $attribute, flags: PREG_OFFSET_CAPTURE);
    }

    /**
     * A node has a single parent, while a value can be put at several places.
     *
     * @param list<Node> $nodes
     *
     * @return list<Node>
     */
    private static function copy(array $nodes): array
    {
        return array_map(static fn (Node $node): Node => clone $node, $nodes);
    }
}
