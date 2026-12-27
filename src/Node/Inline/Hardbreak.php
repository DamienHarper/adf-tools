<?php

declare(strict_types=1);

namespace DH\Adf\Node\Inline;

use DH\Adf\Node\Attributes;
use DH\Adf\Node\InlineNode;

/**
 * Line break.
 *
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/hardBreak
 */
final class Hardbreak extends InlineNode
{
    public const string TYPE = 'hardBreak';

    /**
     * @param null|string $text A line feed
     */
    public function __construct(
        private readonly ?string $text = null,
    ) {}

    public function getText(): ?string
    {
        return $this->text;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'text' => $this->text,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self($attributes->string('text'));
    }
}
