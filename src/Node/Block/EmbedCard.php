<?php

declare(strict_types=1);

namespace DH\Adf\Node\Block;

use DH\Adf\Enum\CardLayout;
use DH\Adf\Node\Attributes;
use DH\Adf\Node\Node;

/**
 * Page embedded in the document.
 *
 * @template-covariant TParent of Node = Node
 *
 * @extends Node<TParent>
 */
final class EmbedCard extends Node
{
    public const string TYPE = 'embedCard';

    private readonly CardLayout $layout;

    /**
     * @param string            $url            URL of the embedded page
     * @param CardLayout|string $layout         Layout of the card
     * @param null|float|int    $width          Width of the card, as a percentage
     * @param null|float|int    $originalHeight Height of the embedded page, in pixels
     * @param null|float|int    $originalWidth  Width of the embedded page, in pixels
     */
    public function __construct(
        private readonly string $url,
        CardLayout|string $layout = CardLayout::Center,
        private readonly float|int|null $width = null,
        private readonly float|int|null $originalHeight = null,
        private readonly float|int|null $originalWidth = null,
    ) {
        $this->layout = self::toEnum(CardLayout::class, $layout);
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function getLayout(): CardLayout
    {
        return $this->layout;
    }

    public function getWidth(): float|int|null
    {
        return $this->width;
    }

    public function getOriginalHeight(): float|int|null
    {
        return $this->originalHeight;
    }

    public function getOriginalWidth(): float|int|null
    {
        return $this->originalWidth;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'url' => $this->url,
            'layout' => $this->layout,
            'width' => $this->width,
            'originalHeight' => $this->originalHeight,
            'originalWidth' => $this->originalWidth,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self(
            $attributes->requiredString('url'),
            $attributes->requiredString('layout'),
            $attributes->number('width'),
            $attributes->number('originalHeight'),
            $attributes->number('originalWidth'),
        );
    }
}
