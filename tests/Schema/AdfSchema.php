<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Schema;

/**
 * Reads the JSON schema of ADF: `adf-schema.json`, copied from `dist/json-schema/v1/full.json` of the npm package
 * `@atlaskit/adf-schema` (Apache License 2.0). Update it with `composer schema:update`.
 *
 * Several definitions describe the same type, for example a paragraph with or without alignment: what they allow is
 * put together.
 *
 * @internal
 */
final readonly class AdfSchema
{
    public const string FILE = __DIR__.'/adf-schema.json';

    /** @var array<string, array<string, mixed>> */
    private array $definitions;

    public function __construct(string $file = self::FILE)
    {
        $this->definitions = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR)['definitions'];
    }

    /**
     * @return array<string, list<array<string, mixed>>> object schemas, by type of node
     */
    public function getNodes(): array
    {
        return $this->getTypes('_node');
    }

    /**
     * @return array<string, list<array<string, mixed>>> object schemas, by type of mark
     */
    public function getMarks(): array
    {
        return $this->getTypes('_mark');
    }

    /**
     * Returns the attributes of a type, with their possible values when they are listed.
     *
     * @param list<array<string, mixed>> $objects
     *
     * @return array<string, list<bool|int|string>>
     */
    public function getAttributes(array $objects): array
    {
        $attributes = [];

        foreach ($objects as $object) {
            foreach ($this->alternatives($object['properties']['attrs'] ?? []) as $attrs) {
                foreach ($attrs['properties'] ?? [] as $name => $schema) {
                    $attributes[$name] = array_values(array_unique([...$attributes[$name] ?? [], ...$schema['enum'] ?? []]));
                }
            }
        }

        ksort($attributes);

        return $attributes;
    }

    /**
     * Returns the types allowed in the "content" or in the "marks" of a type.
     *
     * @param list<array<string, mixed>> $objects
     *
     * @return list<string>
     */
    public function getAllowedTypes(array $objects, string $key): array
    {
        $types = [];

        foreach ($objects as $object) {
            foreach ($this->alternatives($object['properties'][$key] ?? []) as $list) {
                foreach ($this->items($list) as $item) {
                    $types[] = $item['properties']['type']['enum'][0];
                }
            }
        }

        $types = array_values(array_unique($types));
        sort($types);

        return $types;
    }

    /**
     * Creates data which are valid for an object schema: with the required keys only, then with all of them, and with
     * each of the listed values.
     *
     * @param array<string, mixed> $object
     *
     * @return iterable<array<string, mixed>>
     */
    public function createSamples(array $object): iterable
    {
        foreach ($this->alternatives($object['properties']['attrs'] ?? []) as $attrs) {
            $variant = array_replace_recursive($object, []);

            if (isset($object['properties']['attrs'])) {
                $variant['properties']['attrs'] = $attrs;
            }

            yield $this->createObject($variant, false);

            $full = $this->createObject($variant, true);

            yield $full;

            foreach ($attrs['properties'] ?? [] as $name => $schema) {
                foreach ($schema['enum'] ?? [] as $value) {
                    yield ['attrs' => [$name => $value] + $full['attrs']] + $full;
                }
            }
        }
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    private function getTypes(string $suffix): array
    {
        $types = [];

        foreach ($this->definitions as $name => $definition) {
            if (!str_ends_with($name, $suffix)) {
                continue;
            }

            foreach ($this->alternatives($definition) as $object) {
                $types[$object['properties']['type']['enum'][0]][] = $object;
            }
        }

        ksort($types);

        return $types;
    }

    /**
     * Resolves the references, the intersections and the unions of a schema.
     *
     * @param array<string, mixed> $schema
     *
     * @return list<array<string, mixed>>
     */
    private function alternatives(array $schema): array
    {
        if (isset($schema['$ref'])) {
            return $this->alternatives($this->definitions[mb_substr((string) $schema['$ref'], mb_strlen('#/definitions/'))]);
        }

        if (isset($schema['anyOf'])) {
            return array_merge(...array_map($this->alternatives(...), $schema['anyOf']));
        }

        if (isset($schema['allOf'])) {
            // a base definition, whose keys the other ones replace
            $merged = [];

            foreach ($schema['allOf'] as $part) {
                $part = $this->alternatives($part)[0];
                $merged = ['properties' => ($part['properties'] ?? []) + ($merged['properties'] ?? []), 'required' => [...$merged['required'] ?? [], ...$part['required'] ?? []]] + $part;
            }

            return [$merged];
        }

        return [$schema];
    }

    /**
     * @param array<string, mixed> $list
     *
     * @return list<array<string, mixed>>
     */
    private function items(array $list): array
    {
        $items = $list['items'] ?? [];

        if (0 === ($list['maxItems'] ?? null) || [] === $items) {
            return [];
        }

        return array_is_list($items) ? array_merge(...array_map($this->alternatives(...), $items)) : $this->alternatives($items);
    }

    /**
     * @param array<string, mixed> $schema
     *
     * @return array<string, mixed>
     */
    private function createObject(array $schema, bool $full): array
    {
        $data = [];

        foreach ($schema['properties'] ?? [] as $name => $property) {
            if ($full || \in_array($name, $schema['required'] ?? [], true)) {
                $data[$name] = $this->createValue($property, $full);
            }
        }

        return $data;
    }

    /**
     * @param array<string, mixed> $schema
     */
    private function createValue(array $schema, bool $full): mixed
    {
        $schema = $this->alternatives($schema)[0];

        if (isset($schema['enum'])) {
            return $schema['enum'][0];
        }

        return match ($schema['type'] ?? null) {
            'object' => $this->createObject($schema, $full),
            'array' => $this->createList($schema, $full),
            'string' => match (true) {
                !isset($schema['pattern']) => ':x:',
                str_contains($schema['pattern'], 'neutral') => 'neutral',
                default => '#ff5630',
            },
            'number' => 1,
            'boolean' => true,
            null => ['any' => ['value']],
        };
    }

    /**
     * @param array<string, mixed> $list
     *
     * @return list<mixed>
     */
    private function createList(array $list, bool $full): array
    {
        $items = $this->items($list);

        // only one level is complete, otherwise the content would be endless
        return $full ? array_map(fn (array $item): mixed => $this->createValue($item, false), $items) : \array_slice(array_map(fn (array $item): mixed => $this->createValue($item, false), \array_slice($items, 0, 1)), 0, $list['minItems'] ?? 0);
    }
}
