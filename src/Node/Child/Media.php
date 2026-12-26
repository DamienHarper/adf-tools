<?php

declare(strict_types=1);

namespace DH\Adf\Node\Child;

use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Node;

/**
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/media
 */
class Media extends Node
{
    public const TYPE_FILE = 'file';
    public const TYPE_LINK = 'link';
    public const TYPE_EXTERNAL = 'external';

    protected string $type = 'media';
    private readonly string $id;
    private readonly string $mediaType;
    private readonly string $collection;
    private readonly ?string $occurrenceKey;
    private readonly ?string $alt;
    private readonly ?float $width;
    private readonly ?float $height;
    private readonly ?string $url;

    public function __construct(string $id, string $mediaType, string $collection, ?float $width = null, ?float $height = null, ?string $occurrenceKey = null, ?BlockNode $parent = null, ?string $alt = null, ?string $url = null)
    {
        if (!\in_array($mediaType, [self::TYPE_FILE, self::TYPE_LINK, self::TYPE_EXTERNAL], true)) {
            throw new \InvalidArgumentException('Invalid media type');
        }

        if (self::TYPE_EXTERNAL === $mediaType && null === $url) {
            throw new \InvalidArgumentException('An external media needs a URL');
        }

        parent::__construct($parent);
        $this->id = $id;
        $this->mediaType = $mediaType;
        $this->collection = $collection;
        $this->occurrenceKey = $occurrenceKey;

        if (\is_float($width)) {
            $width = round($width, 2);
        }
        $this->width = $width;

        if (\is_float($height)) {
            $height = round($height, 2);
        }
        $this->height = $height;
        $this->alt = $alt;
        $this->url = $url;
    }

    public static function load(array $data, ?BlockNode $parent = null): self
    {
        self::checkNodeData(static::class, $data, ['attrs']);
        self::checkRequiredKeys(['type'], $data['attrs']);
        self::checkRequiredKeys(self::TYPE_EXTERNAL === $data['attrs']['type'] ? ['url'] : ['id', 'collection'], $data['attrs']);

        return new self(
            $data['attrs']['id'] ?? '',
            $data['attrs']['type'],
            $data['attrs']['collection'] ?? '',
            $data['attrs']['width'] ?? null,
            $data['attrs']['height'] ?? null,
            $data['attrs']['occurrenceKey'] ?? null,
            $parent,
            $data['attrs']['alt'] ?? null,
            $data['attrs']['url'] ?? null
        );
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getMediaType(): string
    {
        return $this->mediaType;
    }

    public function getCollection(): string
    {
        return $this->collection;
    }

    public function getOccurrenceKey(): ?string
    {
        return $this->occurrenceKey;
    }

    public function getWidth(): ?float
    {
        return $this->width;
    }

    public function getHeight(): ?float
    {
        return $this->height;
    }

    public function getAlt(): ?string
    {
        return $this->alt;
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    protected function attrs(): array
    {
        $attrs = parent::attrs();

        if (self::TYPE_EXTERNAL === $this->mediaType) {
            $attrs['type'] = $this->mediaType;
            $attrs['url'] = $this->url;
        } else {
            $attrs['id'] = $this->id;
            $attrs['type'] = $this->mediaType;
            $attrs['collection'] = $this->collection;
        }

        if (null !== $this->occurrenceKey) {
            $attrs['occurrenceKey'] = $this->occurrenceKey;
        }

        if (null !== $this->width) {
            $attrs['width'] = $this->width;
        }

        if (null !== $this->height) {
            $attrs['height'] = $this->height;
        }

        if (null !== $this->alt) {
            $attrs['alt'] = $this->alt;
        }

        return $attrs;
    }
}
