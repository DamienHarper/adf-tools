---
id: building
title: Building a document
sidebar_position: 3
description: "Build an ADF document in PHP with the fluent interface or with node objects: texts, marks, lists, tables, panels, media, and what is checked."
---
# Building a document

## Fluent interface

Each node has a method for each node it can contain, and nothing else: the ADF schema allows no table in a list, so
`ListItem` has no `table()` method. [Nodes and marks](reference.md) lists them all.

- A node with a content (`paragraph()`, `bulletList()`, `table()`...) is returned: the next calls fill it, until `end()`
  returns its parent. The types are known to PHPStan and to your IDE all along.
- `rule()`, `media()` and `externalMedia()` need their `end()` too, although they have no content.
- The others (`text()`, `mention()`, `break()`, `blockCard()`...) return the node they were called on.

### Texts

```php
use DH\Adf\Enum\StatusColor;
use DH\Adf\Node\Block\Document;

$document = new Document()
    ->paragraph()
        ->text('may ')
        ->em('the ')
        ->strong('force ')
        ->underline('be')
        ->strike(' with ')
        ->code('$you')
        ->sub('sub')
        ->sup('sup')
        ->color('red', '#ff0000')
        ->backgroundColor('yellow', '#ffff00')
        ->link('Star Wars', 'https://en.wikipedia.org/wiki/Star_Wars')
        ->break()
        ->mention('5b10ac8d82e05b22cc7d4ef5', '@Obi-Wan')
        ->emoji(':smile:', text: '😄')
        ->date(new DateTimeImmutable('2025-05-04'))
        ->status('In progress', StatusColor::Blue)
        ->inlineCard('https://example.com/PRJ-1')
    ->end()
;
```

A text takes any number of marks:

```php
use DH\Adf\Node\Block\Document;
use DH\Adf\Node\Mark\Em;
use DH\Adf\Node\Mark\Strong;

$document = new Document()
    ->paragraph()
        ->text('important', new Strong(), new Em())
    ->end()
;
```

### Lists and tasks

```php
use DH\Adf\Enum\TaskState;
use DH\Adf\Node\Block\Document;

$document = new Document()
    ->bulletList()
        ->item()
            ->paragraph()->text('item 1')->end()
            ->orderedList(3)
                ->item()
                    ->paragraph()->text('nested, numbered from 3')->end()
                ->end()
            ->end()
        ->end()
        ->item()
            ->paragraph()->text('item 2')->end()
        ->end()
    ->end()
    ->taskList()
        ->item(TaskState::Done)->text('Write the documentation')->end()
        ->item()->text('Read it')->end()
    ->end()
;
```

### Tables

```php
use DH\Adf\Node\Block\Document;

$document = new Document()
    ->table()
        ->row()
            ->header()->paragraph()->text('Name')->end()->end()
            ->header()->paragraph()->text('Role')->end()->end()
        ->end()
        ->row()
            ->cell()->paragraph()->text('Luke')->end()->end()
            ->cell(background: '#deebff')->paragraph()->text('Jedi')->end()->end()
        ->end()
    ->end()
;
```

### Media

`media()` refers to a file of the Atlassian Media Services by its identifier and its collection, and `externalMedia()` to
an image on the web:

```php
use DH\Adf\Enum\MediaLayout;
use DH\Adf\Node\Block\Document;

$document = new Document()
    ->mediaSingle(MediaLayout::Center)
        ->externalMedia('https://example.com/logo.png', alt: 'Logo')->end()
        ->caption()->text('Our logo')->end()
    ->end()
;
```

### Marks of the blocks

`align()` and `indent()` set the alignment and the indentation of a paragraph or of a heading. The other marks go through
`mark()`:

```php
use DH\Adf\Enum\Alignment;
use DH\Adf\Enum\BreakoutMode;
use DH\Adf\Node\Block\Document;
use DH\Adf\Node\Mark\Breakout;

$document = new Document()
    ->paragraph()
        ->align(Alignment::Center)
        ->text('centered')
    ->end()
    ->codeBlock('php')
        ->mark(new Breakout(BreakoutMode::Wide))
        ->text('echo 1;')
    ->end()
;
```

## Node objects

`append()` adds any number of nodes, which suits a content built in a loop:

```php
use DH\Adf\Node\Block\BulletList;
use DH\Adf\Node\Block\Document;
use DH\Adf\Node\Block\Paragraph;
use DH\Adf\Node\Child\ListItem;
use DH\Adf\Node\Inline\Text;

$list = new BulletList();

foreach (['item 1', 'item 2'] as $text) {
    $list->append(new ListItem()->append(new Paragraph()->append(new Text($text))));
}

$document = new Document()->append($list);
```

Both ways mix: `$list->item()` works on the list above. A node has a single parent, the last one
it was added to: to put the same content at two places, build it twice.

## What is checked

Building a document that the schema does not allow throws an `\InvalidArgumentException`: a node or a mark where it does
not go, a heading of level 7, an unknown panel type...

```php
use DH\Adf\Node\Block\BulletList;
use DH\Adf\Node\Block\Paragraph;

try {
    new BulletList()->append(new Paragraph());
} catch (InvalidArgumentException $exception) {
    echo $exception->getMessage();
}
```

```text
Invalid content type "paragraph" for node "bulletList".
```

The rest of the schema is not checked: a bullet list without item, an empty text or a text color which is not written
`#rrggbb` are built, but they are not valid.
