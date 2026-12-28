<?php

declare(strict_types=1);

namespace DH\Adf\Demo;

/**
 * Indents the HTML of HtmlExporter, to read it. Line breaks are only added around the blocks, where a browser ignores
 * them: the texts and the code blocks are kept as they are.
 */
final class HtmlFormatter
{
    private const string INDENTATION = '    ';

    /** Longest line on which a block is written with the only one it contains. */
    private const int LINE_LENGTH = 110;

    /** Longest value of an attribute the page shows in full: the paths of the icons are longer. */
    private const int LONG_VALUE = 300;

    private const string TAG = '<[a-zA-Z\/](?:[^>"]|"[^"]*")*>';

    private const array VOID_ELEMENTS = ['br', 'hr', 'img', 'input'];

    /** @var list<string> tags and texts that remain to be read */
    private array $tokens = [];

    public function format(string $html): string
    {
        $this->tokens = array_values(array_filter(
            preg_split('/('.self::TAG.')/', $html, flags: PREG_SPLIT_DELIM_CAPTURE) ?: [],
            static fn (string $token): bool => '' !== $token,
        ));
        $lines = [];

        // an end tag alone is not expected, but nothing is lost
        while ([] !== $this->tokens) {
            array_push($lines, ...$this->lines($this->read()));

            if ([] !== $this->tokens) {
                $lines[] = array_shift($this->tokens);
            }
        }

        return implode("\n", $lines);
    }

    /**
     * Returns the HTML that shows a HTML code: a block for each line, which knows its indentation, and a class on what has
     * a color.
     */
    public function highlight(string $html): string
    {
        $html = (string) preg_replace_callback(
            '/('.self::TAG.')|[^<]+|</',
            fn (array $match): string => isset($match[1]) ? $this->highlightTag($match[1]) : htmlspecialchars($match[0]),
            $html,
        );

        return implode('', array_map(
            static fn (string $line): string => \sprintf('<span class="line" style="--indent: %d">%s</span>', mb_strlen($line) - mb_strlen(mb_ltrim($line, ' ')), $line),
            preg_split('/(?<=\n)/', $html) ?: [],
        ));
    }

    /**
     * Reads the elements and the texts until the end of the current element.
     *
     * @return list<HtmlElement|string>
     */
    private function read(): array
    {
        $children = [];

        while ([] !== $this->tokens && !str_starts_with($this->tokens[0], '</')) {
            $token = array_shift($this->tokens);

            if (1 !== preg_match('/^<([a-zA-Z][\w-]*)/', $token, $match)) {
                $children[] = $token;

                continue;
            }

            $isVoid = \in_array($match[1], self::VOID_ELEMENTS, true);
            $children[] = new HtmlElement($match[1], $token, $isVoid ? [] : $this->read(), $isVoid ? '' : (string) array_shift($this->tokens));
        }

        return $children;
    }

    /**
     * @param list<HtmlElement|string> $children
     *
     * @return list<string>
     */
    private function lines(array $children): array
    {
        $lines = [];
        $text = '';

        foreach ($children as $child) {
            if (\is_string($child) || !$child->isBlock()) {
                $text .= $child;

                continue;
            }

            if ('' !== $text) {
                $lines[] = $text;
                $text = '';
            }

            array_push($lines, ...$this->block($child));
        }

        return '' === $text ? $lines : [...$lines, $text];
    }

    /**
     * @return list<string>
     */
    private function block(HtmlElement $block): array
    {
        $html = (string) $block;

        if ('pre' === $block->name || !$block->hasBlock() || $this->isShort($block, $html)) {
            return [$html];
        }

        return [
            $block->open,
            ...array_map(static fn (string $line): string => self::INDENTATION.$line, $this->lines($block->children)),
            $block->close,
        ];
    }

    /**
     * Tells whether a block only contains another one, and fits on a line with it: `<li><p>...</p></li>`.
     */
    private function isShort(HtmlElement $block, string $html): bool
    {
        $child = $block->children[0] ?? null;

        return 1 === \count($block->children) && $child instanceof HtmlElement && !$child->hasBlock()
            && mb_strlen($html) <= self::LINE_LENGTH && !str_contains($html, "\n");
    }

    private function highlightTag(string $tag): string
    {
        return (string) preg_replace_callback(
            '/^<\/?[\w-]+|>$|"[^"]*"|[^">]+/',
            static function (array $match): string {
                $part = htmlspecialchars($match[0]);

                return match ($match[0][0]) {
                    '<', '>' => '<span class="tag">'.$part.'</span>',
                    // a line is a block: no element goes from one to the next
                    '"' => \sprintf('<span class="%s">%s</span>', self::LONG_VALUE < mb_strlen($part) ? 'value long' : 'value', str_replace("\n", "</span>\n<span class=\"value\">", $part)),
                    default => $part,
                };
            },
            $tag,
        );
    }
}
