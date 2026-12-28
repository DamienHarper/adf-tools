<?php

declare(strict_types=1);

namespace DH\Adf\Node\Inline;

use DH\Adf\Node\Attributes;
use DH\Adf\Node\InlineNode;

/**
 * Date.
 *
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/date
 */
final class Date extends InlineNode
{
    public const string TYPE = 'date';

    private readonly string $timestamp;

    /**
     * @param \DateTimeInterface|int|string $date Date (its time is left out), or timestamp in milliseconds of midnight UTC
     */
    public function __construct(\DateTimeInterface|int|string $date)
    {
        if ($date instanceof \DateTimeInterface) {
            $date = new \DateTimeImmutable($date->format('Y-m-d'), new \DateTimeZone('UTC'))->getTimestamp() * 1_000;
        }

        $this->timestamp = (string) $date;
    }

    public function getTimestamp(): string
    {
        return $this->timestamp;
    }

    /**
     * Returns the date, at midnight UTC.
     */
    public function getDate(): \DateTimeImmutable
    {
        // the milliseconds do not fit in an integer of 32 bits, as in PHP compiled to WebAssembly
        return new \DateTimeImmutable('@'.floor((float) $this->timestamp / 1_000));
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'timestamp' => $this->timestamp,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self(\is_int($attributes->get('timestamp')) ? $attributes->requiredInt('timestamp') : $attributes->requiredString('timestamp'));
    }
}
