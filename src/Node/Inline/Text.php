<?php

declare(strict_types=1);

namespace DH\Adf\Node\Inline;

use DH\Adf\Node\Attributes;
use DH\Adf\Node\InlineNode;
use DH\Adf\Node\Mark\Annotation;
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

/**
 * Text, with its marks.
 *
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/text
 */
final class Text extends InlineNode
{
    public const string TYPE = 'text';

    protected const array ALLOWED_MARKS = [
        Annotation::class,
        BackgroundColor::class,
        Code::class,
        Em::class,
        Link::class,
        Strike::class,
        Strong::class,
        Subsup::class,
        TextColor::class,
        Underline::class,
    ];

    protected const bool HAS_LOCAL_ID = false;

    /**
     * @param string   $text     Text, which cannot be empty in a valid document
     * @param MarkNode ...$marks Marks of the text
     */
    public function __construct(private string $text, MarkNode ...$marks)
    {
        $this->mark(...$marks);
    }

    public function getText(): string
    {
        return $this->text;
    }

    /**
     * Returns another text with the same marks.
     */
    public function withText(string $text): self
    {
        $copy = clone $this;
        $copy->text = $text;

        return $copy;
    }

    /**
     * Replaces the matches of a regular expression in the text, and returns the resulting nodes. The texts, before, between
     * and after the matches, keep the marks of this one, which is not changed.
     *
     * @param string                                                       $pattern     Regular expression, as for `preg_match()`
     * @param \Closure(array<array-key, string>): (list<Node>|Node|string) $replacement Returns what replaces a match, from its
     *                                                                                  groups: a text, which gets the marks, or
     *                                                                                  nodes
     *
     * @return list<Node>
     */
    public function replaceMatches(string $pattern, \Closure $replacement): array
    {
        if (false === preg_match_all($pattern, $this->text, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            throw new \InvalidArgumentException(\sprintf('The pattern "%s" cannot be applied: %s.', $pattern, preg_last_error_msg()));
        }

        $nodes = [];
        $text = '';
        // in bytes, as the offsets of the matches
        $offset = 0;

        foreach ($matches as $match) {
            $text .= mb_strcut($this->text, $offset, $match[0][1] - $offset);
            $offset = $match[0][1] + mb_strlen($match[0][0], '8bit');
            $replacements = $replacement(array_map(static fn (array $group): string => $group[0], $match));

            if (\is_string($replacements)) {
                $text .= $replacements;

                continue;
            }

            $nodes = [...$nodes, ...$this->toTexts($text), ...($replacements instanceof Node ? [$replacements] : $replacements)];
            $text = '';
        }

        return [...$nodes, ...$this->toTexts($text.mb_strcut($this->text, $offset))];
    }

    #[\Override]
    public function jsonSerialize(): array
    {
        return parent::jsonSerialize() + ['text' => $this->text];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self('');
    }

    #[\Override]
    protected static function hydrate(array $data, bool $strict): static
    {
        $text = $data['text'] ?? null;

        if (!\is_string($text)) {
            throw new \InvalidArgumentException('Missing "text" key in the data of a text.');
        }

        $node = parent::hydrate($data, $strict);
        $node->text = $text;

        return $node;
    }

    /**
     * @return list<self> no text when it would be empty, which is not valid
     */
    private function toTexts(string $text): array
    {
        return '' === $text ? [] : [$this->withText($text)];
    }
}
