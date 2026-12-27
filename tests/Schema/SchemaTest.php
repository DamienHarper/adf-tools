<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Schema;

use DH\Adf\Exporter\HtmlExporter;
use DH\Adf\Exporter\MarkdownExporter;
use DH\Adf\Exporter\PlainTextExporter;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Element;
use DH\Adf\Node\MarkNode;
use DH\Adf\Node\Node;
use DH\Adf\Node\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;

/**
 * The nodes and marks of this library are the ones of the ADF schema: same types, attributes, values, content and marks.
 *
 * @internal
 */
#[Small]
final class SchemaTest extends TestCase
{
    public function testTypes(): void
    {
        $schema = new AdfSchema();

        $this->assertEqualsCanonicalizing(array_keys($schema->getNodes()), array_keys(Schema::NODES));
        $this->assertEqualsCanonicalizing(array_keys($schema->getMarks()), array_keys(Schema::MARKS));
    }

    /**
     * @param class-string<Node>         $class
     * @param list<array<string, mixed>> $objects
     */
    #[DataProvider('provideNodes')]
    public function testContentAndMarks(string $class, array $objects): void
    {
        $schema = new AdfSchema();
        $content = [];

        if (is_subclass_of($class, BlockNode::class)) {
            foreach (Schema::NODES as $type => $child) {
                if (array_any(self::constant($class, 'ALLOWED_CONTENT'), static fn (string $allowed): bool => is_a($child, $allowed, true))) {
                    $content[] = $type;
                }
            }
        }

        $this->assertEqualsCanonicalizing($schema->getAllowedTypes($objects, 'content'), $content, 'Content');
        $this->assertEqualsCanonicalizing(
            $schema->getAllowedTypes($objects, 'marks'),
            array_map(static fn (string $mark): string => $mark::TYPE, self::constant($class, 'ALLOWED_MARKS')),
            'Marks',
        );
    }

    /**
     * @param class-string<Element>      $class
     * @param list<array<string, mixed>> $objects
     */
    #[DataProvider('provideNodes')]
    #[DataProvider('provideMarks')]
    public function testAttributes(string $class, array $objects): void
    {
        $schema = new AdfSchema();
        $attributes = null;

        foreach ($objects as $object) {
            foreach ($schema->createSamples($object) as $data) {
                $element = $class::load($data, strict: true);

                $this->assertJsonStringEqualsJsonString(json_encode(self::withoutEmptyLists($data)), json_encode(self::withoutEmptyLists(json_decode($element->toJson(), true))));

                if ($element instanceof Node) {
                    new HtmlExporter(includeMedia: true)->export($element);
                    new MarkdownExporter(includeMedia: true)->export($element);
                    new PlainTextExporter()->export($element);
                }

                $attributes = new \ReflectionMethod($element, 'attributes')->invoke($element);
                $enums = array_filter($attributes, static fn (mixed $value): bool => $value instanceof \BackedEnum);
                $values = $schema->getAttributes($objects);

                foreach ($enums as $name => $enum) {
                    $this->assertEqualsCanonicalizing($values[$name], array_column($enum::cases(), 'value'), $name);
                }
            }
        }

        $this->assertNotNull($attributes);

        $names = array_keys($attributes);

        if (is_subclass_of($class, Node::class) && self::constant($class, 'HAS_LOCAL_ID')) {
            $names[] = 'localId';
        }

        $this->assertEqualsCanonicalizing(array_keys($schema->getAttributes($objects)), $names);
    }

    /**
     * @return iterable<string, array{class-string<Node>, list<array<string, mixed>>}>
     */
    public static function provideNodes(): iterable
    {
        foreach (new AdfSchema()->getNodes() as $type => $objects) {
            yield $type => [Schema::NODES[$type], $objects];
        }
    }

    /**
     * @return iterable<string, array{class-string<MarkNode>, list<array<string, mixed>>}>
     */
    public static function provideMarks(): iterable
    {
        foreach (new AdfSchema()->getMarks() as $type => $objects) {
            yield $type => [Schema::MARKS[$type], $objects];
        }
    }

    private static function constant(string $class, string $name): mixed
    {
        return new \ReflectionClassConstant($class, $name)->getValue();
    }

    /**
     * The empty contents are always serialized and the empty marks never are, while the schema makes most of them optional.
     */
    private static function withoutEmptyLists(array $data): array
    {
        $data = array_map(static fn (mixed $value): mixed => \is_array($value) ? self::withoutEmptyLists($value) : $value, $data);

        return array_filter($data, static fn (mixed $value, int|string $key): bool => [] !== $value || !\in_array($key, ['content', 'marks'], true), ARRAY_FILTER_USE_BOTH);
    }
}
