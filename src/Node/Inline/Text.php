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
}
