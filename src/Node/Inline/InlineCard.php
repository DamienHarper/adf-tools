<?php

declare(strict_types=1);

namespace DH\Adf\Node\Inline;

use DH\Adf\Node\Attributes;
use DH\Adf\Node\InlineNode;

/**
 * Link displayed with the title of its page.
 *
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/inlineCard
 */
final class InlineCard extends InlineNode
{
    public const string TYPE = 'inlineCard';

    /**
     * @param null|string $url  URL of the linked page
     * @param mixed       $data JSON-LD data of the linked page, when there is no URL
     */
    public function __construct(
        private readonly ?string $url = null,
        private readonly mixed $data = null,
    ) {
        if (null === $url && null === $data) {
            throw new \InvalidArgumentException('An inline card needs a URL or data.');
        }
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function getData(): mixed
    {
        return $this->data;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'url' => $this->url,
            'data' => $this->data,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self($attributes->string('url'), $attributes->get('data'));
    }
}
