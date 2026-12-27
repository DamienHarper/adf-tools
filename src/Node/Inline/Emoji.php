<?php

declare(strict_types=1);

namespace DH\Adf\Node\Inline;

use DH\Adf\Node\Attributes;
use DH\Adf\Node\InlineNode;

/**
 * Emoji.
 *
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/emoji
 */
final class Emoji extends InlineNode
{
    public const string TYPE = 'emoji';

    private readonly string $shortName;

    /**
     * @param string      $shortName Short name, such as `:tada:` or `tada`
     * @param null|string $id        Identifier of the emoji
     * @param null|string $text      Unicode text of the emoji
     */
    public function __construct(
        string $shortName,
        private readonly ?string $id = null,
        private readonly ?string $text = null,
    ) {
        $this->shortName = mb_trim($shortName, ':');
    }

    /**
     * Returns the short name without its colons.
     */
    public function getShortName(): string
    {
        return $this->shortName;
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getText(): ?string
    {
        return $this->text;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'shortName' => \sprintf(':%s:', $this->shortName),
            'id' => $this->id,
            'text' => $this->text,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self(
            $attributes->requiredString('shortName'),
            $attributes->string('id'),
            $attributes->string('text'),
        );
    }
}
