---
name: adf-tools
description: "Use when writing or reviewing PHP code that depends on damienharper/adf-tools 2.x: building Atlassian Document Format (ADF) documents for Jira Cloud or Confluence Cloud (descriptions, comments, pages), turning Markdown or HTML into ADF, loading the ones their APIs return, or exporting them to HTML, Markdown or plain text. For the 2.x line only; the exporters and the constants of 1.x differ."
---

# adf-tools 2.x (damienharper/adf-tools)

PHP library (namespace `DH\Adf`, PHP >= 8.4) that builds, loads and exports documents in the Atlassian Document Format.
Documentation: https://github.com/DamienHarper/adf-tools/tree/main/docs. The page
[Nodes and marks](https://github.com/DamienHarper/adf-tools/blob/main/docs/reference.md) lists every node, its arguments
and what it contains: read it before using a node which is not below.

## Build

```php
use DH\Adf\Enum\PanelType;
use DH\Adf\Node\Block\Document;

$document = new Document()
    ->paragraph()
        ->text('See the ')
        ->link('docs', 'https://example.com')
    ->end()
    ->bulletList()
        ->item()
            ->paragraph()->strong('item')->end()
        ->end()
    ->end()
    ->panel(PanelType::Warning)
        ->paragraph()->text('careful')->end()
    ->end()
;

$description = json_encode(['description' => $document], JSON_THROW_ON_ERROR);
```

- A method that adds a block or a child returns it, to be filled: **each one needs its `end()`**, which returns its
  parent. `rule()`, `media()` and `externalMedia()` too, although they have no content.
- The ones that add an inline node (`text()`, `break()`, `mention()`...), a card or an extension return the node they
  were called on: no `end()`.
- `$document` is serializable: do not decode `toJson()` to put it in a request.
- For a content built in a loop, `append()` takes node objects: `new BulletList()->append(new ListItem()->append(...))`.
- A node where the schema does not allow it throws an `\InvalidArgumentException`. Not checked: empty texts and lists
  without item, which Jira refuses, and text colors, to write `#rrggbb`.

## Import Markdown or HTML

```php
use DH\Adf\Importer\HtmlImporter;
use DH\Adf\Importer\MarkdownImporter;

$document = new MarkdownImporter()->import("## Title\n\n- [x] **done**");
$document = new HtmlImporter()->import('<p>Hello <strong>world</strong></p>');
```

- `MarkdownImporter` needs `composer require league/commonmark` (only suggested by the package).
- The result is always valid: do not clean the content before, nor catch exceptions. What ADF does not allow somewhere is
  adapted (a heading in a list becomes a paragraph in bold, a table goes out of its list).
- `readers: ['span.mention' => fn (\Dom\Element $element): ?Node => ...]` replaces what an element becomes, by CSS selector.
- A single line break of Markdown is a space: give a `league/commonmark` converter with the `renderer.soft_break` option to
  keep it.

## Load

```php
use DH\Adf\Node\Block\Document;

$document = Document::fromJson('{"version":1,"type":"doc","content":[]}');
$document = Document::load(['version' => 1, 'type' => 'doc', 'content' => []]);
```

- Unknown nodes and marks are kept (`UnknownNode`, `UnknownMark`); `strict: true` throws instead.
- Walk with `getContent()` (`BlockNode` only), `getMarks()` and `getParent()`. Getters return enums (`PanelType::Info`),
  not strings.

## Export

```php
use DH\Adf\Exporter\HtmlExporter;
use DH\Adf\Exporter\MarkdownExporter;
use DH\Adf\Exporter\PlainTextExporter;

$html = new HtmlExporter(containerClass: null)->export($document);
$markdown = new MarkdownExporter()->export($document);
$text = new PlainTextExporter(includeLinkUrls: true)->export($document);
```

- The values are escaped: do not escape them before.
- The media are left out by default: `includeMedia: true` exports the external ones, and
  `mediaUrl: fn (Media|MediaInline $media): ?string` gives the URL of the ones hosted by Atlassian.
- `renderers: [Mention::class => fn (Mention $mention, string $content): string => ...]` replaces the output of a class of
  nodes or marks. Its result is written as is: escape the values with `HtmlExporter::escape()`.
