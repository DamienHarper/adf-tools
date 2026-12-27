<?php

declare(strict_types=1);

namespace DH\Adf\Node\Block;

use DH\Adf\Enum\CardLayout;
use DH\Adf\Node\Attributes;
use DH\Adf\Node\Node;

/**
 * Link displayed as a card, or list of work items.
 *
 * @template-covariant TParent of Node = Node
 *
 * @extends Node<TParent>
 */
final class BlockCard extends Node
{
    public const string TYPE = 'blockCard';

    private readonly ?CardLayout $layout;

    /**
     * @param null|string            $url        URL of the linked page
     * @param mixed                  $data       JSON-LD data of the linked page, when there is no URL
     * @param mixed                  $datasource Query and views of a list of work items
     * @param null|float|int         $width      Width of the list, in pixels
     * @param null|CardLayout|string $layout     Layout of the list
     */
    public function __construct(
        private readonly ?string $url = null,
        private readonly mixed $data = null,
        private readonly mixed $datasource = null,
        private readonly float|int|null $width = null,
        CardLayout|string|null $layout = null,
    ) {
        if (null === $url && null === $data && null === $datasource) {
            throw new \InvalidArgumentException('A block card needs a URL, data or a datasource.');
        }

        $this->layout = self::toEnum(CardLayout::class, $layout);
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function getData(): mixed
    {
        return $this->data;
    }

    public function getDatasource(): mixed
    {
        return $this->datasource;
    }

    public function getWidth(): float|int|null
    {
        return $this->width;
    }

    public function getLayout(): ?CardLayout
    {
        return $this->layout;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'url' => $this->url,
            'data' => $this->data,
            'datasource' => $this->datasource,
            'width' => $this->width,
            'layout' => $this->layout,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self(
            $attributes->string('url'),
            $attributes->get('data'),
            $attributes->get('datasource'),
            $attributes->number('width'),
            $attributes->string('layout'),
        );
    }
}
