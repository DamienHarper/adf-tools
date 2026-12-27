<?php

declare(strict_types=1);

namespace DH\Adf\Node\Inline;

use DH\Adf\Enum\MediaInlineType;
use DH\Adf\Node\Attributes;
use DH\Adf\Node\InlineNode;
use DH\Adf\Node\Mark\Annotation;
use DH\Adf\Node\Mark\Border;
use DH\Adf\Node\Mark\DataConsumer;
use DH\Adf\Node\Mark\Link;

/**
 * File or image inside a text.
 */
final class MediaInline extends InlineNode
{
    public const string TYPE = 'mediaInline';

    protected const array ALLOWED_MARKS = [
        Annotation::class,
        Border::class,
        DataConsumer::class,
        Link::class,
    ];

    private readonly ?MediaInlineType $mediaType;

    /**
     * @param string                      $id            Identifier of the media in the Atlassian Media Services
     * @param string                      $collection    Collection of the media
     * @param null|MediaInlineType|string $mediaType     Type of the media
     * @param null|string                 $alt           Alternative text
     * @param null|float|int              $width         Width of the media, in pixels
     * @param null|float|int              $height        Height of the media, in pixels
     * @param null|string                 $occurrenceKey Key of the media in its collection
     * @param mixed                       $data          Data of the media
     */
    public function __construct(
        private readonly string $id,
        private readonly string $collection,
        MediaInlineType|string|null $mediaType = null,
        private readonly ?string $alt = null,
        private readonly float|int|null $width = null,
        private readonly float|int|null $height = null,
        private readonly ?string $occurrenceKey = null,
        private readonly mixed $data = null,
    ) {
        $this->mediaType = self::toEnum(MediaInlineType::class, $mediaType);
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getCollection(): string
    {
        return $this->collection;
    }

    public function getMediaType(): ?MediaInlineType
    {
        return $this->mediaType;
    }

    public function getAlt(): ?string
    {
        return $this->alt;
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

    public function getData(): mixed
    {
        return $this->data;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'id' => $this->id,
            'collection' => $this->collection,
            'type' => $this->mediaType,
            'alt' => $this->alt,
            'width' => $this->width,
            'height' => $this->height,
            'occurrenceKey' => $this->occurrenceKey,
            'data' => $this->data,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self(
            $attributes->requiredString('id'),
            $attributes->requiredString('collection'),
            $attributes->string('type'),
            $attributes->string('alt'),
            $attributes->number('width'),
            $attributes->number('height'),
            $attributes->string('occurrenceKey'),
            $attributes->get('data'),
        );
    }
}
