<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Enum\PanelType;
use DH\Adf\Node\Block\Panel;
use DH\Adf\Node\Node;

trait PanelBuilder
{
    /**
     * Adds a panel.
     *
     * @param PanelType|string $panelType     Type of the panel
     * @param null|string      $panelIcon     Short name of the emoji of a custom panel, such as `:tada:`
     * @param null|string      $panelIconId   Identifier of this emoji
     * @param null|string      $panelIconText Unicode text of this emoji
     * @param null|string      $panelColor    Background color of a custom panel, such as `#deebff`
     *
     * @return Panel<static>
     */
    public function panel(
        PanelType|string $panelType = PanelType::Info,
        ?string $panelIcon = null,
        ?string $panelIconId = null,
        ?string $panelIconText = null,
        ?string $panelColor = null,
    ): Panel {
        /** @var Panel<static> $node */
        $node = new Panel($panelType, $panelIcon, $panelIconId, $panelIconText, $panelColor);
        $this->append($node);

        return $node;
    }

    abstract public function append(Node ...$nodes): static;
}
