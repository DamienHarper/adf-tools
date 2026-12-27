<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Enum\CardLayout;
use DH\Adf\Node\Block\EmbedCard;
use DH\Adf\Node\Node;

trait EmbedCardBuilder
{
    /**
     * Adds a page embedded in the document.
     *
     * @param string            $url            URL of the embedded page
     * @param CardLayout|string $layout         Layout of the card
     * @param null|float|int    $width          Width of the card, as a percentage
     * @param null|float|int    $originalHeight Height of the embedded page, in pixels
     * @param null|float|int    $originalWidth  Width of the embedded page, in pixels
     */
    public function embedCard(
        string $url,
        CardLayout|string $layout = CardLayout::Center,
        float|int|null $width = null,
        float|int|null $originalHeight = null,
        float|int|null $originalWidth = null,
    ): static {
        return $this->append(new EmbedCard($url, $layout, $width, $originalHeight, $originalWidth));
    }

    abstract public function append(Node ...$nodes): static;
}
