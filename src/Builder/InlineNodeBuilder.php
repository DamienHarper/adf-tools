<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Enum\MediaInlineType;
use DH\Adf\Node\Inline\InlineExtension;
use DH\Adf\Node\Inline\MediaInline;
use DH\Adf\Node\Node;

trait InlineNodeBuilder
{
    use CaptionContentBuilder;

    /**
     * Adds a file or an image.
     *
     * @param string                      $id            Identifier of the media in the Atlassian Media Services
     * @param string                      $collection    Collection of the media
     * @param null|MediaInlineType|string $mediaType     Type of the media
     * @param null|string                 $alt           Alternative text
     * @param null|float|int              $width         Width of the media, in pixels
     * @param null|float|int              $height        Height of the media, in pixels
     * @param null|string                 $occurrenceKey Key of the media in its collection
     * @param mixed                       $data          Data of the media
     */
    public function mediaInline(
        string $id,
        string $collection,
        MediaInlineType|string|null $mediaType = null,
        ?string $alt = null,
        float|int|null $width = null,
        float|int|null $height = null,
        ?string $occurrenceKey = null,
        mixed $data = null,
    ): static {
        return $this->append(new MediaInline($id, $collection, $mediaType, $alt, $width, $height, $occurrenceKey, $data));
    }

    /**
     * Adds an extension (macro).
     *
     * @param string      $extensionType Type of the extension, such as `com.atlassian.confluence.macro.core`
     * @param string      $extensionKey  Key of the extension, such as `status`
     * @param mixed       $parameters    Parameters of the extension
     * @param null|string $text          Text shown when the extension cannot be
     */
    public function inlineExtension(string $extensionType, string $extensionKey, mixed $parameters = null, ?string $text = null): static
    {
        return $this->append(new InlineExtension($extensionType, $extensionKey, $parameters, $text));
    }

    abstract public function append(Node ...$nodes): static;
}
