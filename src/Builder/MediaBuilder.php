<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Enum\MediaType;
use DH\Adf\Node\Child\Media;
use DH\Adf\Node\Node;

trait MediaBuilder
{
    /**
     * Adds a media.
     *
     * @param null|string      $id            Identifier of the media in the Atlassian Media Services
     * @param MediaType|string $mediaType     Type of the media
     * @param null|string      $collection    Collection of the media
     * @param null|float|int   $width         Width of the media, in pixels
     * @param null|float|int   $height        Height of the media, in pixels
     * @param null|string      $occurrenceKey Key of the media in its collection
     * @param null|string      $alt           Alternative text
     * @param null|string      $url           URL of an external media
     *
     * @return Media<static>
     */
    public function media(
        ?string $id = null,
        MediaType|string $mediaType = MediaType::File,
        ?string $collection = null,
        float|int|null $width = null,
        float|int|null $height = null,
        ?string $occurrenceKey = null,
        ?string $alt = null,
        ?string $url = null,
    ): Media {
        /** @var Media<static> $node */
        $node = new Media($id, $mediaType, $collection, $width, $height, $occurrenceKey, $alt, $url);
        $this->append($node);

        return $node;
    }

    /**
     * Adds a media hosted outside of Atlassian.
     *
     * @return Media<static>
     */
    public function externalMedia(string $url, ?string $alt = null, float|int|null $width = null, float|int|null $height = null): Media
    {
        /** @var Media<static> $node */
        $node = Media::external($url, $alt, $width, $height);
        $this->append($node);

        return $node;
    }

    abstract public function append(Node ...$nodes): static;
}
