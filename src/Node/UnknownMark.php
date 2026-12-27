<?php

declare(strict_types=1);

namespace DH\Adf\Node;

/**
 * Loaded mark this library does not know, or whose attributes are not valid. It is serialized as it was.
 */
final class UnknownMark extends MarkNode
{
    /** @var array<array-key, mixed> */
    private array $data = [];

    private function __construct() {}

    #[\Override]
    public static function load(array $data, bool $strict = false): static
    {
        $mark = self::hydrate($data, $strict);
        $mark->data = $data;

        return $mark;
    }

    #[\Override]
    public function getType(): string
    {
        return self::typeOf($this->data);
    }

    /**
     * Returns the decoded JSON form of the mark.
     *
     * @return array<array-key, mixed>
     */
    public function getData(): array
    {
        return $this->data;
    }

    #[\Override]
    public function jsonSerialize(): array
    {
        return $this->data;
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self();
    }
}
