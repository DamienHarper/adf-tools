---
id: importing
title: Importing Markdown and HTML
sidebar_position: 4
description: "Turn Markdown or HTML into a valid ADF document for Jira and Confluence: options, custom readers, what is adapted to the ADF schema, and security."
---
# Importing Markdown and HTML

An importer turns a text written in another format into a [`Document`](building.md): a changelog, the content of a rich
text editor, an email, the answer of a language model...

```php
use DH\Adf\Exporter\PlainTextExporter;
use DH\Adf\Importer\MarkdownImporter;

$document = new MarkdownImporter()->import(<<<'MARKDOWN'
    ## Release 1.4

    See the [release notes](https://example.com/1.4).

    - [x] Tests
    - [ ] Deployment

    > [!WARNING]
    > The database has to be migrated.
    MARKDOWN);

$body = json_encode(['fields' => ['description' => $document]], JSON_THROW_ON_ERROR);

echo new PlainTextExporter()->export($document);
```

```text
Release 1.4

See the release notes.

- [x] Tests
- [ ] Deployment

The database has to be migrated.
```

The document is always valid against the ADF schema, whatever the content: an importer throws no exception because of it.

## Installation

The importers use the PHP extension `dom`, and the Markdown one [league/commonmark](https://commonmark.thephpleague.com):

```bash
composer require league/commonmark
```

## Markdown

`MarkdownImporter` reads [GitHub Flavored Markdown](https://github.github.com/gfm/), and the HTML it contains: `<br>`,
`<u>`, `<sub>`, `<details>`... It reads back what [`MarkdownExporter`](exporting.md#markdown) writes.

| Markdown | ADF |
|---|---|
| Alert (`> [!NOTE]`) | Panel |
| `- [ ]` and `- [x]` | Tasks. When the list has other items, or more than texts, a list whose items contain the tasks |
| Table | Table, with the alignment of its columns. An empty header is left out |
| `<details>` | Expand |
| Image | Media, on its own line; see [Images](#images) |

| Argument | Default | Description |
|---|---|---|
| `converter` | GitHub Flavored Markdown | Converter of `league/commonmark`, with your extensions and your options |
| `includeMedia` | `true` | Imports the images; see [Images](#images) |
| `readers` | `[]` | See [Custom readers](#custom-readers) |

As in any Markdown, a single line break is a space. To keep it, as the comments of GitHub do:

```php
use DH\Adf\Exporter\HtmlExporter;
use DH\Adf\Importer\MarkdownImporter;
use League\CommonMark\GithubFlavoredMarkdownConverter;

$importer = new MarkdownImporter(new GithubFlavoredMarkdownConverter([
    'renderer' => ['soft_break' => "<br>\n"],
    'max_nesting_level' => 100,
]));

echo new HtmlExporter(null)->export($importer->import("first\nsecond"));
```

```html
<p>first<br>second</p>
```

## HTML

`HtmlImporter` reads a fragment or a whole page. It reads back what [`HtmlExporter`](exporting.md#html) writes: panels,
statuses, dates, cards, layouts... The mentions, the extensions and the files hosted by Atlassian are the exception: their
HTML does not have their identifiers.

```php
use DH\Adf\Exporter\MarkdownExporter;
use DH\Adf\Importer\HtmlImporter;

$document = new HtmlImporter()->import('<h2>Hello</h2><div>Some <span style="font-weight: 700">bold</span> text</div>');

echo new MarkdownExporter()->export($document);
```

```markdown
## Hello

Some **bold** text
```

- The spaces are collapsed as a browser does, and the empty paragraphs are left out.
- The inline styles are read: bold, italic, underline, colors, alignment. The style sheets are not.
- The black texts and the white backgrounds, which the editors write everywhere, are left out: they would not be readable
  in dark mode.
- What ADF has no node for keeps its text. The scripts, the styles, the forms and the videos are left out.

It takes `includeMedia` and `readers`.

## Images

An image with an `http` or `https` address becomes an external media, which ADF only allows on its own line: it splits the
paragraph it is in. The other ones (relative address, `data:`) are replaced by their alternative text, and so are all of
them with `includeMedia: false`.

Jira and Confluence show an external image from its address: it has to be public.

## Custom readers

A reader replaces what an element becomes. Its key is a CSS selector, and it receives the
[element](https://www.php.net/manual/en/class.dom-element.php). It returns a node, a list of nodes (`[]` leaves the
element out), or `null` to leave it to the importer:

```php
use DH\Adf\Importer\HtmlImporter;
use DH\Adf\Node\Inline\Mention;
use Dom\Element;

$importer = new HtmlImporter(readers: [
    'span.mention[data-id]' => static fn (Element $element): Mention => new Mention(
        (string) $element->getAttribute('data-id'),
        $element->textContent,
    ),
    'footer' => static fn (): array => [],
]);

echo $importer->import('<p>Ask <span class="mention" data-id="42">@Luke</span></p><footer>Sent by me</footer>')->toJson();
```

```json
{"version":1,"type":"doc","content":[{"type":"paragraph","content":[{"type":"text","text":"Ask "},{"type":"mention","attrs":{"id":"42","text":"@Luke"}}]}]}
```

With `MarkdownImporter`, the readers receive the elements of the converted HTML.

## What is adapted

HTML and Markdown allow nearly everything anywhere, ADF does not. The importers keep the content and change its place or
its form:

| Content | Becomes |
|---|---|
| Heading in a list or in a quote | Paragraph in bold |
| Quote or panel in a list, in a quote or in a panel | Its content |
| Table or rule in a list, table in a quote or in a panel | It goes after the item, or between two quotes; a numbered list goes on with the next number |
| Table in a table | A line per row, its cells separated by ` \| `, or its content |
| `<details>` in a list, in a quote or in a panel | Its title in bold, then its content |
| Marks on an inline code | Left out, except the link |
| Lists beyond 50 levels | Paragraphs |

## Security

- A link with a scheme the Atlassian editor does not allow (`javascript:`, `data:`...) loses its address and keeps its
  text.
- No HTML goes into the document: only nodes, marks and texts.
- For a Markdown written by your users, the default converter limits the nesting. Set `max_nesting_level` when you give
  yours.
