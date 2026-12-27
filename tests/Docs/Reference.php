<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Docs;

use DH\Adf\Node\Element;
use DH\Adf\Node\InlineNode;
use DH\Adf\Node\MarkNode;
use DH\Adf\Node\Node;
use DH\Adf\Node\Schema;

/**
 * The generated blocks of the documentation: the nodes, the marks and the enums, read from the code.
 */
final class Reference
{
    public static function create(): MarkdownReference
    {
        return new MarkdownReference(static fn (string $kind, string $argument): string => match ($kind) {
            'nodes' => self::renderElements(array_filter(Schema::NODES, static fn (string $class): bool => str_starts_with($class, 'DH\Adf\Node\\'.$argument.'\\'))),
            'marks' => self::renderElements(Schema::MARKS),
            'enums' => self::renderEnums(),
            default => throw new \InvalidArgumentException(\sprintf('Unknown reference block "%s".', $kind)),
        });
    }

    /**
     * @param class-string<Element> $class
     */
    public static function renderElement(string $class): string
    {
        $reflection = new \ReflectionClass($class);
        $comment = (string) $reflection->getDocComment();

        if (1 !== preg_match('/^ \* (\w.+)$/m', $comment, $summary)) {
            throw new \LogicException(\sprintf('"%s" has no description.', $class));
        }

        $lines = [\sprintf('### `%s`', $class::TYPE), '', $summary[1].(1 === preg_match('/@see (\S+)/', $comment, $see) ? \sprintf(' [Atlassian documentation](%s)', $see[1]) : ''), ''];
        $lines[] = \sprintf('- Class: `%s`', $class);

        if (is_subclass_of($class, Node::class)) {
            $builders = self::getBuilders($class);
            $parents = array_keys(array_filter(Schema::NODES, static fn (string $parent): bool => self::accepts($parent, $class)));

            foreach (array_filter([
                'Method' => implode(', ', array_map(static fn (string $method): string => \sprintf('`%s()`', $method), $builders)),
                'Goes in' => self::links($parents),
                'Contains' => self::links(self::getNames($class, 'ALLOWED_CONTENT')),
                'Marks' => self::links(self::getNames($class, 'ALLOWED_MARKS')),
            ]) as $label => $value) {
                $lines[] = \sprintf('- %s: %s', $label, $value);
            }
        } else {
            $lines[] = '- Goes on: '.self::links(array_keys(array_filter(Schema::NODES, static fn (string $node): bool => \in_array($class, self::getConstant($node, 'ALLOWED_MARKS'), true))));
        }

        return implode("\n", [...$lines, ...self::renderArguments($reflection)]);
    }

    /**
     * @param array<string, class-string<Element>> $classes
     */
    private static function renderElements(array $classes): string
    {
        if ([] === $classes) {
            throw new \InvalidArgumentException('A reference block has no element.');
        }

        ksort($classes, SORT_FLAG_CASE | SORT_STRING);

        return "\n".implode("\n\n", array_map(self::renderElement(...), $classes))."\n";
    }

    /**
     * @param \ReflectionClass<Element> $class
     *
     * @return list<string>
     */
    private static function renderArguments(\ReflectionClass $class): array
    {
        $constructor = $class->getConstructor();
        $parameters = $constructor?->getParameters() ?? [];

        if ([] === $parameters) {
            return [];
        }

        $lines = ['', '| Argument | Type | Default | Description |', '|---|---|---|---|'];

        foreach ($parameters as $parameter) {
            $pattern = \sprintf('/@param\s+(\S+(?:<[^>]+>)?)\s+(?:\.\.\.)?\$%s\s+(.+(?:\n\s+\*\s{2,}.+)*)/', $parameter->getName());

            if (1 !== preg_match($pattern, (string) $constructor?->getDocComment(), $matches)) {
                throw new \LogicException(\sprintf('The argument $%s of "%s" has no description.', $parameter->getName(), $class->getName()));
            }

            $lines[] = \sprintf(
                '| `%s$%s` | `%s` | %s | %s |',
                $parameter->isVariadic() ? '...' : '',
                $parameter->getName(),
                str_replace('|', '\|', $matches[1]),
                $parameter->isDefaultValueAvailable() ? '`'.self::renderValue($parameter->getDefaultValue()).'`' : '',
                str_replace('|', '\|', (string) preg_replace('/\s*\n\s+\*\s+/', ' ', $matches[2])),
            );
        }

        return $lines;
    }

    private static function renderValue(mixed $value): string
    {
        return match (true) {
            $value instanceof \UnitEnum => new \ReflectionClass($value)->getShortName().'::'.$value->name,
            null === $value => 'null',
            default => var_export($value, true),
        };
    }

    private static function renderEnums(): string
    {
        $lines = ['| Enum | Cases |', '|---|---|'];

        foreach ((array) glob(\dirname(__DIR__, 2).'/src/Enum/*.php') as $file) {
            $name = basename((string) $file, '.php');

            /** @var class-string<\BackedEnum> $enum */
            $enum = 'DH\Adf\Enum\\'.$name;
            $lines[] = \sprintf('| `%s` | %s |', $name, implode(', ', array_map(static fn (\BackedEnum $case): string => \sprintf('`%s` (`%s`)', $case->name, $case->value), $enum::cases())));
        }

        return implode("\n", $lines);
    }

    /**
     * Returns the methods of the other nodes which add a node.
     *
     * @param class-string<Node> $class
     *
     * @return list<string>
     */
    private static function getBuilders(string $class): array
    {
        $methods = [];

        foreach ((array) glob(\dirname(__DIR__, 2).'/src/Builder/*.php') as $file) {
            /** @var class-string $trait */
            $trait = 'DH\Adf\Builder\\'.basename((string) $file, '.php');

            foreach (new \ReflectionClass($trait)->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                $returned = (string) $method->getReturnType();
                $isAdded = $returned === $class || ('static' === $returned && 1 === preg_match('/new '.new \ReflectionClass($class)->getShortName().'\(/', self::getSource($method)));

                if ($isAdded && !$method->isAbstract()) {
                    $methods[] = $method->getName();
                }
            }
        }

        return array_values(array_unique($methods));
    }

    private static function getSource(\ReflectionMethod $method): string
    {
        $lines = file((string) $method->getFileName());

        return implode('', \array_slice(false === $lines ? [] : $lines, (int) $method->getStartLine() - 1, (int) $method->getEndLine() - (int) $method->getStartLine() + 1));
    }

    /**
     * @param class-string<Node> $parent
     * @param class-string<Node> $class
     */
    private static function accepts(string $parent, string $class): bool
    {
        return array_any(self::getConstant($parent, 'ALLOWED_CONTENT'), static fn (string $allowed): bool => is_a($class, $allowed, true));
    }

    /**
     * @param class-string<Node> $class
     *
     * @return list<string>
     */
    private static function getNames(string $class, string $constant): array
    {
        return array_map(static fn (string $allowed): string => match ($allowed) {
            InlineNode::class => 'inline nodes',
            MarkNode::class => 'marks',
            default => \constant($allowed.'::TYPE'),
        }, self::getConstant($class, $constant));
    }

    /**
     * @param class-string<Node> $class
     *
     * @return list<class-string>
     */
    private static function getConstant(string $class, string $constant): array
    {
        return is_subclass_of($class, Node::class) && new \ReflectionClass($class)->hasConstant($constant) ? new \ReflectionClass($class)->getConstant($constant) : [];
    }

    /**
     * @param list<string> $names
     */
    private static function links(array $names): string
    {
        return implode(', ', array_map(static fn (string $name): string => 'inline nodes' === $name ? 'the [inline nodes](#inline-nodes)' : \sprintf('[`%s`](#%s)', $name, mb_strtolower($name)), $names));
    }
}
