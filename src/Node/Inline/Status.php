<?php

declare(strict_types=1);

namespace DH\Adf\Node\Inline;

use DH\Adf\Enum\StatusColor;
use DH\Adf\Node\Attributes;
use DH\Adf\Node\InlineNode;

/**
 * Colored label.
 *
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/status
 */
final class Status extends InlineNode
{
    public const string TYPE = 'status';

    private readonly string $color;

    /**
     * @param string             $text    Label
     * @param StatusColor|string $color   Named color, or `#rrggbb`
     * @param null|string        $localId Identifier of the node in the document
     * @param null|string        $style   Style of the label
     */
    public function __construct(
        private readonly string $text,
        StatusColor|string $color = StatusColor::Neutral,
        ?string $localId = null,
        private readonly ?string $style = null,
    ) {
        $color = $color instanceof StatusColor ? $color->value : $color;
        if (null === StatusColor::tryFrom($color) && 1 !== preg_match('/^#[0-9a-f]{6}$/iD', $color)) {
            throw new \InvalidArgumentException(\sprintf('Invalid status color "%s".', $color));
        }

        $this->color = $color;
        $this->setLocalId($localId);
    }

    public function getText(): string
    {
        return $this->text;
    }

    public function getColor(): string
    {
        return $this->color;
    }

    public function getStyle(): ?string
    {
        return $this->style;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'text' => $this->text,
            'color' => $this->color,
            'style' => $this->style,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self(
            $attributes->requiredString('text'),
            $attributes->requiredString('color'),
            style: $attributes->string('style'),
        );
    }
}
