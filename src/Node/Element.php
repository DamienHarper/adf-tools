<?php

declare(strict_types=1);

namespace DH\Adf\Node;

/**
 * Element of a document, which has a type and attributes: a node or a mark.
 */
abstract class Element implements \JsonSerializable
{
    /**
     * Type of the element in the JSON form of a document.
     */
    public const string TYPE = '';

    /**
     * Whether the ADF schema requires the "attrs" key, even without attributes.
     */
    protected const bool REQUIRES_ATTRIBUTES = false;

    /**
     * Attributes of a loaded element which this library does not know.
     *
     * @var array<array-key, mixed>
     */
    private array $extraAttributes = [];

    /**
     * Loads an element from its decoded JSON form.
     *
     * @param array<array-key, mixed> $data
     * @param bool                    $strict Whether an element unknown to this library, or not valid, throws an
     *                                        exception. Otherwise, it is kept as is.
     *
     * @throws \InvalidArgumentException when the data are not the ones of such an element
     */
    public static function load(array $data, bool $strict = false): static
    {
        $type = self::typeOf($data);

        if (static::TYPE !== $type) {
            throw new \InvalidArgumentException(\sprintf('Invalid data for "%s": the type is "%s".', static::TYPE, $type));
        }

        return static::hydrate($data, $strict);
    }

    public function getType(): string
    {
        return static::TYPE;
    }

    /**
     * Returns the attributes of the JSON form, the ones unknown to this library included.
     *
     * @return array<array-key, mixed>
     */
    public function getAttributes(): array
    {
        $attributes = array_filter($this->attributes(), static fn (mixed $value): bool => null !== $value);

        return array_map(static fn (mixed $value): mixed => $value instanceof \BackedEnum ? $value->value : $value, $attributes) + $this->extraAttributes;
    }

    public function getAttribute(string $name): mixed
    {
        return $this->getAttributes()[$name] ?? null;
    }

    /**
     * Returns a copy of the element with other attributes: the given ones replace the ones of the element, by their name in
     * the JSON form, and null removes one.
     *
     * @param array<array-key, mixed> $attributes
     *
     * @throws \InvalidArgumentException when an attribute is not valid, or is not one of the element
     */
    public function withAttributes(array $attributes): static
    {
        $values = array_map(static fn (mixed $value): mixed => $value instanceof \BackedEnum ? $value->value : $value, $attributes);
        $copy = static::load(array_replace($this->withoutChildren(), ['attrs' => array_replace($this->getAttributes(), $values)]));
        $unknown = array_diff_key($copy->extraAttributes, $this->extraAttributes);

        // nothing is known of the attributes of an unknown element
        if ('' !== static::TYPE && [] !== $unknown) {
            throw new \InvalidArgumentException(\sprintf('Unknown attribute "%s" for "%s".', array_key_first($unknown), static::TYPE));
        }

        return $copy;
    }

    public function toJson(): string
    {
        return json_encode($this, JSON_THROW_ON_ERROR);
    }

    /**
     * @return array<array-key, mixed>
     */
    #[\Override]
    public function jsonSerialize(): array
    {
        $attributes = $this->getAttributes();

        if ([] === $attributes) {
            return ['type' => $this->getType()] + (static::REQUIRES_ATTRIBUTES ? ['attrs' => new \stdClass()] : []);
        }

        return ['type' => $this->getType(), 'attrs' => $attributes];
    }

    /**
     * Creates the element from the attributes of its JSON form.
     */
    abstract protected static function create(Attributes $attributes): static;

    /**
     * Returns every attribute the element can have, by its name in the JSON form: null for the ones it does not have.
     *
     * @return array<string, mixed>
     */
    protected function attributes(): array
    {
        return [];
    }

    /**
     * @param array<array-key, mixed> $data
     */
    protected static function hydrate(array $data, bool $strict): static
    {
        $attributes = new Attributes(static::TYPE, self::arrayOf($data, 'attrs'));
        $element = static::create($attributes);
        $element->keepExtraAttributes($attributes, $strict);

        return $element;
    }

    /**
     * @param array<array-key, mixed> $data
     */
    protected static function typeOf(array $data): string
    {
        $type = $data['type'] ?? null;

        return \is_string($type) ? $type : throw new \InvalidArgumentException('Missing "type" key in the data of a node or of a mark.');
    }

    /**
     * Returns a key of the JSON form which holds an object or a list.
     *
     * @param array<array-key, mixed> $data
     *
     * @return array<array-key, mixed>
     */
    protected static function arrayOf(array $data, string $key): array
    {
        $value = $data[$key] ?? [];

        if ($value instanceof \stdClass) {
            return (array) $value;
        }

        return \is_array($value) ? $value : throw new \InvalidArgumentException(\sprintf('Invalid "%s" key in the data of "%s".', $key, self::typeOf($data)));
    }

    /**
     * Returns the elements listed under a key of the JSON form.
     *
     * @param array<array-key, mixed> $data
     *
     * @return list<array<array-key, mixed>>
     */
    protected static function listOf(array $data, string $key): array
    {
        $list = [];

        foreach (self::arrayOf($data, $key) as $item) {
            $list[] = \is_array($item) ? $item : throw new \InvalidArgumentException(\sprintf('Invalid "%s" key in the data of "%s".', $key, self::typeOf($data)));
        }

        return $list;
    }

    /**
     * @template T of \BackedEnum
     *
     * @param class-string<T> $enum
     * @param null|string|T   $value
     *
     * @return ($value is null ? null : T)
     */
    protected static function toEnum(string $enum, \BackedEnum|string|null $value): ?\BackedEnum
    {
        if (!\is_string($value)) {
            return $value;
        }

        return $enum::tryFrom($value) ?? throw new \InvalidArgumentException(\sprintf(
            'Invalid value "%s" for "%s". Expected one of: "%s".',
            $value,
            static::TYPE,
            implode('", "', array_column($enum::cases(), 'value')),
        ));
    }

    /**
     * Returns the JSON form without the elements inside this one, which are objects.
     *
     * @return array<array-key, mixed>
     */
    private function withoutChildren(): array
    {
        return array_diff_key($this->jsonSerialize(), ['content' => true, 'marks' => true]);
    }

    private function keepExtraAttributes(Attributes $attributes, bool $strict): void
    {
        $extra = array_filter(array_diff_key($attributes->values, $this->attributes()), static fn (mixed $value): bool => null !== $value);

        if ($strict && [] !== $extra) {
            throw new \InvalidArgumentException(\sprintf('Unknown attribute "%s" for "%s".', array_key_first($extra), static::TYPE));
        }

        $this->extraAttributes = $extra;
    }
}
