---
id: transforming
title: Searching and transforming
sidebar_position: 5
description: "Find the nodes of an ADF document by class, replace or remove them, change its texts and marks, and copy it."
---
# Searching and transforming

These methods work on a whole document as on any node with a content: a panel, a table, a list...

```php
use DH\Adf\Node\Block\Document;

$document = new Document()
    ->heading(1)->text('Release 1.4')->end()
    ->paragraph()
        ->text('Ask ')
        ->mention('42', '@Luke')
        ->text(' about PRJ-1 and ')
        ->link('the plan', 'https://example.com/plan')
    ->end()
    ->panel()
        ->paragraph()->text('PRJ-2 is late.')->end()
    ->end()
;
```

## Finding nodes

`find()` returns the nodes of a class, whatever their depth, in the order of the document. An optional function tells which
ones to keep. `findFirst()` returns the first one, or `null`.

```php
use DH\Adf\Node\Block\Heading;
use DH\Adf\Node\Inline\Mention;
use DH\Adf\Node\Inline\Text;
use DH\Adf\Node\Mark\Link;

foreach ($document->find(Mention::class) as $mention) {
    echo $mention->getId(), "\n";
}

$title = $document->findFirst(Heading::class, fn (Heading $heading): bool => 1 === $heading->getLevel());

foreach ($document->find(Text::class) as $text) {
    // getMark() returns null when the node does not have this mark
    echo $text->getMark(Link::class)?->getHref();
}
```

```text
42
https://example.com/plan
```

The type of the result is known to PHPStan and to your IDE. An abstract class is fine too: `InlineNode`, or `Node` for
everything. `walk()` goes through all the nodes without building a list.

## Transforming every node of a class

`transform()` replaces each node of a class by what a function returns: a node, or a list of nodes.

```php
use DH\Adf\Exporter\MarkdownExporter;
use DH\Adf\Node\Block\Panel;

// names instead of mentions
$document->transform(Mention::class, fn (Mention $mention): Text => new Text($mention->getText() ?? 'someone'));

// a panel replaced by its content
$document->transform(Panel::class, fn (Panel $panel): array => $panel->getContent());

echo new MarkdownExporter()->export($document);
```

```markdown
# Release 1.4

Ask @Luke about PRJ-1 and [the plan](https://example.com/plan)

PRJ-2 is late.
```

- Return the same node to keep it, and `[]` to remove it.
- The nodes inside a node are transformed before it, and a replacement is not transformed again.
- A replacement that the ADF schema does not allow at this place throws an `\InvalidArgumentException`.

## Changing texts

A text does not change: `withText()` returns another one, with the same marks. `replaceMatches()` replaces what a regular
expression finds by a text or by nodes, and returns the resulting nodes, which suits `transform()`:

```php
use DH\Adf\Node\Inline\InlineCard;

$document->transform(Text::class, fn (Text $text): array => $text->replaceMatches(
    '/\bPRJ-\d+\b/',
    fn (array $match): InlineCard => new InlineCard('https://example.com/browse/'.$match[0]),
));

echo count($document->find(InlineCard::class));
```

```text
2
```

## Changing attributes and marks

The attributes do not change either: `withAttributes()` returns a copy of a node or of a mark, with its content, where the
given attributes replace the ones it has. They have their name in the JSON form, and `null` removes one:

```php
// titles one level lower, up to the last one
$document->transform(Heading::class, fn (Heading $heading): Heading => $heading->withAttributes([
    'level' => min(6, $heading->getLevel() + 1),
]));
```

`mark()` adds marks to a node, `unmark()` removes the ones of a class, and `transformMarks()` replaces them:

```php
foreach ($document->find(Text::class) as $text) {
    $text->transformMarks(Link::class, fn (Link $link): Link => $link->withAttributes([
        'href' => $link->getHref().'?source=jira',
    ]));
}
```

## Replacing one node

`replace()` and `remove()` take a node found before. The replaced node can be one of its replacements, to insert something
next to it, or be inside one of them:

```php
use DH\Adf\Node\Block\Blockquote;
use DH\Adf\Node\Block\Rule;

$heading = $document->findFirst(Heading::class);
$document->replace($heading, $heading, new Rule());

$paragraph = $document->getContent()[2];
$document->replace($paragraph, new Blockquote()->append($paragraph));

$document->remove($heading);

echo implode(', ', array_map(fn ($node): string => $node->getType(), $document->getContent()));
```

```text
rule, blockquote, paragraph
```

## Copying

All these methods change the document. `clone` copies a node with its whole content, to keep the original:

```php
$copy = clone $document;
$copy->transform(Text::class, fn (Text $text): Text => $text->withText(mb_strtoupper($text->getText())));
```
