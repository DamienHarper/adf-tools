<?php

declare(strict_types=1);

namespace DH\Adf\Node\Child;

use DH\Adf\Enum\MediaType;
use DH\Adf\Node\Attributes;
use DH\Adf\Node\Mark\Annotation;
use DH\Adf\Node\Mark\Border;
use DH\Adf\Node\Mark\DataConsumer;
use DH\Adf\Node\Mark\Link;
use DH\Adf\Node\Node;

/**
 * Image, video or file.
 *
 * @template-covariant TParent of Node = Node
 *
 * @extends Node<TParent>
 *
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/media
 */
final class Media extends Node
{
    public const string TYPE = 'media';

    protected const array ALLOWED_MARKS = [
        Annotation::class,
        Border::class,
        DataConsumer::class,
        Link::class,
    ];

    private readonly MediaType $mediaType;

    /**
     * @param null|string      $id            Identifier of the media in the Atlassian Media Services
     * @param MediaType|string $mediaType     Type of the media
     * @param null|string      $collection    Collection of the media
     * @param null|float|int   $width         Width of the media, in pixels
     * @param null|float|int   $height        Height of the media, in pixels
     * @param null|string      $occurrenceKey Key of the media in its collection
     * @param null|string      $alt           Alternative text
     * @param null|string      $url           URL of an external media
     */
    public function __construct(
        private readonly ?string $id = null,
        MediaType|string $mediaType = MediaType::File,
        private readonly ?string $collection = null,
        private readonly float|int|null $width = null,
        private readonly float|int|null $height = null,
        private readonly ?string $occurrenceKey = null,
        private readonly ?string $alt = null,
        private readonly ?string $url = null,
    ) {
        $this->mediaType = self::toEnum(MediaType::class, $mediaType);

        if (MediaType::External === $this->mediaType) {
            if (null === $url) {
                throw new \InvalidArgumentException('An external media needs a URL.');
            }
        } elseif (null === $id || null === $collection) {
            throw new \InvalidArgumentException('A media needs an ID and a collection.');
        }
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getMediaType(): MediaType
    {
        return $this->mediaType;
    }

    public function getCollection(): ?string
    {
        return $this->collection;
    }

    public function getWidth(): float|int|null
    {
        return $this->width;
    }

    public function getHeight(): float|int|null
    {
        return $this->height;
    }

    public function getOccurrenceKey(): ?string
    {
        return $this->occurrenceKey;
    }

    public function getAlt(): ?string
    {
        return $this->alt;
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    /**
     * Creates a media hosted outside of Atlassian.
     *
     * @return self<Node>
     */
    public static function external(string $url, ?string $alt = null, float|int|null $width = null, float|int|null $height = null): self
    {
        return new self(mediaType: MediaType::External, width: $width, height: $height, alt: $alt, url: $url);
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->mediaType,
            'collection' => $this->collection,
            'width' => $this->width,
            'height' => $this->height,
            'occurrenceKey' => $this->occurrenceKey,
            'alt' => $this->alt,
            'url' => $this->url,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self(
            $attributes->string('id'),
            $attributes->requiredString('type'),
            $attributes->string('collection'),
            $attributes->number('width'),
            $attributes->number('height'),
            $attributes->string('occurrenceKey'),
            $attributes->string('alt'),
            $attributes->string('url'),
        );
    }
}
