<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Enum\CardLayout;
use DH\Adf\Node\Block\BlockCard;
use DH\Adf\Node\Node;

trait BlockCardBuilder
{
    /**
     * Adds a link displayed as a card, or a list of work items.
     *
     * @param null|string            $url        URL of the linked page
     * @param mixed                  $data       JSON-LD data of the linked page, when there is no URL
     * @param mixed                  $datasource Query and views of a list of work items
     * @param null|float|int         $width      Width of the list, in pixels
     * @param null|CardLayout|string $layout     Layout of the list
     */
    public function blockCard(
        ?string $url = null,
        mixed $data = null,
        mixed $datasource = null,
        float|int|null $width = null,
        CardLayout|string|null $layout = null,
    ): static {
        return $this->append(new BlockCard($url, $data, $datasource, $width, $layout));
    }

    abstract public function append(Node ...$nodes): static;
}
