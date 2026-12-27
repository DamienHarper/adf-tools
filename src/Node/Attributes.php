<?php

declare(strict_types=1);

namespace DH\Adf\Node;

/**
 * Typed access to the attributes of the JSON form of a node or of a mark. An attribute set to null is a missing one.
 *
 * @internal
 */
final readonly class Attributes
{
    /**
     * @param string                  $type   type of the node or of the mark
     * @param array<array-key, mixed> $values
     */
    public function __construct(
        private string $type,
        public array $values,
    ) {}

    public function get(string $name): mixed
    {
        return $this->values[$name] ?? null;
    }

    public function string(string $name): ?string
    {
        $value = $this->get($name);

        return null === $value || \is_string($value) ? $value : throw $this->invalid($name, 'a string');
    }

    public function requiredString(string $name): string
    {
        return $this->string($name) ?? throw $this->missing($name);
    }

    public function bool(string $name): ?bool
    {
        $value = $this->get($name);

        return null === $value || \is_bool($value) ? $value : throw $this->invalid($name, 'a boolean');
    }

    public function number(string $name): float|int|null
    {
        $value = $this->get($name);

        return null === $value || \is_int($value) || \is_float($value) ? $value : throw $this->invalid($name, 'a number');
    }

    public function requiredNumber(string $name): float|int
    {
        return $this->number($name) ?? throw $this->missing($name);
    }

    public function int(string $name): ?int
    {
        $value = $this->number($name);

        if (\is_float($value)) {
            // JSON does not tell 2 from 2.0
            return $value === floor($value) && abs($value) < 2 ** 53 ? (int) $value : throw $this->invalid($name, 'an integer');
        }

        return $value;
    }

    public function requiredInt(string $name): int
    {
        return $this->int($name) ?? throw $this->missing($name);
    }

    /**
     * @return null|list<float|int>
     */
    public function numbers(string $name): ?array
    {
        $values = $this->get($name);

        if (null === $values) {
            return null;
        }

        $numbers = \is_array($values) ? array_values(array_filter($values, static fn (mixed $value): bool => \is_int($value) || \is_float($value))) : [];

        return $numbers === $values ? $numbers : throw $this->invalid($name, 'a list of numbers');
    }

    /**
     * @return list<string>
     */
    public function requiredStrings(string $name): array
    {
        $values = $this->get($name) ?? throw $this->missing($name);
        $strings = \is_array($values) ? array_values(array_filter($values, \is_string(...))) : [];

        return $strings === $values ? $strings : throw $this->invalid($name, 'a list of strings');
    }

    private function missing(string $name): \InvalidArgumentException
    {
        return new \InvalidArgumentException(\sprintf('Missing attribute "%s" for "%s".', $name, $this->type));
    }

    private function invalid(string $name, string $expected): \InvalidArgumentException
    {
        return new \InvalidArgumentException(\sprintf('Invalid attribute "%s" for "%s": it has to be %s.', $name, $this->type, $expected));
    }
}
