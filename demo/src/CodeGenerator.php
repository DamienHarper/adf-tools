<?php

declare(strict_types=1);

namespace DH\Adf\Demo;

use DH\Adf\Enum\MediaType;
use DH\Adf\Node\Block\Document;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Child\Media;
use DH\Adf\Node\Element;
use DH\Adf\Node\Inline\Date;
use DH\Adf\Node\Inline\Text;
use DH\Adf\Node\Mark\Alignment;
use DH\Adf\Node\Mark\BackgroundColor;
use DH\Adf\Node\Mark\Code;
use DH\Adf\Node\Mark\Em;
use DH\Adf\Node\Mark\Indentation;
use DH\Adf\Node\Mark\Link;
use DH\Adf\Node\Mark\Strike;
use DH\Adf\Node\Mark\Strong;
use DH\Adf\Node\Mark\Subsup;
use DH\Adf\Node\Mark\TextColor;
use DH\Adf\Node\Mark\Underline;
use DH\Adf\Node\MarkNode;
use DH\Adf\Node\Node;
use DH\Adf\Node\UnknownMark;
use DH\Adf\Node\UnknownNode;

/**
 * Writes the PHP code that builds a document with the fluent interface.
 *
 * The builders only accept what the ADF schema allows: what a document has beyond it is left out, with a comment.
 */
final class CodeGenerator
{
    private const string INDENTATION = '    ';

    /** Longest line on which a node is written with its only child. */
    private const int LINE_LENGTH = 110;

    /** Nodes with a content on such a line, as in `->item()->paragraph()->text('...')->end()->end()`. */
    private const int LINE_DEPTH = 2;

    /** Methods of the builders that are not named after the type of the node. */
    private const array METHODS = [
        'blockTaskItem' => 'blockItem',
        'decisionItem' => 'item',
        'hardBreak' => 'break',
        'layoutColumn' => 'column',
        'listItem' => 'item',
        'tableCell' => 'cell',
        'tableHeader' => 'header',
        'tableRow' => 'row',
        'taskItem' => 'item',
    ];

    /** @var array<string, class-string> imported classes, by the name the code gives them */
    private array $imports = [];

    /** @var list<string> */
    private array $omissions = [];

    /**
     * @param bool $localIds Whether to write the identifiers the Atlassian editor gives to the nodes
     */
    public function __construct(
        private readonly bool $localIds = true,
    ) {}

    public function generate(Document $document): string
    {
        $this->imports = [];
        $this->omissions = [];

        $class = $this->import(Document::class);
        $this->checkExtraAttributes($document);
        $lines = $this->content($document);
        $code = [] === $lines
            ? \sprintf('$document = new %s();', $class)
            : \sprintf("\$document = new %s()\n%s\n;", $class, implode("\n", $this->indent($lines)));

        $imports = array_map(
            static fn (string $class, string $name): string => \sprintf('use %s%s;', $class, str_ends_with($class, '\\'.$name) ? '' : ' as '.$name),
            $this->imports,
            array_keys($this->imports),
        );
        sort($imports);

        return \sprintf("<?php\n\n%s\n\n%s\n", implode("\n", $imports), $code);
    }

    /**
     * Returns what the last generated code leaves out.
     *
     * @return list<string>
     */
    public function getOmissions(): array
    {
        return $this->omissions;
    }

    /**
     * @return list<string>
     */
    private function content(BlockNode $parent): array
    {
        $lines = [];

        foreach ($parent->getContent() as $node) {
            array_push($lines, ...$this->isAllowed($node, $parent) ? $this->node($node, $parent) : $this->omit(\sprintf(
                $node instanceof UnknownNode ? 'node "%s", unknown or not valid' : 'node "%s", not allowed in "%s"',
                $node->getType(),
                $parent->getType(),
            )));
        }

        return $lines;
    }

    /**
     * @return list<string>
     */
    private function node(Node $node, BlockNode $parent): array
    {
        if ($node instanceof Text) {
            return $this->text($node, $parent);
        }

        $comments = $this->checkExtraAttributes($node);
        $method = self::METHODS[$node->getType()] ?? $node->getType();
        $arguments = $this->arguments($node);

        if ($node instanceof Media && $this->isExternalMedia($node)) {
            $method = 'externalMedia';
            $arguments = $this->arguments($node, new \ReflectionMethod(Media::class, 'external'));
        }

        [$calls, $markComments] = $this->modifiers($node);
        $builder = method_exists($parent, $method) ? new \ReflectionMethod($parent, $method) : null;
        $returnsParent = !$builder instanceof \ReflectionMethod || 'static' === (string) $builder->getReturnType();

        // a method that returns the parent only takes the arguments of the node
        if (!$builder instanceof \ReflectionMethod || ($returnsParent && '' !== $calls) || ('' !== $arguments && 0 === $builder->getNumberOfParameters())) {
            $head = \sprintf('new %s(%s)%s', $this->import($node::class), $this->arguments($node), $calls);
            $content = $node instanceof BlockNode ? $this->content($node) : [];

            return [
                ...$comments,
                ...$markComments,
                ...[] === $content ? ['->append('.$head.')'] : ['->append(', ...$this->indent([$head, ...$this->indent($content)]), ')'],
            ];
        }

        $head = \sprintf('->%s(%s)%s', $method, $arguments, $calls);

        if ($returnsParent) {
            return [...$comments, ...$markComments, $head];
        }

        $content = $node instanceof BlockNode ? $this->content($node) : [];
        $line = $head.($content[0] ?? '').'->end()';

        if (\count($content) < 2 && mb_substr_count($line, '->end()') <= self::LINE_DEPTH && !str_starts_with($content[0] ?? '', '//') && mb_strlen($line) <= self::LINE_LENGTH) {
            return [...$comments, ...$markComments, $line];
        }

        return [...$comments, ...$markComments, $head, ...$this->indent($content), '->end()'];
    }

    /**
     * @return list<string>
     */
    private function text(Text $text, BlockNode $parent): array
    {
        $comments = $this->checkExtraAttributes($text);
        $value = $this->value($text->getText());
        [$marks, $markComments] = $this->marks($text);
        $line = 1 === \count($marks) ? $this->markedText($value, $marks[0], $parent) : null;

        if (null === $line) {
            $arguments = implode(', ', [$value, ...array_map($this->instantiate(...), $marks)]);
            // the builder of a code block takes no mark
            $takesMarks = 1 < new \ReflectionMethod($parent, 'text')->getNumberOfParameters();
            $line = [] === $marks || $takesMarks ? \sprintf('->text(%s)', $arguments) : \sprintf('->append(new %s(%s))', $this->import(Text::class), $arguments);
        }

        return [...$comments, ...$markComments, $line];
    }

    /**
     * Writes a text with the method of its mark, when it has one that takes all of its attributes.
     */
    private function markedText(string $text, MarkNode $mark, BlockNode $parent): ?string
    {
        [$method, $values] = match (true) {
            $mark instanceof BackgroundColor => ['backgroundColor', [$mark->getColor()]],
            $mark instanceof Code => ['code', []],
            $mark instanceof Em => ['em', []],
            $mark instanceof Link => ['link', [$mark->getHref(), $mark->getTitle()]],
            $mark instanceof Strike => ['strike', []],
            $mark instanceof Strong => ['strong', []],
            $mark instanceof Subsup => [$mark->getSubType()->value, []],
            $mark instanceof TextColor => ['color', [$mark->getColor()]],
            $mark instanceof Underline => ['underline', []],
            default => [null, []],
        };

        if (null === $method || !method_exists($parent, $method) || ($mark instanceof Link && $this->hasMediaAttributes($mark))) {
            return null;
        }

        $values = array_filter($values, static fn (?string $value): bool => null !== $value);

        return \sprintf('->%s(%s)', $method, implode(', ', [$text, ...array_map($this->string(...), $values)]));
    }

    private function hasMediaAttributes(Link $link): bool
    {
        return null !== $link->getId() || null !== $link->getCollection() || null !== $link->getOccurrenceKey();
    }

    /**
     * Returns the calls that complete a node which has been created: its identifier and its marks.
     *
     * @return array{string, list<string>} calls, and comments about what is left out
     */
    private function modifiers(Node $node): array
    {
        $calls = '';
        $localId = $this->localIds ? $node->getLocalId() : null;

        if (null !== $localId && !$this->hasParameter($node, 'localId')) {
            $calls .= \sprintf('->setLocalId(%s)', $this->value($localId));
        }

        [$marks, $comments] = $this->marks($node);

        foreach ($marks as $mark) {
            $calls .= match (true) {
                $mark instanceof Alignment => \sprintf('->align(%s)', $this->value($mark->getAlign())),
                $mark instanceof Indentation => \sprintf('->indent(%s)', 1 === $mark->getLevel() ? '' : $mark->getLevel()),
                default => \sprintf('->mark(%s)', $this->instantiate($mark)),
            };
        }

        return [$calls, $comments];
    }

    /**
     * @return array{list<MarkNode>, list<string>} marks the node can be built with, and comments about the others
     */
    private function marks(Node $node): array
    {
        $marks = [];
        $comments = [];

        foreach ($node->getMarks() as $mark) {
            if (\in_array($mark::class, $this->allowed($node, 'ALLOWED_MARKS'), true)) {
                array_push($comments, ...$this->checkExtraAttributes($mark));
                $marks[] = $mark;
            } else {
                array_push($comments, ...$this->omit(\sprintf(
                    $mark instanceof UnknownMark ? 'mark "%s", unknown or not valid' : 'mark "%s", not allowed on "%s"',
                    $mark->getType(),
                    $node->getType(),
                )));
            }
        }

        return [$marks, $comments];
    }

    private function instantiate(Element $element): string
    {
        return \sprintf('new %s(%s)', $this->import($element::class), $this->arguments($element));
    }

    /**
     * Writes the arguments that are not the default ones: by position, then by name after a missing one.
     */
    private function arguments(Element $element, ?\ReflectionMethod $method = null): string
    {
        $method ??= new \ReflectionClass($element)->getConstructor();
        $arguments = [];
        $named = false;

        foreach ($method?->getParameters() ?? [] as $parameter) {
            if ($parameter->isVariadic()) {
                continue;
            }

            $name = $parameter->getName();
            $value = $this->toCase($this->argument($element, $name), $parameter);

            if ($parameter->isDefaultValueAvailable() && $parameter->getDefaultValue() === $value) {
                $named = true;

                continue;
            }

            $arguments[] = ($named ? $name.': ' : '').$this->value($value);
        }

        return implode(', ', $arguments);
    }

    /**
     * Returns the case of an enum for a value that the getter gives as a string.
     */
    private function toCase(mixed $value, \ReflectionParameter $parameter): mixed
    {
        $type = $parameter->getType();

        if (\is_string($value) && $type instanceof \ReflectionUnionType) {
            foreach ($type->getTypes() as $alternative) {
                if ($alternative instanceof \ReflectionNamedType && is_a($alternative->getName(), \BackedEnum::class, true)) {
                    return $alternative->getName()::tryFrom($value) ?? $value;
                }
            }
        }

        return $value;
    }

    private function argument(Element $element, string $name): mixed
    {
        if ($element instanceof Date) {
            $date = $element->getDate();

            return new Date($date)->getTimestamp() === $element->getTimestamp() ? $date : $element->getTimestamp();
        }

        if ('localId' === $name && $element instanceof Node) {
            $localId = $element->getLocalId();

            // a required identifier can be empty: it is the default one
            return $this->localIds && ('' !== $localId || true !== new \ReflectionClassConstant($element, 'REQUIRES_LOCAL_ID')->getValue()) ? $localId : null;
        }

        $getter = 'get'.ucfirst($name);

        return method_exists($element, $getter) ? $element->{$getter}() : $element->getAttribute($name);
    }

    private function value(mixed $value): string
    {
        return match (true) {
            null === $value => 'null',
            \is_string($value) => $this->string($value),
            $value instanceof \UnitEnum => $this->import($value::class).'::'.$value->name,
            $value instanceof \DateTimeImmutable => \sprintf("new \\DateTimeImmutable('%s')", $value->format('Y-m-d')),
            $value instanceof \stdClass => [] === (array) $value ? 'new \stdClass()' : '(object) '.$this->value((array) $value),
            \is_array($value) => $this->array($value),
            default => var_export($value, true),
        };
    }

    /**
     * @param array<array-key, mixed> $values
     */
    private function array(array $values): string
    {
        $items = [];

        foreach ($values as $key => $value) {
            $items[] = (array_is_list($values) ? '' : $this->value($key).' => ').$this->value($value);
        }

        return '['.implode(', ', $items).']';
    }

    private function string(string $value): string
    {
        // control characters, invisible ones, and spaces other than the usual one
        $invisible = '/[^\P{C}\p{Cn}\p{Co}]|[^\P{Z} ]/u';

        if (1 !== preg_match($invisible, $value)) {
            return "'".preg_replace('/\\\(?=[\\\\\']|$)|\'/D', '\\\$0', $value)."'";
        }

        return '"'.preg_replace_callback($invisible, static fn (array $match): string => match ($match[0]) {
            "\n" => '\n',
            "\r" => '\r',
            "\t" => '\t',
            default => \sprintf('\u{%x}', mb_ord($match[0])),
        }, addcslashes($value, '\"$')).'"';
    }

    /**
     * Returns the name of a class in the code.
     *
     * @param class-string $class
     */
    private function import(string $class): string
    {
        $parts = explode('\\', $class);
        $name = array_pop($parts);

        if (($this->imports[$name] ?? $class) !== $class) {
            // an enum and a mark have the same name: "EnumAlignment"
            $name = array_pop($parts).$name;
        }

        $this->imports[$name] = $class;

        return $name;
    }

    /**
     * @return list<string> comments
     */
    private function checkExtraAttributes(Element $element): array
    {
        $comments = [];

        foreach ($this->extraAttributes($element) as $name) {
            array_push($comments, ...$this->omit(\sprintf('attribute "%s" of "%s", unknown', $name, $element->getType())));
        }

        return $comments;
    }

    /**
     * @return list<string> comment
     */
    private function omit(string $omission): array
    {
        // a type comes from the document: it must not end the comment
        $omission = (string) preg_replace(['/[\p{C}\p{Z}]+/u', '/\?>/'], [' ', '? >'], $omission);
        $this->omissions[] = $omission;

        return ['// left out: '.$omission];
    }

    private function isAllowed(Node $node, BlockNode $parent): bool
    {
        return array_any($this->allowed($parent, 'ALLOWED_CONTENT'), static fn (string $class): bool => $node instanceof $class);
    }

    private function isExternalMedia(Media $media): bool
    {
        return MediaType::External === $media->getMediaType()
            && null === $media->getId() && null === $media->getCollection() && null === $media->getOccurrenceKey();
    }

    private function hasParameter(Node $node, string $name): bool
    {
        return array_any(
            new \ReflectionClass($node)->getConstructor()?->getParameters() ?? [],
            static fn (\ReflectionParameter $parameter): bool => $name === $parameter->getName(),
        );
    }

    /**
     * @return list<string> classes listed by a constant of the node
     */
    private function allowed(Node $node, string $constant): array
    {
        $classes = new \ReflectionClassConstant($node, $constant)->getValue();

        return \is_array($classes) ? array_values(array_filter($classes, \is_string(...))) : [];
    }

    /**
     * @return list<string> names of the attributes unknown to the library
     */
    private function extraAttributes(Element $element): array
    {
        $attributes = new \ReflectionProperty(Element::class, 'extraAttributes')->getValue($element);

        return \is_array($attributes) ? array_map(strval(...), array_keys($attributes)) : [];
    }

    /**
     * @param list<string> $lines
     *
     * @return list<string>
     */
    private function indent(array $lines): array
    {
        return array_map(static fn (string $line): string => self::INDENTATION.$line, $lines);
    }
}
