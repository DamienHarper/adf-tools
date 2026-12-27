<?php

declare(strict_types=1);

namespace DH\Adf\Node\Mark;

use DH\Adf\Node\Attributes;
use DH\Adf\Node\MarkNode;

/**
 * Link.
 *
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/marks/link
 */
final class Link extends MarkNode
{
    public const string TYPE = 'link';

    /**
     * @param string      $href          URL
     * @param null|string $title         Title
     * @param null|string $id            Identifier of the linked media
     * @param null|string $collection    Collection of the linked media
     * @param null|string $occurrenceKey Key of the linked media in its collection
     */
    public function __construct(
        private readonly string $href,
        private readonly ?string $title = null,
        private readonly ?string $id = null,
        private readonly ?string $collection = null,
        private readonly ?string $occurrenceKey = null,
    ) {}

    public function getHref(): string
    {
        return $this->href;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getCollection(): ?string
    {
        return $this->collection;
    }

    public function getOccurrenceKey(): ?string
    {
        return $this->occurrenceKey;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'href' => $this->href,
            'title' => $this->title,
            'id' => $this->id,
            'collection' => $this->collection,
            'occurrenceKey' => $this->occurrenceKey,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self(
            $attributes->requiredString('href'),
            $attributes->string('title'),
            $attributes->string('id'),
            $attributes->string('collection'),
            $attributes->string('occurrenceKey'),
        );
    }
}
