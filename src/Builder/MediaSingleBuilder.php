<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Enum\MediaLayout;
use DH\Adf\Enum\MediaWidthType;
use DH\Adf\Node\Block\MediaSingle;
use DH\Adf\Node\Node;

trait MediaSingleBuilder
{
    /**
     * Adds a single media.
     *
     * @param null|MediaLayout|string    $layout    Layout of the media
     * @param null|float|int             $width     Width of the media, in the unit of `widthType`
     * @param null|MediaWidthType|string $widthType Unit of the width, a percentage by default
     *
     * @return MediaSingle<static>
     */
    public function mediaSingle(
        MediaLayout|string|null $layout = null,
        float|int|null $width = null,
        MediaWidthType|string|null $widthType = null,
    ): MediaSingle {
        /** @var MediaSingle<static> $node */
        $node = new MediaSingle($layout, $width, $widthType);
        $this->append($node);

        return $node;
    }

    abstract public function append(Node ...$nodes): static;
}
